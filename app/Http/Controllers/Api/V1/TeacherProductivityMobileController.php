<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\ReputationLog;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\GeminiService;
use App\Services\StudentDnaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TeacherProductivityMobileController extends Controller
{
    public function __construct(
        protected StudentDnaService $dnaService,
        protected GeminiService $gemini
    ) {}

    private function resolveTeacher($user): ?Teacher
    {
        return $user ? Teacher::where('user_id', $user->id)->first() : null;
    }

    private function teacherIds($user, ?Teacher $teacher): array
    {
        if ($user && method_exists($user, 'teacherIds')) {
            $ids = $user->teacherIds();
            if (!empty($ids)) {
                return array_map('intval', $ids);
            }
        }
        if ($teacher && method_exists($teacher, 'allTeacherIds')) {
            return array_map('intval', $teacher->allTeacherIds());
        }
        return $teacher ? [(int) $teacher->id] : [];
    }

    private function isGlobalOrPrincipal($user): bool
    {
        if (!$user) {
            return false;
        }
        return (method_exists($user, 'canAccessAllSchools') && $user->canAccessAllSchools())
            || (method_exists($user, 'isOwnerOrSuperAdmin') && $user->isOwnerOrSuperAdmin())
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['superadmin', 'admin_sekolah', 'kepala_sekolah', 'guru_bk', 'yayasan', 'ketua_yayasan']))
            || in_array($user->role ?? '', ['superadmin', 'admin_sekolah', 'kepala_sekolah', 'guru_bk', 'yayasan', 'ketua_yayasan'], true);
    }

    // =========================================================================
    // 1. CUTI / IZIN PEGAWAI MANDIRI
    // =========================================================================

    private function resolveEmployee($user): ?Employee
    {
        if (!$user) {
            return null;
        }
        $employee = $user->employee;
        if (!$employee && $user->teacher) {
            $employee = $user->teacher->employee;
        }
        return $employee;
    }

    public function leavesIndex(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());
        if (!$employee) {
            return response()->json([
                'success' => true,
                'data' => [
                    'has_employee_profile' => false,
                    'leave_types' => EmployeeLeave::LEAVE_TYPES,
                    'leaves' => [],
                ],
            ]);
        }

        $leaves = EmployeeLeave::where('employee_id', $employee->id)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        $types = EmployeeLeave::LEAVE_TYPES;

        return response()->json([
            'success' => true,
            'data' => [
                'has_employee_profile' => true,
                'leave_types' => $types,
                'leaves' => $leaves->map(fn ($l) => [
                    'id' => (int) $l->id,
                    'leave_type' => $l->leave_type,
                    'leave_type_label' => $types[$l->leave_type] ?? $l->leave_type,
                    'start_date' => $l->start_date ? (string) $l->start_date : '',
                    'end_date' => $l->end_date ? (string) $l->end_date : '',
                    'reason' => $l->reason ?? '',
                    'status' => $l->status ?? 'pending',
                    'notes' => $l->notes ?? '',
                    'rejection_reason' => $l->rejection_reason ?? '',
                ])->values()->all(),
            ],
        ]);
    }

    public function leavesStore(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());
        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Profil kepegawaian tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'leave_type' => 'required|in:' . implode(',', array_keys(EmployeeLeave::LEAVE_TYPES)),
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:500',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('employee_leaves', 'public')
            : null;

        EmployeeLeave::create([
            'employee_id' => $employee->id,
            'school_id' => $employee->school_id,
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'reason' => $validated['reason'],
            'notes' => $validated['notes'] ?? null,
            'attachment' => $attachmentPath,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan cuti/izin berhasil dikirim untuk diproses.',
        ], 201);
    }

    // =========================================================================
    // 2. JUSTIFIKASI PRESTASI SISWA (WALI KELAS)
    // =========================================================================

    public function achievementsIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $tIds = $this->teacherIds($user, $teacher);
        $activeYear = AcademicYear::where('is_active', true)->first() ?? AcademicYear::latest('id')->first();

        $homeroomClassrooms = Classroom::whereIn('homeroom_teacher_id', $tIds)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->with(['students' => function ($q) use ($activeYear) {
                $q->whereIn('student_classes.status', ['aktif', 'enrolled', 'active']);
                if ($activeYear) {
                    $q->where('student_classes.academic_year_id', $activeYear->id);
                }
            }])
            ->get();

        if ($homeroomClassrooms->isEmpty()) {
            $homeroomClassrooms = Classroom::whereIn('homeroom_teacher_id', $tIds)
                ->where('is_active', true)
                ->with(['students' => fn ($q) => $q->whereIn('student_classes.status', ['aktif', 'enrolled', 'active'])])
                ->get();
        }

        if ($homeroomClassrooms->isEmpty() && !$this->isGlobalOrPrincipal($user)) {
            return response()->json([
                'success' => true,
                'data' => [
                    'is_homeroom' => false,
                    'stats' => ['total' => 0, 'pending' => 0, 'verified' => 0, 'rejected' => 0],
                    'achievements' => [],
                ],
            ]);
        }

        $studentIds = collect();
        foreach ($homeroomClassrooms as $cls) {
            $studentIds = $studentIds->merge($cls->students->pluck('id'));
        }
        $studentIds = $studentIds->unique()->values();

        $baseQuery = StudentAchievement::with(['student.currentClassroom'])
            ->when($studentIds->isNotEmpty(), fn ($q) => $q->whereIn('student_id', $studentIds));

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'verified' => (clone $baseQuery)->where('status', 'verified')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
        ];

        $statusFilter = $request->query('status');
        $query = clone $baseQuery;
        if ($statusFilter && in_array($statusFilter, ['pending', 'verified', 'rejected'], true)) {
            $query->where('status', $statusFilter);
        }

        $items = $query->orderByRaw("FIELD(status, 'pending', 'verified', 'rejected')")
            ->orderByDesc('achievement_date')
            ->limit(60)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'is_homeroom' => true,
                'stats' => $stats,
                'achievements' => $items->map(fn ($a) => [
                    'id' => (int) $a->id,
                    'student_name' => $a->student?->full_name ?? $a->student?->name ?? 'Siswa',
                    'classroom_name' => $a->student?->currentClassroom?->first()?->class_name ?? '',
                    'title' => $a->title ?? 'Prestasi',
                    'level' => $a->level ?? '-',
                    'level_label' => $a->level_label ?? ($a->level ?? '-'),
                    'rank' => $a->rank ?? '-',
                    'points' => (int) ($a->points ?? 0),
                    'status' => $a->status ?? 'pending',
                    'achievement_date' => $a->achievement_date ? (string) $a->achievement_date : '',
                    'verification_notes' => $a->verification_notes ?? '',
                ])->values()->all(),
            ],
        ]);
    }

    public function justifyAchievement(Request $request, StudentAchievement $achievement): JsonResponse
    {
        $student = $achievement->student;
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Data siswa tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validated['action'] === 'reject' && empty(trim($validated['notes'] ?? ''))) {
            return response()->json(['success' => false, 'message' => 'Alasan penolakan wajib diisi.'], 422);
        }

        if ($validated['action'] === 'approve') {
            $achievement->update([
                'status' => 'verified',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'verification_notes' => $validated['notes'] ?? 'Prestasi diverifikasi oleh Wali Kelas.',
            ]);

            if ($student->user_id) {
                try {
                    ReputationLog::log(
                        $student->user_id,
                        $achievement->points,
                        'achievement',
                        "Penghargaan Prestasi: {$achievement->title} (" . strtoupper($achievement->level_label ?? $achievement->level ?? '') . ")",
                        $achievement
                    );
                } catch (\Throwable $e) {
                    Log::warning('Gagal log reputasi prestasi: ' . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'message' => "Prestasi '{$achievement->title}' diakui (+{$achievement->points} poin).",
            ]);
        }

        $achievement->update([
            'status' => 'rejected',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'verification_notes' => $validated['notes'],
        ]);

        if ($student->user_id) {
            try {
                ReputationLog::removeLog($student->user_id, StudentAchievement::class, $achievement->id);
            } catch (\Throwable $e) {
                Log::warning('Gagal cabut reputasi prestasi: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Prestasi '{$achievement->title}' ditolak.",
        ]);
    }

    // =========================================================================
    // 3. DNA AKADEMIK SISWA 360° (GURU / WALI KELAS)
    // =========================================================================

    public function dnaIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $tIds = $this->teacherIds($user, $teacher);
        $activeYear = AcademicYear::where('is_active', true)->first();

        if ($this->isGlobalOrPrincipal($user)) {
            $classrooms = Classroom::with('school')
                ->where('is_active', true)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->orderBy('class_name')
                ->get();
        } else {
            $taIds = TeachingAssignment::whereIn('teacher_id', $tIds)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->where('is_active', true)
                ->pluck('classroom_id');
            $schedIds = Schedule::whereIn('teacher_id', $tIds)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->pluck('classroom_id');
            $homeIds = Classroom::whereIn('homeroom_teacher_id', $tIds)
                ->where('is_active', true)
                ->pluck('id');

            $clsIds = $taIds->merge($schedIds)->merge($homeIds)->unique()->filter()->values()->all();
            $classrooms = Classroom::with('school')
                ->whereIn('id', $clsIds)
                ->where('is_active', true)
                ->orderBy('class_name')
                ->get();
        }

        $selectedClassroomId = $request->integer('classroom_id') ?: (int) ($classrooms->first()?->id ?? 0);
        $search = trim((string) $request->query('search', ''));

        $students = collect();
        if ($selectedClassroomId > 0) {
            $students = Student::where('status', 'aktif')
                ->whereHas('studentClasses', fn ($q) => $q->where('classroom_id', $selectedClassroomId)->whereIn('status', ['aktif', 'enrolled', 'active']))
                ->when($search !== '', fn ($q) => $q->where('full_name', 'like', "%{$search}%"))
                ->orderBy('full_name')
                ->limit(60)
                ->get();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'classrooms' => $classrooms->map(fn ($c) => [
                    'id' => (int) $c->id,
                    'name' => ($c->class_name ?? $c->name ?? "Kelas #{$c->id}") . ($c->school ? ' • ' . $c->school->name : ''),
                ])->values()->all(),
                'selected_classroom_id' => $selectedClassroomId ?: null,
                'students' => $students->map(fn ($s) => [
                    'id' => (int) $s->id,
                    'name' => $s->full_name ?? $s->name ?? 'Siswa',
                    'nisn' => $s->nisn ?? '',
                ])->values()->all(),
            ],
        ]);
    }

    public function dnaShow(Student $student): JsonResponse
    {
        $analysis = $this->dnaService->analyze($student);

        return response()->json([
            'success' => true,
            'data' => [
                'student' => [
                    'id' => (int) $student->id,
                    'name' => $student->full_name ?? $student->name ?? 'Siswa',
                    'nisn' => $student->nisn ?? '',
                ],
                'analysis' => $analysis,
            ],
        ]);
    }

    public function dnaGenerateAi(Request $request, Student $student): JsonResponse
    {
        $res = $this->dnaService->generateAiAnalysis($student, $request->boolean('force', true));

        return response()->json($res, ($res['success'] ?? false) ? 200 : 422);
    }

    // =========================================================================
    // 4. AI RPP / MODUL AJAR GENERATOR
    // =========================================================================

    public function generateLessonPlan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_type' => 'required|string|in:SMP,SMA,SMK',
            'grade_level' => 'required|string|max:30',
            'subject' => 'required|string|max:255',
            'topic' => 'required|string|max:255',
            'objectives' => 'required|string|max:1000',
            'duration' => 'required|string|max:100',
        ]);

        $prompt = "Buatkan Modul Ajar RPP Kurikulum Merdeka yang sangat lengkap dan profesional untuk sekolah tingkat: " . $validated['school_type'] . "\n" .
            "Kelas: " . $validated['grade_level'] . "\n" .
            "Mata Pelajaran: " . $validated['subject'] . "\n" .
            "Tema/Topik: " . $validated['topic'] . "\n" .
            "Target Capaian/Tujuan Pembelajaran: " . $validated['objectives'] . "\n" .
            "Alokasi Waktu: " . $validated['duration'] . "\n\n" .
            "Format output HARUS menggunakan Markdown bahasa Indonesia yang rapi dengan heading (#, ##, ###) dan mencakup:\n" .
            "1. Informasi Umum (Mata Pelajaran, Kelas, Alokasi Waktu, Profil Pelajar Pancasila yang dikembangkan)\n" .
            "2. Komponen Inti (Tujuan Pembelajaran, Pemahaman Bermakna, Pertanyaan Pemantik)\n" .
            "3. Kegiatan Pembelajaran (Pendahuluan, Inti, Penutup secara mendalam)\n" .
            "4. Asesmen & Penilaian (Formatif, Sumatif, beserta rubrik singkat jika memungkinkan).\n" .
            "Jangan menyertakan kata pembuka atau penutup tambahan lainnya. Mulai langsung dari judul utama.";

        $markdown = $this->gemini->generateText($prompt);

        return response()->json([
            'success' => true,
            'data' => [
                'markdown' => $markdown,
            ],
        ]);
    }
}
