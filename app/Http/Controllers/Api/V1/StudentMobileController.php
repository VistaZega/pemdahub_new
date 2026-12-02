<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\LmsAnnouncement;
use App\Models\LmsEnrollment;
use App\Models\Schedule;
use App\Models\Student;
use App\Services\VocationalMajorFilterService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    /**
     * Ringkasan dashboard siswa untuk aplikasi mobile Fase 1.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $today = Carbon::today();
        $todayDate = $today->toDateString();
        $todayDayKey = strtolower($today->englishDayOfWeek);
        $todayLabel = (self::DAY_LABELS[$todayDayKey] ?? ucfirst($todayDayKey))
            . ', ' . $today->translatedFormat('d M Y');
        $classroomIds = $this->resolveClassroomIds($student);

        // Absensi hari ini (ambil catatan terbaru hari ini)
        $todayAttendance = Attendance::where('student_id', $student->id)
            ->whereDate('date', $todayDate)
            ->latest('id')
            ->first();

        // Ringkasan absensi bulan berjalan
        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();
        $monthlySummary = $this->buildAttendanceSummary($student->id, $monthStart, $monthEnd);

        // Jadwal hari ini (filter jurusan kejuruan jika kelas gabungan)
        $todaySchedules = $this->querySchedules($student, $classroomIds, $todayDayKey)
            ->map(fn (Schedule $s) => $this->formatSchedule($s))
            ->values();

        // Pengumuman LMS terbaru
        $announcements = $this->queryAnnouncements($student, 5);

        return response()->json([
            'success' => true,
            'data' => [
                'today_date' => $todayDate,
                'today_label' => $todayLabel,
                'student' => $this->formatStudentProfile($student),
                'today_attendance' => $todayAttendance ? $this->formatAttendance($todayAttendance) : null,
                'monthly_summary' => $monthlySummary,
                'today_schedules' => $todaySchedules,
                'announcements' => $announcements,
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

        $classroomIds = $this->resolveClassroomIds($student);
        $dayFilter = $request->query('day');

        $schedules = $this->querySchedules($student, $classroomIds, $dayFilter ? strtolower((string) $dayFilter) : null);

        $dayOrder = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $grouped = [];
        foreach ($dayOrder as $dayKey) {
            $items = $schedules
                ->filter(fn (Schedule $s) => strtolower(trim((string) $s->day_of_week)) === $dayKey)
                ->map(fn (Schedule $s) => $this->formatSchedule($s))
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

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $parsed->format('Y-m'),
                'summary' => $this->buildAttendanceSummary($student->id, $startDate, $endDate),
                'records' => $records,
            ],
        ]);
    }

    /**
     * Daftar pengumuman terbaru untuk siswa.
     */
    public function announcements(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $limit = min(max((int) $request->query('limit', 20), 1), 50);

        return response()->json([
            'success' => true,
            'data' => $this->queryAnnouncements($student, $limit),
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

    protected function resolveClassroomIds(Student $student): array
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

        return Schedule::with(['subject', 'teacher', 'classroom', 'timeSlot'])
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

    protected function queryAnnouncements(Student $student, int $limit)
    {
        $courseIds = LmsEnrollment::query()
            ->join('lms_classes', 'lms_classes.id', '=', 'lms_enrollments.lms_class_id')
            ->where('lms_enrollments.student_id', $student->id)
            ->where('lms_enrollments.status', '!=', 'dropped')
            ->pluck('lms_classes.course_id')
            ->unique()
            ->values()
            ->toArray();

        if (empty($courseIds)) {
            return collect();
        }

        return LmsAnnouncement::with(['course.subject', 'author'])
            ->published()
            ->whereIn('course_id', $courseIds)
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->filter(function (LmsAnnouncement $item) use ($student) {
                $keywords = VocationalMajorFilterService::getSubjectMajorKeywords(
                    $item->course?->subject?->name ?? $item->course?->title,
                    $item->course?->subject?->code ?? null,
                    $item->course?->title
                );

                return VocationalMajorFilterService::isStudentMatchingVocationalSubject(
                    $student,
                    $keywords
                );
            })
            ->map(function (LmsAnnouncement $item) {
                return [
                    'id' => (int) $item->id,
                    'title' => (string) $item->title,
                    'content' => trim(strip_tags((string) $item->content)),
                    'course_name' => $item->course?->title ?? $item->course?->subject?->name ?? 'Informasi Sekolah',
                    'author_name' => $item->author?->name ?? 'Guru / Admin',
                    'is_pinned' => (bool) $item->is_pinned,
                    'published_at' => optional($item->published_at ?? $item->created_at)->toIso8601String(),
                ];
            })
            ->values();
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

    protected function formatStudentProfile(Student $student): array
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
            'classroom_name' => (string) ($student->classroom?->name ?? ''),
            'major_name' => (string) ($student->major?->name ?? ''),
            'avatar_url' => $avatarUrl,
        ];
    }

    protected function formatSchedule(Schedule $schedule): array
    {
        $dayKey = strtolower(trim((string) $schedule->day_of_week));
        $startTime = $schedule->timeSlot?->start_time ?? $schedule->start_time;
        $endTime = $schedule->timeSlot?->end_time ?? $schedule->end_time;

        return [
            'id' => (int) $schedule->id,
            'day_key' => $dayKey,
            'day_label' => self::DAY_LABELS[$dayKey] ?? ucfirst($dayKey),
            'subject_name' => (string) ($schedule->subject?->name ?? 'Mata Pelajaran'),
            'teacher_name' => (string) ($schedule->teacher?->full_name ?? $schedule->teacher?->name ?? '-'),
            'classroom_name' => (string) ($schedule->classroom?->name ?? ''),
            'start_time' => $startTime ? substr((string) $startTime, 0, 5) : '-',
            'end_time' => $endTime ? substr((string) $endTime, 0, 5) : '-',
            'room' => $schedule->room,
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
