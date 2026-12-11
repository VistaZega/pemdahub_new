<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CbtExam;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\FoundationLetter;
use App\Models\LmsCourse;
use App\Models\School;
use App\Models\StudentBill;
use App\Models\StudentClass;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ExecutiveMobileController extends Controller
{
    /**
     * GET /api/v1/executive/overview?mode=ketua_yayasan|superadmin
     * Memisahkan rekap 3 unit sekolah aktif (School::schoolsOnly()) secara rapi dari entitas Yayasan.
     */
    public function overview(Request $request): JsonResponse
    {
        \App\Services\LmsMeetingCleanupService::cleanupIfNeeded();
        $user = $request->user();
        if (!$user || (!$user->isOwnerOrSuperAdmin() && !$user->isKetuaYayasan())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses khusus Ketua Yayasan atau Super Admin.',
            ], 403);
        }

        $mode = (string) $request->query('mode', $user->canAccessYayasan() ? 'ketua_yayasan' : 'superadmin');
        $activeYear = AcademicYear::where('is_active', true)->first();
        $today = now()->toDateString();

        // Sesuai aturan AGENTS.md: selalu filter 3 unit sekolah aktif menggunakan School::schoolsOnly()
        $schools = School::schoolsOnly()->where('is_active', true)->orderBy('name')->get();
        $schoolIds = $schools->pluck('id')->all();

        $totalStudents = StudentClass::whereHas('student', fn ($q) => $q->whereIn('school_id', $schoolIds)->where('status', 'aktif'))
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->distinct('student_id')
            ->count('student_id');

        $totalTeachers = Teacher::whereIn('school_id', $schoolIds)->where('is_active', true)->count();
        $totalEmployees = Employee::whereIn('school_id', $schoolIds)->where('is_active', true)->count();
        $totalClasses = Classroom::whereIn('school_id', $schoolIds)->where('is_active', true)->count();

        $totalBilled = (float) StudentBill::whereHas('student', fn ($q) => $q->whereIn('school_id', $schoolIds))
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->sum('amount');
        $totalPaid = (float) StudentBill::whereHas('student', fn ($q) => $q->whereIn('school_id', $schoolIds))
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->sum('paid_amount');
        $realizationRate = $totalBilled > 0 ? round(($totalPaid / $totalBilled) * 100, 1) : 0.0;

        $totalLmsCourses = LmsCourse::whereIn('school_id', $schoolIds)->count();
        $totalActiveCbt = 0;
        if (Schema::hasTable('cbt_exams')) {
            $totalActiveCbt = CbtExam::whereIn('school_id', $schoolIds)
                ->whereIn('status', ['active', 'published', 'ongoing'])
                ->count();
        }

        $totalStuPresent = 0;
        $totalEmpPresent = 0;

        $schoolSummaries = $schools->map(function (School $school) use ($activeYear, $today, &$totalStuPresent, &$totalEmpPresent) {
            $stuCount = StudentClass::whereHas('student', fn ($q) => $q->where('school_id', $school->id)->where('status', 'aktif'))
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->distinct('student_id')
                ->count('student_id');

            $teacherCount = Teacher::where('school_id', $school->id)->where('is_active', true)->count();
            $empCount = Employee::where('school_id', $school->id)->where('is_active', true)->count();
            $clsCount = Classroom::where('school_id', $school->id)->where('is_active', true)->count();

            $stuPresentToday = Attendance::whereHas('student', fn ($q) => $q->where('school_id', $school->id))
                ->whereDate('date', $today)
                ->whereIn('status', ['hadir', 'terlambat'])
                ->distinct('student_id')
                ->count('student_id');

            $empPresentToday = EmployeeAttendance::where('school_id', $school->id)
                ->whereDate('date', $today)
                ->whereIn('status', ['hadir', 'present'])
                ->distinct('employee_id')
                ->count('employee_id');

            $totalStuPresent += $stuPresentToday;
            $totalEmpPresent += $empPresentToday;

            $billed = (float) StudentBill::whereHas('student', fn ($q) => $q->where('school_id', $school->id))
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->sum('amount');
            $paid = (float) StudentBill::whereHas('student', fn ($q) => $q->where('school_id', $school->id))
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->sum('paid_amount');

            $lmsCount = LmsCourse::where('school_id', $school->id)->count();
            $liveCount = LmsCourse::where('school_id', $school->id)->where('meeting_active', true)->count();
            $cbtCount = Schema::hasTable('cbt_exams')
                ? CbtExam::where('school_id', $school->id)->whereIn('status', ['active', 'published', 'ongoing'])->count()
                : 0;

            return [
                'id'                       => (int) $school->id,
                'name'                     => (string) $school->name,
                'type'                     => (string) $school->type,
                'students_count'           => $stuCount,
                'teachers_count'           => $teacherCount,
                'employees_count'          => $empCount,
                'classes_count'            => $clsCount,
                'today_student_present'    => $stuPresentToday,
                'today_student_pct'        => $stuCount > 0 ? round(($stuPresentToday / $stuCount) * 100, 1) : 0.0,
                'today_employee_present'   => $empPresentToday,
                'today_employee_pct'       => $empCount > 0 ? round(($empPresentToday / $empCount) * 100, 1) : 0.0,
                'billed'                   => $billed,
                'paid'                     => $paid,
                'unpaid'                   => max(0.0, $billed - $paid),
                'realization_rate'         => $billed > 0 ? round(($paid / $billed) * 100, 1) : 0.0,
                'lms_courses_count'        => $lmsCount,
                'live_meetings_count'      => $liveCount,
                'active_cbt_count'         => $cbtCount,
            ];
        })->values()->all();

        $liveCourses = LmsCourse::with(['subject', 'teacher.user', 'school'])
            ->where('meeting_active', true)
            ->orderByDesc('meeting_started_at')
            ->get()
            ->map(fn (LmsCourse $c) => [
                'id'           => (int) $c->id,
                'course_name'  => (string) ($c->course_name ?: $c->name ?: $c->subject?->name ?? 'Kelas Live'),
                'teacher_name' => (string) ($c->teacher?->full_name ?? $c->teacher?->user?->name ?? 'Guru'),
                'school_name'  => (string) ($c->school?->name ?? ''),
                'started_at'   => $c->meeting_started_at ? $c->meeting_started_at->format('H:i') : '',
            ])->values()->all();

        $letters = [];
        if (Schema::hasTable('foundation_letters')) {
            $letters = FoundationLetter::latest()
                ->take(5)
                ->get()
                ->map(fn ($l) => [
                    'id'            => (int) $l->id,
                    'letter_number' => (string) ($l->letter_number ?? '-'),
                    'subject'       => (string) ($l->subject ?? $l->title ?? 'Surat Edaran'),
                    'created_at'    => $l->created_at ? $l->created_at->format('d M Y') : '',
                ])->values()->all();
        }

        $totalUsers = User::where('is_active', true)->count();
        $activeUsersToday = 0;
        $recentLogins = [];
        if (Schema::hasColumn('users', 'last_login_at')) {
            $activeUsersToday = User::whereDate('last_login_at', $today)->count();
            $recentLogins = User::whereNotNull('last_login_at')
                ->orderByDesc('last_login_at')
                ->take(6)
                ->get(['id', 'name', 'role', 'last_login_at'])
                ->map(fn (User $u) => [
                    'name'       => (string) $u->name,
                    'role'       => strtoupper((string) $u->role),
                    'time_label' => $u->last_login_at ? Carbon::parse($u->last_login_at)->format('d M H:i') : '',
                ])->values()->all();
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'mode'          => $mode,
                'mode_label'    => $mode === 'superadmin' ? 'Super Admin' : 'Ketua Yayasan',
                'academic_year' => $activeYear?->name,
                'today_label'   => now()->translatedFormat('d M Y'),
                'totals'        => [
                    'schools_count'              => count($schoolSummaries),
                    'classes_count'              => $totalClasses,
                    'students_count'             => $totalStudents,
                    'teachers_count'             => $totalTeachers,
                    'employees_count'            => $totalEmployees,
                    'today_student_present'      => $totalStuPresent,
                    'today_student_pct'          => $totalStudents > 0 ? round(($totalStuPresent / $totalStudents) * 100, 1) : 0.0,
                    'today_employee_present'     => $totalEmpPresent,
                    'today_employee_pct'         => $totalEmployees > 0 ? round(($totalEmpPresent / $totalEmployees) * 100, 1) : 0.0,
                    'total_billed'               => $totalBilled,
                    'total_paid'                 => $totalPaid,
                    'total_unpaid'               => max(0, $totalBilled - $totalPaid),
                    'realization_rate'           => $realizationRate,
                    'live_meetings_count'        => count($liveCourses),
                    'lms_courses_count'          => $totalLmsCourses,
                    'active_cbt_count'           => $totalActiveCbt,
                    'users_count'                => $totalUsers,
                    'active_users_today'         => $activeUsersToday,
                ],
                'schools'        => $schoolSummaries,
                'live_meetings'  => $liveCourses,
                'recent_letters' => $letters,
                'recent_logins'  => $recentLogins,
            ],
        ]);
    }
}
