<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CbtExam;
use App\Models\Classroom;
use App\Models\Extracurricular;
use App\Models\ExtracurricularActivity;
use App\Models\ExtracurricularMember;
use App\Models\Grade;
use App\Models\GradeWeight;
use App\Models\LmsCourse;
use App\Models\LmsMaterialProgress;
use App\Models\LmsQuizAttempt;
use App\Models\LmsSubmission;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Models\StudentCounselingRecord;
use App\Models\Teacher;
use App\Services\CbtTuitionComplianceService;
use App\Services\ExtracurricularService;
use App\Services\GradeService;
use App\Services\LmsProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TeacherHomeroomAdvisorMobileController extends Controller
{
    public function __construct(
        protected CbtTuitionComplianceService $complianceService,
        protected ExtracurricularService $ekskulService
    ) {}

    private function isGlobalAdmin($user): bool
    {
        if (!$user) {
            return false;
        }
        return (method_exists($user, 'canAccessAllSchools') && $user->canAccessAllSchools())
            || (method_exists($user, 'isOwnerOrSuperAdmin') && $user->isOwnerOrSuperAdmin())
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['admin', 'superadmin', 'kurikulum', 'admin_sekolah', 'yayasan', 'ketua_yayasan']))
            || in_array($user->role ?? '', ['admin', 'superadmin', 'kurikulum', 'operator', 'admin_sekolah', 'yayasan', 'ketua_yayasan'], true);
    }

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

    private function homeroomClassrooms($user, ?Teacher $teacher, ?AcademicYear $activeYear): Collection
    {
        $tIds = $this->teacherIds($user, $teacher);
        $isAdmin = $this->isGlobalAdmin($user);

        if (!$isAdmin && empty($tIds)) {
            return collect();
        }

        $query = Classroom::with('school')->where('is_active', true);
        if ($activeYear) {
            $query->where('academic_year_id', $activeYear->id);
        }
        if (!$isAdmin) {
            $query->whereIn('homeroom_teacher_id', $tIds);
        }

        $classrooms = $query->orderBy('grade_level')->orderBy('class_name')->get();

        if ($classrooms->isEmpty() && !$isAdmin && !empty($tIds)) {
            $classrooms = Classroom::with('school')
                ->whereIn('homeroom_teacher_id', $tIds)
                ->where('is_active', true)
                ->orderBy('grade_level')
                ->orderBy('class_name')
                ->get();
        }

        return $classrooms;
    }

    private function formatClassrooms(Collection $classrooms): array
    {
        return $classrooms->map(fn ($c) => [
            'id' => (int) $c->id,
            'name' => $c->class_name ?? $c->name ?? "Kelas #{$c->id}",
            'grade_level' => $c->grade_level,
            'school_name' => $c->school?->name ?? '',
        ])->values()->all();
    }

    // =========================================================================
    // 1. RAPOR WALI KELAS
    // =========================================================================

    public function reportCards(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $activeYear = AcademicYear::where('is_active', true)->first() ?? AcademicYear::latest('id')->first();
        $classrooms = $this->homeroomClassrooms($user, $teacher, $activeYear);

        if ($classrooms->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'is_homeroom' => false,
                    'classrooms' => [],
                    'semesters' => [],
                    'report_cards' => [],
                    'status_counts' => ['draft' => 0, 'finalized' => 0, 'published' => 0],
                ],
            ]);
        }

        $classroomIds = $classrooms->pluck('id');
        $activeSemester = Semester::where('is_active', true)->first();

        $semesters = Semester::with('academicYear')
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderByDesc('id')
            ->get();

        $semesterId = $request->integer('semester_id') ?: (
            ($activeSemester && $semesters->contains('id', $activeSemester->id))
                ? $activeSemester->id
                : ($semesters->first()?->id ?? 0)
        );

        $selectedClassroomId = $request->integer('classroom_id') ?: (int) $classrooms->first()->id;
        if (!$classroomIds->contains($selectedClassroomId)) {
            $selectedClassroomId = (int) $classrooms->first()->id;
        }

        $status = $request->query('status');

        $query = ReportCard::with(['student', 'semester', 'classroom'])
            ->where('classroom_id', $selectedClassroomId)
            ->when($semesterId > 0, fn ($q) => $q->where('semester_id', $semesterId));

        if ($status && in_array($status, ['draft', 'finalized', 'published'], true)) {
            $query->where('status', $status);
        }

        $reportCards = $query->orderBy('rank')->orderByDesc('average_score')->get();

        $allForStats = ReportCard::where('classroom_id', $selectedClassroomId)
            ->when($semesterId > 0, fn ($q) => $q->where('semester_id', $semesterId))
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'is_homeroom' => true,
                'classrooms' => $this->formatClassrooms($classrooms),
                'selected_classroom_id' => $selectedClassroomId,
                'semesters' => $semesters->map(fn ($s) => [
                    'id' => (int) $s->id,
                    'name' => ($s->semester_name ?? $s->name ?? 'Semester') . ($s->academicYear ? ' • ' . $s->academicYear->year_name : ''),
                    'is_active' => (bool) $s->is_active,
                ])->values()->all(),
                'selected_semester_id' => (int) $semesterId,
                'status_counts' => [
                    'draft' => $allForStats->where('status', 'draft')->count(),
                    'finalized' => $allForStats->where('status', 'finalized')->count(),
                    'published' => $allForStats->where('status', 'published')->count(),
                ],
                'report_cards' => $reportCards->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'student_id' => (int) $r->student_id,
                    'student_name' => $r->student?->full_name ?? $r->student?->name ?? 'Siswa',
                    'nisn' => $r->student?->nisn ?? '',
                    'classroom_name' => $r->classroom?->class_name ?? '',
                    'average_score' => round((float) $r->average_score, 2),
                    'predicate' => $r->predicate ?? '-',
                    'rank' => $r->rank ? (int) $r->rank : null,
                    'total_students' => $r->total_students ? (int) $r->total_students : null,
                    'status' => $r->status ?? 'draft',
                    'teacher_notes' => $r->teacher_notes ?? '',
                    'days_present' => (int) ($r->days_present ?? 0),
                    'days_sick' => (int) ($r->days_sick ?? 0),
                    'days_permission' => (int) ($r->days_permission ?? 0),
                    'days_absent' => (int) ($r->days_absent ?? 0),
                ])->values()->all(),
            ],
        ]);
    }

    public function generateReportCards(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'classroom_id' => 'required|exists:classrooms,id',
        ]);

        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $classrooms = $this->homeroomClassrooms($user, $teacher, $activeYear);

        $classroomId = (int) $validated['classroom_id'];
        if (!$classrooms->pluck('id')->contains($classroomId)) {
            return response()->json(['success' => false, 'message' => 'Anda bukan wali kelas untuk kelas ini.'], 403);
        }

        $semester = Semester::with('academicYear')->findOrFail($validated['semester_id']);
        $academicYearId = $semester->academic_year_id;

        $students = Student::where('status', 'aktif')
            ->whereHas('studentClasses', fn ($q) => $q->where('classroom_id', $classroomId)->where('status', 'aktif'))
            ->get();

        if ($students->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tidak ada siswa aktif di kelas ini.'], 422);
        }

        $generated = 0;
        $updated = 0;

        DB::beginTransaction();
        try {
            $gradeService = app(GradeService::class);
            foreach ($students as $student) {
                $reportData = $gradeService->getStudentReportCard($student->id, $semester->id, $student->school_id);
                $avgScore = 0;
                $predicate = 'D';
                if (!empty($reportData['subjects'])) {
                    $avgScore = $reportData['overall_average'];
                    $predicate = $reportData['overall_predicate'];
                    $gradeService->calculateAndSaveFinalGrades($student->id, $semester->id, $student->school_id);
                }

                $attendances = Attendance::where('student_id', $student->id)
                    ->whereBetween('date', [$semester->start_date, $semester->end_date])
                    ->get();

                $data = [
                    'student_id' => $student->id,
                    'semester_id' => $semester->id,
                    'academic_year_id' => $academicYearId,
                    'classroom_id' => $classroomId,
                    'average_score' => round((float) $avgScore, 2),
                    'predicate' => $predicate,
                    'total_days' => $attendances->count(),
                    'days_present' => $attendances->where('status', 'hadir')->count(),
                    'days_sick' => $attendances->where('status', 'sakit')->count(),
                    'days_permission' => $attendances->where('status', 'izin')->count(),
                    'days_absent' => $attendances->where('status', 'alpha')->count(),
                ];

                $existing = ReportCard::where('student_id', $student->id)
                    ->where('semester_id', $semester->id)
                    ->first();

                if ($existing) {
                    if ($existing->status === 'draft') {
                        $existing->update($data);
                        $updated++;
                    }
                } else {
                    ReportCard::create($data);
                    $generated++;
                }
            }

            $allReports = ReportCard::where('semester_id', $semester->id)
                ->where('classroom_id', $classroomId)
                ->orderByDesc('average_score')
                ->get();
            $total = $allReports->count();
            foreach ($allReports as $idx => $rep) {
                $rep->update(['rank' => $idx + 1, 'total_students' => $total]);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "Berhasil generate {$generated} rapor baru dan update {$updated} rapor draft.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Mobile generate rapor gagal: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal generate rapor: ' . $e->getMessage()], 500);
        }
    }

    public function showReportCard(Request $request, ReportCard $reportCard): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $classrooms = $this->homeroomClassrooms($user, $teacher, $activeYear);

        if (!$classrooms->pluck('id')->contains((int) $reportCard->classroom_id)) {
            return response()->json(['success' => false, 'message' => 'Anda bukan wali kelas untuk rapor ini.'], 403);
        }

        $reportCard->load(['student.school', 'semester.academicYear', 'classroom']);
        $grades = Grade::with('subject')
            ->where('student_id', $reportCard->student_id)
            ->where('semester_id', $reportCard->semester_id)
            ->get()
            ->groupBy('subject_id');

        $gradeWeight = GradeWeight::getForSchool($reportCard->student->school_id);
        $w = $gradeWeight->getWeightsAsDecimal();
        $gradeLevel = $reportCard->classroom?->grade_level;

        $subjectScores = [];
        foreach ($grades as $subjectGrades) {
            $subject = $subjectGrades->first()->subject;
            if (!$subject) continue;

            $tugas = $subjectGrades->where('grade_type', 'tugas')->avg('score') ?? 0;
            $uts = $subjectGrades->where('grade_type', 'uts')->avg('score') ?? 0;
            $uas = $subjectGrades->where('grade_type', 'uas')->avg('score') ?? 0;
            $sikap = $subjectGrades->where('grade_type', 'sikap')->avg('score') ?? 0;

            $finalScore = ($tugas * $w['tugas']) + ($uts * $w['pts']) + ($uas * $w['pas']) + ($sikap * $w['sikap']);
            $kkm = $subject->kkm ?? 75;

            $subjectScores[] = [
                'subject' => $subject->subject_name,
                'kkm' => (int) $kkm,
                'tugas' => round($tugas, 0),
                'uts' => round($uts, 0),
                'uas' => round($uas, 0),
                'sikap' => round($sikap, 0),
                'final' => round($finalScore, 0),
                'predicate' => \App\Models\FinalGrade::scoreToPredicate($finalScore, $kkm, $gradeLevel),
                'is_passed' => $finalScore >= $kkm,
            ];
        }

        $achievements = StudentAchievement::where('student_id', $reportCard->student_id)
            ->where('academic_year_id', $reportCard->academic_year_id)
            ->orderByDesc('achievement_date')
            ->get()
            ->map(fn ($a) => [
                'title' => $a->title ?? $a->achievement_name ?? '-',
                'level' => $a->level ?? '-',
                'rank' => $a->rank ?? '-',
            ])->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => (int) $reportCard->id,
                'student_name' => $reportCard->student?->full_name ?? $reportCard->student?->name ?? 'Siswa',
                'nisn' => $reportCard->student?->nisn ?? '',
                'school_name' => $reportCard->student?->school?->name ?? '',
                'classroom_name' => $reportCard->classroom?->class_name ?? '',
                'semester_name' => $reportCard->semester?->semester_name ?? '',
                'academic_year' => $reportCard->semester?->academicYear?->year_name ?? '',
                'average_score' => round((float) $reportCard->average_score, 2),
                'predicate' => $reportCard->predicate ?? '-',
                'rank' => $reportCard->rank,
                'total_students' => $reportCard->total_students,
                'status' => $reportCard->status ?? 'draft',
                'teacher_notes' => $reportCard->teacher_notes ?? '',
                'days_present' => (int) ($reportCard->days_present ?? 0),
                'days_sick' => (int) ($reportCard->days_sick ?? 0),
                'days_permission' => (int) ($reportCard->days_permission ?? 0),
                'days_absent' => (int) ($reportCard->days_absent ?? 0),
                'subject_scores' => $subjectScores,
                'achievements' => $achievements,
            ],
        ]);
    }

    public function updateReportCardNotes(Request $request, ReportCard $reportCard): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $classrooms = $this->homeroomClassrooms($user, $teacher, $activeYear);

        if (!$classrooms->pluck('id')->contains((int) $reportCard->classroom_id)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if (method_exists($reportCard, 'isEditable') && !$reportCard->isEditable()) {
            return response()->json(['success' => false, 'message' => 'Rapor yang sudah finalized/published tidak bisa diedit.'], 422);
        }

        $validated = $request->validate([
            'teacher_notes' => 'nullable|string|max:1000',
        ]);

        $reportCard->update(['teacher_notes' => $validated['teacher_notes'] ?? '']);

        return response()->json(['success' => true, 'message' => 'Catatan wali kelas berhasil disimpan.']);
    }

    public function finalizeReportCard(Request $request, ReportCard $reportCard): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $classrooms = $this->homeroomClassrooms($user, $teacher, $activeYear);

        if (!$classrooms->pluck('id')->contains((int) $reportCard->classroom_id)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($reportCard->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Hanya rapor draft yang bisa difinalisasi.'], 422);
        }

        $reportCard->update([
            'status' => 'finalized',
            'finalized_by' => $user->id,
            'finalized_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Rapor berhasil difinalisasi.']);
    }

    public function publishReportCard(Request $request, ReportCard $reportCard): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $classrooms = $this->homeroomClassrooms($user, $teacher, $activeYear);

        if (!$classrooms->pluck('id')->contains((int) $reportCard->classroom_id)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($reportCard->status !== 'finalized') {
            return response()->json(['success' => false, 'message' => 'Hanya rapor finalized yang bisa dipublish.'], 422);
        }

        $reportCard->update([
            'status' => 'published',
            'published_by' => $user->id,
            'published_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Rapor berhasil dipublish. Orang tua & siswa kini dapat melihatnya.']);
    }

    // =========================================================================
    // 2. DISPENSASI CBT WALI KELAS
    // =========================================================================

    public function cbtDispensations(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $activeYear = AcademicYear::where('is_active', true)->first();

        if (!$activeYear) {
            return response()->json(['success' => false, 'message' => 'Tidak ada Tahun Pelajaran aktif.'], 422);
        }

        $classrooms = $this->homeroomClassrooms($user, $teacher, $activeYear);
        if ($classrooms->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'is_homeroom' => false,
                    'classrooms' => [],
                    'exams' => [],
                    'students' => [],
                ],
            ]);
        }

        $selectedClassroomId = $request->integer('classroom_id') ?: (int) $classrooms->first()->id;
        $selectedClassroom = $classrooms->firstWhere('id', $selectedClassroomId) ?? $classrooms->first();

        $exams = CbtExam::query()
            ->where('academic_year_id', $activeYear->id)
            ->where('requires_tuition_payment', true)
            ->whereHas('participants', fn ($q) => $q->where('classroom_id', $selectedClassroom->id))
            ->with(['subject'])
            ->orderByDesc('start_time')
            ->orderByDesc('id')
            ->get();

        $selectedExamId = $request->integer('exam_id') ?: (int) ($exams->first()?->id ?? 0);
        $selectedExam = $exams->firstWhere('id', $selectedExamId) ?? $exams->first();

        $studentsData = [];
        if ($selectedExam && $selectedClassroom) {
            $overview = $this->complianceService->getClassroomComplianceOverview($selectedExam, $selectedClassroom);
            $rawStudents = $overview['students'] ?? $overview['rows'] ?? [];
            foreach ($rawStudents as $row) {
                $st = is_array($row) ? ($row['student'] ?? null) : ($row->student ?? null);
                if (!$st) continue;
                $studentsData[] = [
                    'student_id' => (int) $st->id,
                    'student_name' => $st->full_name ?? $st->name ?? 'Siswa',
                    'nisn' => $st->nisn ?? '',
                    'is_compliant' => (bool) (is_array($row) ? ($row['is_compliant'] ?? $row['tuition_compliant'] ?? false) : ($row->is_compliant ?? false)),
                    'has_dispensation' => (bool) (is_array($row) ? ($row['has_dispensation'] ?? false) : ($row->has_dispensation ?? false)),
                    'can_take_exam' => (bool) (is_array($row) ? ($row['can_take_exam'] ?? $row['allowed'] ?? false) : ($row->can_take_exam ?? false)),
                    'dispensation_reason' => (string) (is_array($row) ? ($row['dispensation_reason'] ?? $row['reason'] ?? '') : ($row->dispensation_reason ?? '')),
                    'status_label' => (string) (is_array($row) ? ($row['status_label'] ?? '') : ($row->status_label ?? '')),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'is_homeroom' => true,
                'classrooms' => $this->formatClassrooms($classrooms),
                'selected_classroom_id' => (int) $selectedClassroom->id,
                'exams' => $exams->map(fn ($e) => [
                    'id' => (int) $e->id,
                    'title' => $e->title ?? 'Ujian CBT',
                    'subject_name' => $e->subject?->subject_name ?? '',
                    'start_time' => $e->start_time ? $e->start_time->format('d M Y H:i') : null,
                ])->values()->all(),
                'selected_exam_id' => $selectedExam ? (int) $selectedExam->id : null,
                'students' => $studentsData,
            ],
        ]);
    }

    public function grantCbtDispensation(Request $request, CbtExam $exam, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        if (!$this->isGlobalAdmin($user)) {
            $teacher = $this->resolveTeacher($user);
            $tIds = $this->teacherIds($user, $teacher);
            $activeClass = $student->currentClassroom()->first() ?? $student->classroom;
            $isHomeroom = $activeClass && in_array((int) $activeClass->homeroom_teacher_id, $tIds, true);
            if (!$isHomeroom) {
                return response()->json(['success' => false, 'message' => 'Anda bukan Wali Kelas dari siswa ini.'], 403);
            }
        }

        $this->complianceService->grantDispensation($exam, $student, $validated['reason'] ?? null, $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Dispensasi ujian diberikan untuk ' . ($student->full_name ?: $student->name) . '.',
        ]);
    }

    public function revokeCbtDispensation(Request $request, CbtExam $exam, Student $student): JsonResponse
    {
        $user = $request->user();
        if (!$this->isGlobalAdmin($user)) {
            $teacher = $this->resolveTeacher($user);
            $tIds = $this->teacherIds($user, $teacher);
            $activeClass = $student->currentClassroom()->first() ?? $student->classroom;
            $isHomeroom = $activeClass && in_array((int) $activeClass->homeroom_teacher_id, $tIds, true);
            if (!$isHomeroom) {
                return response()->json(['success' => false, 'message' => 'Anda bukan Wali Kelas dari siswa ini.'], 403);
            }
        }

        $this->complianceService->revokeDispensation($exam, $student);

        return response()->json([
            'success' => true,
            'message' => 'Dispensasi ujian untuk ' . ($student->full_name ?: $student->name) . ' telah dicabut.',
        ]);
    }

    // =========================================================================
    // 3. MONITORING LMS WALI KELAS
    // =========================================================================

    public function homeroomLms(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $activeYear = AcademicYear::where('is_active', true)->first() ?? AcademicYear::latest('id')->first();
        $classrooms = $this->homeroomClassrooms($user, $teacher, $activeYear);

        if ($classrooms->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'is_homeroom' => false,
                    'classrooms' => [],
                    'students' => [],
                    'total_materials' => 0,
                    'total_tasks' => 0,
                    'total_quizzes' => 0,
                ],
            ]);
        }

        $selectedClassroomId = $request->integer('classroom_id') ?: (int) $classrooms->first()->id;
        $classroom = $classrooms->firstWhere('id', $selectedClassroomId) ?? $classrooms->first();

        $students = Student::whereHas('studentClasses', function ($q) use ($classroom, $activeYear) {
            $q->where('classroom_id', $classroom->id)
                ->whereIn('status', ['aktif', 'enrolled', 'active'])
                ->when($activeYear, fn ($sq) => $sq->where('academic_year_id', $activeYear->id));
        })->orderBy('full_name')->get();

        if ($students->isEmpty()) {
            $students = Student::whereHas('studentClasses', function ($q) use ($classroom) {
                $q->where('classroom_id', $classroom->id)
                    ->whereIn('status', ['aktif', 'enrolled', 'active']);
            })->orderBy('full_name')->get();
        }

        $courses = LmsCourse::where(function ($q) use ($classroom) {
            $q->where('classroom_id', $classroom->id)
                ->orWhereHas('lmsClasses', fn ($lq) => $lq->where('classroom_id', $classroom->id));
        })
            ->where(function ($q) {
                $q->where('is_published', true)
                    ->orWhere('status', 'active')
                    ->orWhere('is_active', true);
            })
            ->with([
                'materials' => fn ($q) => $q->where('is_published', true),
                'assignments' => fn ($q) => $q->where('is_published', true),
                'quizzes' => fn ($q) => $q->where('is_published', true),
            ])
            ->get();

        $allMaterialIds = $courses->flatMap(fn ($c) => $c->materials->pluck('id'))->unique()->values()->all();
        $allAssignmentIds = $courses->flatMap(fn ($c) => $c->assignments->pluck('id'))->unique()->values()->all();
        $allQuizIds = $courses->flatMap(fn ($c) => $c->quizzes->pluck('id'))->unique()->values()->all();

        $studentIds = $students->pluck('id')->all();

        $materialProgresses = LmsMaterialProgress::whereIn('student_id', $studentIds)
            ->whereIn('material_id', $allMaterialIds)
            ->where('status', 'completed')
            ->get()
            ->groupBy('student_id');

        $submissions = LmsSubmission::whereIn('student_id', $studentIds)
            ->whereIn('assignment_id', $allAssignmentIds)
            ->whereIn('status', ['submitted', 'graded'])
            ->get()
            ->groupBy('student_id');

        $quizAttempts = LmsQuizAttempt::whereIn('student_id', $studentIds)
            ->whereIn('quiz_id', $allQuizIds)
            ->whereNotNull('finished_at')
            ->get()
            ->groupBy('student_id');

        $progressService = app(LmsProgressService::class);
        $totalMats = count($allMaterialIds);
        $totalTasks = count($allAssignmentIds);
        $totalQuizzes = count($allQuizIds);

        $studentRows = [];
        foreach ($students as $st) {
            $doneMats = $materialProgresses->get($st->id, collect())->pluck('material_id')->unique()->count();
            $doneTasks = $submissions->get($st->id, collect())->pluck('assignment_id')->unique()->count();
            $doneQuizzes = $quizAttempts->get($st->id, collect())->pluck('quiz_id')->unique()->count();

            $breakdown = $progressService->computeProgressBreakdown(
                $totalMats,
                $doneMats,
                $totalTasks,
                $doneTasks,
                $totalQuizzes,
                $doneQuizzes
            );

            $studentRows[] = [
                'student_id' => (int) $st->id,
                'student_name' => $st->full_name ?? $st->name ?? 'Siswa',
                'nisn' => $st->nisn ?? '',
                'completed_materials' => $doneMats,
                'submitted_tasks' => $doneTasks,
                'completed_quizzes' => $doneQuizzes,
                'overall_pct' => (int) ($breakdown['overall'] ?? 0),
            ];
        }

        usort($studentRows, fn ($a, $b) => $b['overall_pct'] <=> $a['overall_pct']);

        return response()->json([
            'success' => true,
            'data' => [
                'is_homeroom' => true,
                'classrooms' => $this->formatClassrooms($classrooms),
                'selected_classroom_id' => (int) $classroom->id,
                'total_courses' => $courses->count(),
                'total_materials' => $totalMats,
                'total_tasks' => $totalTasks,
                'total_quizzes' => $totalQuizzes,
                'students' => $studentRows,
            ],
        ]);
    }

    public function sendHomeroomMotivation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'type' => 'required|in:apresiasi,peringatan',
            'message' => 'required|string|max:1000',
        ]);

        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $student = Student::findOrFail($validated['student_id']);
        $activeYear = AcademicYear::where('is_active', true)->first();

        StudentCounselingRecord::create([
            'student_id' => $student->id,
            'school_id' => $student->school_id,
            'academic_year_id' => $activeYear?->id,
            'recorded_by' => $user->id,
            'teacher_id' => $teacher?->id,
            'record_type' => $validated['type'] === 'apresiasi' ? 'penghargaan' : 'catatan',
            'category' => 'Monitoring LMS Wali Kelas',
            'title' => $validated['type'] === 'apresiasi' ? 'Apresiasi Progres Belajar LMS' : 'Pengingat Progres Belajar LMS',
            'description' => $validated['message'],
            'record_date' => now()->toDateString(),
            'points' => $validated['type'] === 'apresiasi' ? 5 : 0,
            'status' => 'selesai',
            'is_parent_notified' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesan ' . ($validated['type'] === 'apresiasi' ? 'apresiasi' : 'pengingat') . ' berhasil dikirim & dicatat.',
        ]);
    }

    // =========================================================================
    // 4. TAGIHAN SISWA KELAS (WALI KELAS)
    // =========================================================================

    public function studentBillings(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $classrooms = $this->homeroomClassrooms($user, $teacher, $activeYear);

        if ($classrooms->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'is_homeroom' => false,
                    'classrooms' => [],
                    'stats' => ['student_lunas' => 0, 'student_cicilan' => 0, 'student_belum' => 0, 'total_tunggakan' => 0],
                    'students' => [],
                ],
            ]);
        }

        $selectedClassroomId = $request->integer('classroom_id') ?: (int) $classrooms->first()->id;
        $classroom = $classrooms->firstWhere('id', $selectedClassroomId) ?? $classrooms->first();

        $students = Student::whereHas('studentClasses', function ($q) use ($classroom, $activeYear) {
            $q->where('classroom_id', $classroom->id)
                ->whereIn('status', ['aktif', 'enrolled', 'active'])
                ->when($activeYear, fn ($sq) => $sq->where('academic_year_id', $activeYear->id));
        })
            ->with(['bills' => function ($bq) use ($activeYear) {
                $bq->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                    ->with('paymentType');
            }])
            ->orderBy('full_name')
            ->get();

        $stats = [
            'student_lunas' => 0,
            'student_cicilan' => 0,
            'student_belum' => 0,
            'total_tunggakan' => 0,
        ];

        $studentRows = [];
        foreach ($students as $student) {
            $bills = $student->bills->unique(fn ($b) => $b->payment_type_id . '_' . $b->academic_year_id . '_' . ($b->month ?? ('id_' . $b->id)))->values();
            $totalBills = $bills->count();
            $lunasBills = $bills->where('status', 'lunas')->count();
            $tunggakanBills = $bills->filter(fn ($b) => $b->isOverdue())->count();

            if ($totalBills === 0) {
                $status = 'belum_ada_tagihan';
            } elseif ($lunasBills === $totalBills) {
                $status = 'lunas';
                $stats['student_lunas']++;
            } elseif ($tunggakanBills > 0) {
                $status = 'belum_bayar';
                $stats['student_belum']++;
            } else {
                $status = 'cicilan';
                $stats['student_cicilan']++;
            }

            $tunggakanAmount = (float) $bills->filter(fn ($b) => $b->isOverdue())->sum(fn ($b) => max(0, $b->amount - $b->paid_amount));
            $stats['total_tunggakan'] += $tunggakanAmount;

            $dueBillsCount = $lunasBills + $tunggakanBills;
            $percentage = $dueBillsCount > 0 ? (int) round(($lunasBills / $dueBillsCount) * 100) : ($totalBills > 0 && $lunasBills === $totalBills ? 100 : 0);

            $studentRows[] = [
                'student_id' => (int) $student->id,
                'student_name' => $student->full_name ?? $student->name ?? 'Siswa',
                'nisn' => $student->nisn ?? '',
                'status' => $status,
                'total_bills' => $totalBills,
                'lunas_bills' => $lunasBills,
                'tunggakan_bills' => $tunggakanBills,
                'tunggakan_amount' => $tunggakanAmount,
                'total_amount' => (float) $bills->sum('amount'),
                'paid_amount' => (float) $bills->sum('paid_amount'),
                'percentage' => $percentage,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'is_homeroom' => true,
                'classrooms' => $this->formatClassrooms($classrooms),
                'selected_classroom_id' => (int) $classroom->id,
                'stats' => $stats,
                'students' => $studentRows,
            ],
        ]);
    }

    // =========================================================================
    // 5. PEMBINA EKSTRAKURIKULER
    // =========================================================================

    public function extracurriculars(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $tIds = $this->teacherIds($user, $teacher);
        $isGlobal = $this->isGlobalAdmin($user);

        $query = Extracurricular::with(['school', 'advisor'])
            ->withCount([
                'members',
                'activeMembers',
                'activities',
                'members as pending_members_count' => fn ($q) => $q->where('status', 'pending'),
            ]);

        if (!$isGlobal) {
            $schoolId = $user->school_id ?? $teacher?->school_id;
            $query->where(function ($q) use ($tIds, $schoolId) {
                if (!empty($tIds)) {
                    $q->whereIn('advisor_teacher_id', $tIds);
                }
                if ($schoolId) {
                    $q->orWhere('school_id', $schoolId);
                }
                $q->orWhere('scope', 'yayasan')->orWhereNull('school_id');
            });
        }

        $units = $query->orderBy('name')->get();

        // Sort units supervised by the teacher first
        $units = $units->sortByDesc(fn ($u) => in_array((int) $u->advisor_teacher_id, $tIds, true) ? 1 : 0)->values();

        return response()->json([
            'success' => true,
            'data' => [
                'units' => $units->map(fn ($u) => [
                    'id' => (int) $u->id,
                    'name' => $u->name,
                    'category' => $u->category ?? 'Umum',
                    'school_name' => $u->school?->name ?? 'Yayasan',
                    'advisor_name' => $u->advisor?->full_name ?? $u->advisor?->name ?? '-',
                    'is_my_unit' => in_array((int) $u->advisor_teacher_id, $tIds, true) || $isGlobal,
                    'active_members_count' => (int) ($u->active_members_count ?? 0),
                    'pending_members_count' => (int) ($u->pending_members_count ?? 0),
                    'activities_count' => (int) ($u->activities_count ?? 0),
                    'schedule_day' => $u->schedule_day ?? '',
                    'schedule_time' => $u->schedule_time ?? '',
                ])->all(),
            ],
        ]);
    }

    public function showExtracurricular(Request $request, Extracurricular $extracurricular): JsonResponse
    {
        $extracurricular->load(['school', 'advisor', 'members.student', 'activities' => fn ($q) => $q->orderByDesc('activity_date')]);

        $members = $extracurricular->members->sortBy(fn ($m) => ($m->status === 'pending' ? '0_' : '1_') . ($m->student?->full_name ?? ''));

        return response()->json([
            'success' => true,
            'data' => [
                'unit' => [
                    'id' => (int) $extracurricular->id,
                    'name' => $extracurricular->name,
                    'category' => $extracurricular->category ?? 'Umum',
                    'description' => $extracurricular->description ?? '',
                    'school_name' => $extracurricular->school?->name ?? 'Yayasan',
                    'advisor_name' => $extracurricular->advisor?->full_name ?? '-',
                ],
                'members' => $members->map(fn ($m) => [
                    'id' => (int) $m->id,
                    'student_id' => (int) $m->student_id,
                    'student_name' => $m->student?->full_name ?? $m->student?->name ?? 'Siswa',
                    'nisn' => $m->student?->nisn ?? '',
                    'role' => $m->role ?? 'anggota',
                    'status' => $m->status ?? 'pending',
                    'final_score' => $m->final_score !== null ? (float) $m->final_score : null,
                    'attendance_score' => $m->attendance_score !== null ? (float) $m->attendance_score : null,
                    'predicate' => $m->predicate ?? '',
                    'grade_description' => $m->grade_description ?? '',
                    'certificate_code' => $m->certificate_code ?? '',
                ])->values()->all(),
                'activities' => $extracurricular->activities->map(fn ($a) => [
                    'id' => (int) $a->id,
                    'title' => $a->title,
                    'activity_date' => $a->activity_date ? (string) $a->activity_date : '',
                    'location' => $a->location ?? '',
                    'description' => $a->description ?? '',
                ])->values()->all(),
            ],
        ]);
    }

    public function approveExtracurricularMember(Request $request, ExtracurricularMember $member): JsonResponse
    {
        $this->ekskulService->approveMember($member, $request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Keanggotaan ' . ($member->student?->full_name ?? 'siswa') . ' disetujui.',
        ]);
    }

    public function removeExtracurricularMember(ExtracurricularMember $member): JsonResponse
    {
        $name = $member->student?->full_name ?? 'Siswa';
        $member->delete();

        return response()->json([
            'success' => true,
            'message' => "Anggota {$name} telah dihapus/ditolak.",
        ]);
    }

    public function addExtracurricularActivity(Request $request, Extracurricular $extracurricular): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'activity_date' => 'required|date',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'broadcast_to_space' => 'nullable|boolean',
        ]);

        $activity = ExtracurricularActivity::create([
            'extracurricular_id' => $extracurricular->id,
            'title' => $validated['title'],
            'activity_date' => $validated['activity_date'],
            'location' => $validated['location'] ?? null,
            'description' => $validated['description'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        if ($request->boolean('broadcast_to_space') && method_exists($this->ekskulService, 'broadcastActivityToSpace')) {
            $this->ekskulService->broadcastActivityToSpace($activity, $request->user());
        }

        return response()->json([
            'success' => true,
            'message' => 'Aktivitas latihan berhasil dicatat.',
        ], 201);
    }

    public function gradeExtracurricularMember(Request $request, ExtracurricularMember $member): JsonResponse
    {
        $validated = $request->validate([
            'final_score' => 'required|numeric|min:0|max:100',
            'attendance_score' => 'nullable|numeric|min:0|max:100',
            'grade_description' => 'nullable|string|max:1000',
            'issue_certificate' => 'nullable|boolean',
        ]);

        $finalScore = round((float) $validated['final_score'], 2);
        $predicate = ExtracurricularMember::calculatePredicate($finalScore);
        $description = !empty($validated['grade_description'])
            ? $validated['grade_description']
            : ExtracurricularMember::generateDefaultDescription($member->extracurricular->name, $predicate);

        $updateData = [
            'attendance_score' => $validated['attendance_score'] ?? $member->attendance_score,
            'final_score' => $finalScore,
            'predicate' => $predicate,
            'grade_description' => $description,
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
        ];

        if (($request->boolean('issue_certificate') || $finalScore >= 60) && empty($member->certificate_code)) {
            $updateData['certificate_code'] = $this->ekskulService->generateCertificateCode($member->extracurricular, $member);
            $updateData['certificate_issued_at'] = now();
        }

        $member->update($updateData);

        return response()->json([
            'success' => true,
            'message' => "Nilai {$finalScore} ({$predicate}) berhasil disimpan.",
        ]);
    }
}
