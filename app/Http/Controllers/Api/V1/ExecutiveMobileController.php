<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\FoundationLetter;
use App\Models\LmsCourse;
use App\Models\School;
use App\Models\StudentBill;
use App\Models\StudentClass;
use App\Models\Teacher;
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

        $totalBilled = (float) StudentBill::whereHas('student', fn ($q) => $q->whereIn('school_id', $schoolIds))
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->sum('amount');
        $totalPaid = (float) StudentBill::whereHas('student', fn ($q) => $q->whereIn('school_id', $schoolIds))
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->sum('paid_amount');
        $realizationRate = $totalBilled > 0 ? round(($totalPaid / $totalBilled) * 100, 1) : 0.0;

        $schoolSummaries = $schools->map(function (School $school) use ($activeYear, $today) {
            $stuCount = StudentClass::whereHas('student', fn ($q) => $q->where('school_id', $school->id)->where('status', 'aktif'))
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->distinct('student_id')
                ->count('student_id');

            $teacherCount = Teacher::where('school_id', $school->id)->where('is_active', true)->count();
            $empCount = Employee::where('school_id', $school->id)->where('is_active', true)->count();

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

            $billed = (float) StudentBill::whereHas('student', fn ($q) => $q->where('school_id', $school->id))
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->sum('amount');
            $paid = (float) StudentBill::whereHas('student', fn ($q) => $q->where('school_id', $school->id))
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->sum('paid_amount');

            return [
                'id'                       => (int) $school->id,
                'name'                     => (string) $school->name,
                'type'                     => (string) $school->type,
                'students_count'           => $stuCount,
                'teachers_count'           => $teacherCount,
                'employees_count'          => $empCount,
                'today_student_present'    => $stuPresentToday,
                'today_student_pct'        => $stuCount > 0 ? round(($stuPresentToday / $stuCount) * 100, 1) : 0.0,
                'today_employee_present'   => $empPresentToday,
                'today_employee_pct'       => $empCount > 0 ? round(($empPresentToday / $empCount) * 100, 1) : 0.0,
                'billed'                   => $billed,
                'paid'                     => $paid,
                'realization_rate'         => $billed > 0 ? round(($paid / $billed) * 100, 1) : 0.0,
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

        return response()->json([
            'success' => true,
            'data'    => [
                'mode'          => $mode,
                'mode_label'    => $mode === 'superadmin' ? 'Super Admin' : 'Ketua Yayasan',
                'academic_year' => $activeYear?->name,
                'today_label'   => now()->translatedFormat('d M Y'),
                'totals'        => [
                    'schools_count'       => count($schoolSummaries),
                    'students_count'      => $totalStudents,
                    'teachers_count'      => $totalTeachers,
                    'employees_count'     => $totalEmployees,
                    'total_billed'        => $totalBilled,
                    'total_paid'          => $totalPaid,
                    'total_unpaid'        => max(0, $totalBilled - $totalPaid),
                    'realization_rate'    => $realizationRate,
                    'live_meetings_count' => count($liveCourses),
                ],
                'schools'       => $schoolSummaries,
                'live_meetings' => $liveCourses,
                'recent_letters'=> $letters,
            ],
        ]);
    }
}
