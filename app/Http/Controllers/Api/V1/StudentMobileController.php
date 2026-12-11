<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\LmsEnrollment;
use App\Models\Notification;
use App\Models\PklPlacement;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentBill;
use App\Services\AttendanceStatisticsService;
use App\Services\VocationalMajorFilterService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentMobileController extends Controller
{
    private const DAY_LABELS = [
        'monday' => 'Senin',
        'tuesday' => 'Selasa',
        'wednesday' => 'Rabu',
        'thursday' => 'Kamis',
        'friday' => 'Jumat',
        'saturday' => 'Sabtu',
        'sunday' => 'Minggu',
    ];

    private const MONTH_LABELS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * Ringkasan dashboard siswa (selaras dengan Dashboard Siswa di Web).
     */
    public function dashboard(Request $request): JsonResponse
    {
        \App\Services\LmsMeetingCleanupService::cleanupIfNeeded();
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $activeYear = Cache::remember('active_academic_year', 3600, fn () => AcademicYear::where('is_active', true)->first());
        $activeSemester = Cache::remember('active_semester', 3600, fn () => Semester::where('is_active', true)->first());
        $currentClassroom = $student->currentClassroom()->first() ?? $student->classroom;

        $today = Carbon::today();
        $todayDate = $today->toDateString();
        $todayDayKey = strtolower($today->englishDayOfWeek);
        $todayLabel = (self::DAY_LABELS[$todayDayKey] ?? ucfirst($todayDayKey))
            . ', ' . $today->format('d') . ' ' . (self::MONTH_LABELS[(int) $today->format('n')] ?? $today->format('M'))
            . ' ' . $today->format('Y');

        $classroomIds = $this->resolveClassroomIds($student, $currentClassroom?->id);

        // 1. Absensi hari ini & statistik presensi semester/tahun aktif
        $todayAttendance = Attendance::where('student_id', $student->id)
            ->whereDate('date', $todayDate)
            ->latest('id')
            ->first();

        $attendanceStats = $this->buildWebAlignedAttendanceStats($student, $activeYear, $currentClassroom?->id);

        // 2. Rata-rata nilai semester aktif
        $avgScore = 0.0;
        if ($activeSemester) {
            $avgScore = round((float) (Grade::where('student_id', $student->id)
                ->where('semester_id', $activeSemester->id)
                ->avg('score') ?? 0), 1);
        }

        // 3. Poin reputasi
        $user = $student->user;
        $user?->loadMissing('reputation');
        $reputationPoints = (int) ($user?->reputation?->total_points ?? 0);
        $reputationTier = (string) ($user?->reputation?->level_name ?? 'Newbie');

        // 4. Biaya pendidikan / SPP
        $billingStats = $this->buildBillingStats($student, $activeYear);

        // 5. Jadwal hari ini
        $todaySchedules = $this->querySchedules($student, $classroomIds, $todayDayKey)
            ->map(fn (Schedule $s) => $this->formatSchedule($s, true))
            ->values();

        // 6. Ringkasan bulanan (kompatibilitas)
        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();
        $monthlySummary = $this->buildAttendanceSummary($student->id, $monthStart, $monthEnd);

        // 7. Ringkasan PembdaTEMU (Live & Terjadwal) dari kursus LMS siswa
        $enrolledCourses = LmsEnrollment::where('student_id', $student->id)
            ->whereIn('status', ['enrolled', 'in_progress'])
            ->with(['lmsClass.course.subject', 'lmsClass.course.teacher.user'])
            ->get()
            ->map(fn ($e) => $e->lmsClass?->course)
            ->filter(function ($c) use ($student) {
                if (!$c) {
                    return false;
                }
                if ($student->school_id && $c->school_id && (int) $c->school_id !== (int) $student->school_id) {
                    return false;
                }
                return true;
            })
            ->unique('id')
            ->values();

        $liveCourses = $enrolledCourses->filter(fn ($c) => (bool) $c->meeting_active)->values();
        $hasScheduleCol = Schema::hasColumn('lms_courses', 'meeting_scheduled_at');
        $scheduledCourses = $hasScheduleCol
            ? $enrolledCourses
                ->filter(fn ($c) => !$c->meeting_active && $c->meeting_scheduled_at && $c->meeting_scheduled_at->isFuture())
                ->sortBy('meeting_scheduled_at')
                ->values()
            : collect();

        $firstLive = $liveCourses->first();
        $nextScheduled = $scheduledCourses->first();

        $meetingSummary = [
            'live_count' => $liveCourses->count(),
            'scheduled_count' => $scheduledCourses->count(),
            'active_meeting' => $firstLive ? [
                'course_id' => (int) $firstLive->id,
                'course_title' => (string) ($firstLive->course_name ?: $firstLive->name ?: $firstLive->subject?->subject_name ?: $firstLive->subject?->name ?: 'PembdaTEMU'),
                'teacher_name' => (string) ($firstLive->teacher?->user?->name ?? $firstLive->teacher?->full_name ?? '-'),
                'started_at' => $firstLive->meeting_started_at?->format('H:i'),
            ] : null,
            'next_scheduled' => $nextScheduled ? [
                'course_id' => (int) $nextScheduled->id,
                'course_title' => (string) ($nextScheduled->course_name ?: $nextScheduled->name ?: $nextScheduled->subject?->subject_name ?: $nextScheduled->subject?->name ?: 'PembdaTEMU'),
                'teacher_name' => (string) ($nextScheduled->teacher?->user?->name ?? $nextScheduled->teacher?->full_name ?? '-'),
                'scheduled_at' => $nextScheduled->meeting_scheduled_at->format('d M Y, H:i') . ' WIB',
                'note' => (string) ($nextScheduled->meeting_schedule_note ?? ''),
            ] : null,
        ];

        $unreadNotificationsCount = $request->user()
            ? Notification::where('user_id', $request->user()->id)->where('is_read', false)->count()
            : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'today_date' => $todayDate,
                'today_label' => $todayLabel,
                'academic_year' => $activeYear?->year ? 'TP ' . $activeYear->year : null,
                'unread_notifications_count' => $unreadNotificationsCount,
                'student' => $this->formatStudentProfile($student, $currentClassroom?->name),
                'today_attendance' => $todayAttendance ? $this->formatAttendance($todayAttendance) : null,
                'monthly_summary' => $monthlySummary,
                'meeting_summary' => $meetingSummary,
                'stats' => [
                    'attendance' => $attendanceStats,
                    'average_grade' => $avgScore,
                    'reputation' => [
                        'points' => $reputationPoints,
                        'tier' => $reputationTier,
                    ],
                    'billing' => $billingStats,
                ],
                'today_schedules' => $todaySchedules,
                'announcements' => [],
            ],
        ]);
    }

    /**
     * Jadwal pelajaran siswa (semua hari atau filter ?day=monday).
     */
    public function schedule(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $currentClassroom = $student->currentClassroom()->first() ?? $student->classroom;
        $classroomIds = $this->resolveClassroomIds($student, $currentClassroom?->id);
        $dayFilter = $request->query('day');

        $schedules = $this->querySchedules($student, $classroomIds, $dayFilter ? strtolower((string) $dayFilter) : null);

        $dayOrder = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $grouped = [];
        foreach ($dayOrder as $dayKey) {
            $items = $schedules
                ->filter(fn (Schedule $s) => strtolower(trim((string) $s->day_of_week)) === $dayKey)
                ->map(fn (Schedule $s) => $this->formatSchedule($s, false))
                ->values();
            if ($items->isNotEmpty()) {
                $grouped[] = [
                    'day_key' => $dayKey,
                    'day_label' => self::DAY_LABELS[$dayKey] ?? ucfirst($dayKey),
                    'items' => $items,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'days' => $grouped,
            ],
        ]);
    }

    /**
     * Riwayat & rekap absensi siswa per bulan (?month=YYYY-MM).
     */
    public function attendance(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $monthParam = $request->query('month', Carbon::now()->format('Y-m'));
        try {
            $parsed = Carbon::createFromFormat('Y-m', (string) $monthParam)->startOfMonth();
        } catch (\Throwable $e) {
            $parsed = Carbon::now()->startOfMonth();
        }

        $startDate = $parsed->copy()->startOfMonth()->toDateString();
        $endDate = $parsed->copy()->endOfMonth()->toDateString();

        $records = Attendance::where('student_id', $student->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Attendance $a) => $this->formatAttendance($a))
            ->values();

        $todayDate = Carbon::now('Asia/Jakarta')->toDateString();
        $todayAttendance = Attendance::where('student_id', $student->id)
            ->whereDate('date', $todayDate)
            ->latest('id')
            ->first();

        $activePkl = PklPlacement::with('dudi')
            ->where('student_id', $student->id)
            ->activeOnDate($todayDate)
            ->latest('id')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $parsed->format('Y-m'),
                'summary' => $this->buildAttendanceSummary($student->id, $startDate, $endDate),
                'records' => $records,
                'today_attendance' => $todayAttendance ? $this->formatAttendance($todayAttendance) : null,
                'is_pkl_active' => $activePkl !== null,
                'pkl_dudi_name' => $activePkl ? (string) ($activePkl->dudi?->name ?? $activePkl->company_name ?? '') : null,
            ],
        ]);
    }

    /**
     * Daftar pengumuman untuk siswa.
     */
    public function announcements(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        return response()->json([
            'success' => true,
            'data' => [],
        ]);
    }

    protected function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        return Student::with(['school', 'classroom', 'major', 'user'])
            ->where('user_id', $user->id)
            ->first();
    }

    protected function resolveClassroomIds(Student $student, ?int $currentClassroomId = null): array
    {
        $activeYear = AcademicYear::active()->first();

        $pivotIds = $student->classrooms()
            ->when($activeYear, fn ($q) => $q->where('student_classes.academic_year_id', $activeYear->id))
            ->pluck('classrooms.id')
            ->toArray();

        if (empty($pivotIds)) {
            $pivotIds = $student->classrooms()
                ->pluck('classrooms.id')
                ->toArray();
        }

        if ($currentClassroomId && !in_array($currentClassroomId, $pivotIds, true)) {
            $pivotIds[] = $currentClassroomId;
        }

        if (!empty($student->classroom_id) && !in_array($student->classroom_id, $pivotIds, true)) {
            $pivotIds[] = (int) $student->classroom_id;
        }

        return array_values(array_unique(array_filter($pivotIds)));
    }

    protected function querySchedules(Student $student, array $classroomIds, ?string $dayKey = null)
    {
        if (empty($classroomIds)) {
            return collect();
        }

        $activeYear = AcademicYear::active()->first();

        return Schedule::with(['subject', 'teacher.user', 'classroom', 'timeSlot'])
            ->whereIn('classroom_id', $classroomIds)
            ->when($activeYear, function ($q) use ($activeYear) {
                $q->where(function ($sub) use ($activeYear) {
                    $sub->where('academic_year_id', $activeYear->id)
                        ->orWhereNull('academic_year_id');
                });
            })
            ->when($dayKey, fn ($q) => $q->whereRaw('LOWER(day_of_week) = ?', [strtolower($dayKey)]))
            ->get()
            ->filter(function (Schedule $s) use ($student) {
                $keywords = VocationalMajorFilterService::getSubjectMajorKeywords(
                    $s->subject?->name,
                    $s->subject?->code ?? null,
                    $s->classroom?->name
                );

                return VocationalMajorFilterService::isStudentMatchingVocationalSubject(
                    $student,
                    $keywords,
                    $s->classroom
                );
            })
            ->sortBy(fn (Schedule $s) => $s->timeSlot?->start_time ?? $s->start_time ?? '99:99')
            ->values();
    }

    protected function buildWebAlignedAttendanceStats(Student $student, ?AcademicYear $activeYear, ?int $classroomId): array
    {
        if (!$activeYear || !$classroomId || !$activeYear->start_date) {
            return [
                'percentage' => 0.0,
                'present_days' => 0,
                'effective_days' => 0,
            ];
        }

        $effectiveStartDate = $activeYear->start_date->gt(now()) ? now() : $activeYear->start_date;
        $statsService = app(AttendanceStatisticsService::class);
        $z = (int) $statsService->calculateZ($effectiveStartDate->format('Y-m-d'), date('Y-m-d'), $classroomId);

        $dayOfWeekQuery = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%w', date) NOT IN ('0', '6')"
            : "DAYOFWEEK(attendances.date) NOT IN (1, 7)";

        $presentCount = (int) Attendance::where('student_id', $student->id)
            ->whereBetween('date', [$effectiveStartDate->format('Y-m-d'), date('Y-m-d')])
            ->whereIn('status', ['hadir', 'terlambat'])
            ->whereRaw($dayOfWeekQuery)
            ->select(DB::raw('COUNT(DISTINCT date) as count'))
            ->value('count');

        $percentage = $z > 0 ? round(min(100, ($presentCount / $z) * 100), 1) : 0.0;

        return [
            'percentage' => $percentage,
            'present_days' => $presentCount,
            'effective_days' => $z,
        ];
    }

    protected function buildBillingStats(Student $student, ?AcademicYear $activeYear): array
    {
        if (!$activeYear) {
            return [
                'status_label' => 'Lunas',
                'outstanding' => 0,
                'is_paid_off' => true,
            ];
        }

        $allBills = StudentBill::where('student_id', $student->id)
            ->where('academic_year_id', $activeYear->id)
            ->get();

        $tunggakanAmount = (int) $allBills->filter(function ($b) {
            if ($b->status === 'lunas') {
                return false;
            }
            if (method_exists($b, 'isOverdue') && $b->isOverdue()) {
                return true;
            }
            if ($b->due_date) {
                return now()->isAfter(Carbon::parse($b->due_date)->endOfDay());
            }
            return false;
        })->sum(fn ($b) => max(0, $b->amount - $b->paid_amount));

        $hasUnpaid = $allBills->where('status', '!=', 'lunas')->isNotEmpty();
        $isPaidOff = !$hasUnpaid && $tunggakanAmount <= 0;

        return [
            'status_label' => $isPaidOff ? 'Lunas' : 'Belum Lunas',
            'outstanding' => $tunggakanAmount,
            'is_paid_off' => $isPaidOff,
        ];
    }

    protected function buildAttendanceSummary(int $studentId, string $startDate, string $endDate): array
    {
        $counts = Attendance::where('student_id', $studentId)
            ->whereBetween('date', [$startDate, $endDate])
            ->selectRaw('LOWER(status) as status_key, COUNT(*) as total')
            ->groupBy('status_key')
            ->pluck('total', 'status_key')
            ->toArray();

        return [
            'hadir' => (int) ($counts['hadir'] ?? $counts['present'] ?? 0),
            'terlambat' => (int) ($counts['terlambat'] ?? $counts['late'] ?? 0),
            'izin' => (int) ($counts['izin'] ?? $counts['permission'] ?? 0),
            'sakit' => (int) ($counts['sakit'] ?? $counts['sick'] ?? 0),
            'alpa' => (int) ($counts['alpa'] ?? $counts['alpha'] ?? $counts['absent'] ?? 0),
        ];
    }

    protected function formatStudentProfile(Student $student, ?string $classroomName = null): array
    {
        $photoPath = $student->photo ?: $student->user?->photo;
        $avatarUrl = null;
        if (!empty($photoPath)) {
            $avatarUrl = str_starts_with($photoPath, 'http') ? $photoPath : asset('storage/' . $photoPath);
        }

        return [
            'id' => (int) $student->id,
            'full_name' => (string) $student->full_name,
            'nis' => (string) ($student->nis ?? ''),
            'nisn' => (string) ($student->nisn ?? ''),
            'school_name' => (string) ($student->school?->name ?? ''),
            'classroom_name' => (string) ($classroomName ?? $student->classroom?->name ?? ''),
            'major_name' => (string) ($student->major?->name ?? ''),
            'avatar_url' => $avatarUrl,
        ];
    }

    protected function formatSchedule(Schedule $schedule, bool $withStatus = false): array
    {
        $dayKey = strtolower(trim((string) $schedule->day_of_week));
        $startRaw = $schedule->timeSlot?->start_time ?? $schedule->start_time;
        $endRaw = $schedule->timeSlot?->end_time ?? $schedule->end_time;
        $startTime = $startRaw ? substr((string) $startRaw, 0, 5) : '-';
        $endTime = $endRaw ? substr((string) $endRaw, 0, 5) : '-';

        $statusLabel = 'Terjadwal';
        if ($withStatus && $startTime !== '-' && $endTime !== '-') {
            $nowHm = now()->format('H:i');
            if ($nowHm >= $startTime && $nowHm <= $endTime) {
                $statusLabel = 'Berlangsung';
            } elseif ($nowHm > $endTime) {
                $statusLabel = 'Selesai';
            }
        }

        $teacherName = $schedule->teacher?->full_name
            ?? $schedule->teacher?->name
            ?? $schedule->teacher?->user?->name
            ?? '-';

        return [
            'id' => (int) $schedule->id,
            'day_key' => $dayKey,
            'day_label' => self::DAY_LABELS[$dayKey] ?? ucfirst($dayKey),
            'subject_name' => (string) ($schedule->subject?->name ?? 'Mata Pelajaran'),
            'teacher_name' => (string) $teacherName,
            'classroom_name' => (string) ($schedule->classroom?->name ?? ''),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'room' => $schedule->room,
            'status_label' => $statusLabel,
        ];
    }

    protected function formatAttendance(Attendance $attendance): array
    {
        return [
            'id' => (int) $attendance->id,
            'date' => $attendance->date ? Carbon::parse($attendance->date)->toDateString() : null,
            'status' => strtolower((string) $attendance->status),
            'time_in' => $attendance->time_in ? substr((string) $attendance->time_in, 0, 5) : null,
            'time_out' => $attendance->time_out ? substr((string) $attendance->time_out, 0, 5) : null,
            'notes' => $attendance->notes,
        ];
    }

    protected function studentNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Data profil siswa tidak ditemukan untuk akun ini.',
        ], 404);
    }
}
