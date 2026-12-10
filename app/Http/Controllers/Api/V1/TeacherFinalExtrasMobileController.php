<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AdditionalReportPeriod;
use App\Models\AdditionalReportScore;
use App\Models\AdditionalReportSubject;
use App\Models\Dudi;
use App\Models\FinalProject;
use App\Models\PklMonitoring;
use App\Models\PklPlacement;
use App\Models\ReputationLog;
use App\Models\Teacher;
use App\Services\AdditionalReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeacherFinalExtrasMobileController extends Controller
{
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

    // =========================================================================
    // 1. TUGAS AKHIR / PROJECT AKHIR — SIAP SIDANG & PENILAIAN PENGUJI
    // =========================================================================

    public function markReadyForExam(Request $request, FinalProject $project): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $tIds = $this->teacherIds($user, $teacher);

        if (!in_array((int) $project->advisor_id, $tIds, true)) {
            return response()->json(['success' => false, 'message' => 'Anda bukan pembimbing untuk proyek ini.'], 403);
        }

        $project->update(['status' => 'ready_for_exam']);

        $members = $project->members()->with('student')->get();
        if ($members->isEmpty() && $project->student && $project->student->user_id) {
            ReputationLog::log(
                $project->student->user_id,
                50,
                'final_project',
                'Tugas Akhir dinyatakan Layak Ujian/Sidang',
                $project
            );
        } else {
            foreach ($members as $member) {
                if ($member->student && $member->student->user_id) {
                    ReputationLog::log(
                        $member->student->user_id,
                        50,
                        'final_project',
                        'Tugas Akhir dinyatakan Layak Ujian/Sidang',
                        $project
                    );
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Tugas Akhir dinyatakan LAYAK SIDANG/UJIAN (+50 poin reputasi siswa).',
        ]);
    }

    public function examProjectsIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $tIds = $this->teacherIds($user, $teacher);

        if (empty($tIds)) {
            return response()->json(['success' => true, 'data' => ['projects' => []]]);
        }

        $projects = FinalProject::with(['student.school', 'advisor'])
            ->whereIn('examiner_id', $tIds)
            ->whereIn('status', ['ready_for_exam', 'completed'])
            ->orderByDesc('exam_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'projects' => $projects->map(fn ($p) => [
                    'id' => (int) $p->id,
                    'title' => $p->title ?? 'Tugas Akhir',
                    'type' => $p->type ?? 'project_akhir',
                    'status' => $p->status ?? 'ready_for_exam',
                    'student_name' => $p->student?->full_name ?? $p->student?->name ?? 'Siswa',
                    'school_name' => $p->student?->school?->name ?? '',
                    'advisor_name' => $p->advisor?->full_name ?? '-',
                    'exam_date' => $p->exam_date ? (string) $p->exam_date : null,
                    'grade' => $p->grade !== null ? (float) $p->grade : null,
                    'grade_notes' => $p->grade_notes ?? '',
                ])->values()->all(),
            ],
        ]);
    }

    public function gradeProject(Request $request, FinalProject $project): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $tIds = $this->teacherIds($user, $teacher);

        if (!in_array((int) $project->examiner_id, $tIds, true)) {
            return response()->json(['success' => false, 'message' => 'Anda bukan penguji untuk proyek ini.'], 403);
        }

        $validated = $request->validate([
            'grade' => 'required|numeric|min:0|max:100',
            'grade_notes' => 'nullable|string|max:2000',
        ]);

        $project->update([
            'grade' => $validated['grade'],
            'grade_notes' => $validated['grade_notes'] ?? null,
            'status' => 'completed',
        ]);

        $members = $project->members()->with('student')->get();
        if ($members->isEmpty() && $project->student && $project->student->user_id) {
            ReputationLog::log(
                $project->student->user_id,
                200,
                'final_project',
                'Lulus Sidang Tugas Akhir dengan Nilai: ' . $validated['grade'],
                $project
            );
        } else {
            foreach ($members as $member) {
                if ($member->student && $member->student->user_id) {
                    ReputationLog::log(
                        $member->student->user_id,
                        200,
                        'final_project',
                        'Lulus Sidang Tugas Akhir dengan Nilai: ' . $validated['grade'],
                        $project
                    );
                }
            }
        }

        if ($user) {
            ReputationLog::log(
                $user->id,
                30,
                'examination',
                'Menguji Sidang Tugas Akhir siswa: ' . ($project->student?->full_name ?? 'Siswa'),
                $project
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Nilai sidang (' . $validated['grade'] . ') berhasil disimpan.',
        ]);
    }

    // =========================================================================
    // 2. MONITORING KUNJUNGAN DUDI PKL
    // =========================================================================

    public function pklMonitoringsIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $tIds = $this->teacherIds($user, $teacher);
        $activeYear = AcademicYear::where('is_active', true)->first();

        if (empty($tIds)) {
            return response()->json(['success' => true, 'data' => ['groups' => [], 'pkl_hours' => 0]]);
        }

        $query = PklPlacement::with('dudi')
            ->whereIn('teacher_id', $tIds)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id));

        $groups = $query->select(
            'dudi_id',
            'shift',
            DB::raw('count(*) as total_students'),
            DB::raw('MAX(is_perangkat_ready) as is_perangkat_ready')
        )
            ->groupBy('dudi_id', 'shift')
            ->get();

        $monitoringCounts = PklMonitoring::whereIn('teacher_id', $tIds)
            ->select('dudi_id', 'shift', DB::raw('count(*) as visit_count'))
            ->groupBy('dudi_id', 'shift')
            ->get()
            ->keyBy(fn ($r) => $r->dudi_id . '_' . ($r->shift ?? ''));

        $pklHours = $teacher && method_exists($teacher, 'getPklSupervisorHours')
            ? $teacher->getPklSupervisorHours($activeYear?->id)
            : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'pkl_hours' => $pklHours,
                'groups' => $groups->map(function ($g) use ($monitoringCounts) {
                    $key = $g->dudi_id . '_' . ($g->shift ?? '');
                    return [
                        'dudi_id' => (int) $g->dudi_id,
                        'dudi_name' => $g->dudi?->name ?? 'Mitra DUDI',
                        'dudi_address' => $g->dudi?->address ?? '',
                        'shift' => $g->shift,
                        'total_students' => (int) $g->total_students,
                        'is_perangkat_ready' => (bool) $g->is_perangkat_ready,
                        'visit_count' => (int) ($monitoringCounts->get($key)?->visit_count ?? 0),
                    ];
                })->values()->all(),
            ],
        ]);
    }

    public function pklMonitoringShow(Request $request, Dudi $dudi): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        $tIds = $this->teacherIds($user, $teacher);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $shift = $request->query('shift');
        if ($shift === '' || $shift === 'null') {
            $shift = null;
        }

        $placements = PklPlacement::with('student')
            ->whereIn('teacher_id', $tIds)
            ->where('dudi_id', $dudi->id)
            ->when($shift !== null, fn ($q) => $q->where('shift', $shift), fn ($q) => $q->whereNull('shift'))
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->get();

        if ($placements->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Anda bukan pembimbing di DUDI ini.'], 403);
        }

        $monitorings = PklMonitoring::whereIn('teacher_id', $tIds)
            ->where('dudi_id', $dudi->id)
            ->when($shift !== null, fn ($q) => $q->where('shift', $shift), fn ($q) => $q->whereNull('shift'))
            ->orderByDesc('monitoring_date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'dudi' => [
                    'id' => (int) $dudi->id,
                    'name' => $dudi->name,
                    'address' => $dudi->address ?? '',
                    'shift' => $shift,
                ],
                'students' => $placements->map(fn ($p) => [
                    'placement_id' => (int) $p->id,
                    'student_name' => $p->student?->full_name ?? $p->student?->name ?? 'Siswa',
                    'status' => $p->status ?? 'aktif',
                ])->values()->all(),
                'monitorings' => $monitorings->map(fn ($m) => [
                    'id' => (int) $m->id,
                    'monitoring_date' => $m->monitoring_date ? (string) $m->monitoring_date : '',
                    'notes' => $m->notes ?? '',
                    'status' => $m->status ?? 'submitted',
                ])->values()->all(),
            ],
        ]);
    }

    public function pklMonitoringStore(Request $request, Dudi $dudi): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($user);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Profil guru tidak ditemukan.'], 403);
        }

        $validated = $request->validate([
            'shift' => 'nullable|string|max:50',
            'monitoring_date' => 'required|date',
            'evaluation_student' => 'required|string|min:20',
            'feedback_dudi' => 'required|string|min:20',
            'guidance_action' => 'required|string|min:20',
            'assignment_letter' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        $shift = !empty($validated['shift']) && $validated['shift'] !== 'null' ? $validated['shift'] : null;
        $letterPath = $request->hasFile('assignment_letter')
            ? $request->file('assignment_letter')->store('pkl/monitoring_letters', 'public')
            : null;
        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('pkl/monitoring_photos', 'public')
            : null;

        $formattedNotes = "1. Evaluasi Kinerja & Kedisiplinan Siswa:\n" . trim($validated['evaluation_student']) . "\n\n" .
            "2. Feedback dari Instruktur DUDI:\n" . trim($validated['feedback_dudi']) . "\n\n" .
            "3. Arahan Bimbingan Guru & Solusi Tindak Lanjut:\n" . trim($validated['guidance_action']);

        PklMonitoring::create([
            'teacher_id' => $teacher->id,
            'dudi_id' => $dudi->id,
            'shift' => $shift,
            'monitoring_date' => $validated['monitoring_date'],
            'assignment_letter_path' => $letterPath,
            'photo_path' => $photoPath,
            'notes' => $formattedNotes,
            'status' => 'submitted',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan kunjungan monitoring DUDI berhasil disimpan.',
        ], 201);
    }

    // =========================================================================
    // 3. RAPOR MATA PELAJARAN TAMBAHAN / MULOK
    // =========================================================================

    public function additionalReportIndex(Request $request, AdditionalReportService $service): JsonResponse
    {
        $user = $request->user();
        $classrooms = $service->getHomeroomClassrooms($user);

        if ($classrooms->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'is_homeroom' => false,
                    'classrooms' => [],
                    'semesters' => [],
                    'period' => null,
                    'subjects' => [],
                ],
            ]);
        }

        $selectedClassroomId = $request->integer('classroom_id') ?: (int) $classrooms->first()->id;
        if (!$classrooms->pluck('id')->contains($selectedClassroomId)) {
            $selectedClassroomId = (int) $classrooms->first()->id;
        }

        $semesters = $service->getSemestersForClass($user, $selectedClassroomId);
        $selectedSemesterId = $request->integer('semester_id') ?: (int) ($semesters->first()?->id ?? 0);

        $period = null;
        $subjects = [];
        $summary = null;

        if ($selectedSemesterId > 0 && $semesters->contains('id', $selectedSemesterId)) {
            $period = $service->getOrCreatePeriod($user, $selectedClassroomId, $selectedSemesterId);
            $summary = $service->getCompletionSummary($period);
            $period->load('subjects');
            $subjects = $period->subjects->sortBy('display_order')->map(fn ($s) => [
                'id' => (int) $s->id,
                'subject_name' => $s->subject_name,
                'is_active' => (bool) $s->is_active,
            ])->values()->all();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'is_homeroom' => true,
                'classrooms' => $classrooms->map(fn ($c) => [
                    'id' => (int) $c->id,
                    'name' => $c->class_name ?? $c->name ?? "Kelas #{$c->id}",
                ])->values()->all(),
                'selected_classroom_id' => $selectedClassroomId,
                'semesters' => $semesters->map(fn ($s) => [
                    'id' => (int) $s->id,
                    'name' => ($s->semester_name ?? $s->name ?? 'Semester'),
                ])->values()->all(),
                'selected_semester_id' => $selectedSemesterId,
                'period' => $period ? [
                    'id' => (int) $period->id,
                    'status' => $period->status ?? 'draft',
                    'is_editable' => method_exists($period, 'isEditable') ? $period->isEditable() : ($period->status !== 'finalized'),
                ] : null,
                'summary' => $summary,
                'subjects' => $subjects,
            ],
        ]);
    }

    public function additionalReportStoreSubject(Request $request, AdditionalReportService $service): JsonResponse
    {
        $validated = $request->validate([
            'period_id' => 'required|exists:additional_report_periods,id',
            'subject_name' => 'required|string|max:150',
        ]);

        $period = AdditionalReportPeriod::findOrFail($validated['period_id']);
        $subject = $service->createSubject($request->user(), $period, $validated['subject_name']);

        return response()->json([
            'success' => true,
            'message' => "Mapel tambahan '{$subject->subject_name}' ditambahkan.",
        ], 201);
    }

    public function additionalReportScores(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        AdditionalReportService $service
    ): JsonResponse {
        $service->authorizePeriod($request->user(), $period);
        if ((int) $subject->additional_report_period_id !== (int) $period->id) {
            return response()->json(['success' => false, 'message' => 'Mapel tidak ditemukan pada periode ini.'], 404);
        }

        $students = $service->getStudentsForPeriod($period);
        $scores = AdditionalReportScore::query()
            ->where('additional_report_subject_id', $subject->id)
            ->whereIn('student_id', $students->modelKeys())
            ->get()
            ->keyBy('student_id');

        return response()->json([
            'success' => true,
            'data' => [
                'is_editable' => method_exists($period, 'isEditable') ? $period->isEditable() : ($period->status !== 'finalized'),
                'subject_name' => $subject->subject_name,
                'students' => $students->map(function ($st) use ($scores) {
                    $sc = $scores->get($st->id);
                    return [
                        'student_id' => (int) $st->id,
                        'student_name' => $st->full_name ?? $st->name ?? 'Siswa',
                        'nisn' => $st->nisn ?? '',
                        'final_score' => $sc && $sc->final_score !== null ? (float) $sc->final_score : null,
                        'competency_description' => $sc?->competency_description ?? '',
                    ];
                })->values()->all(),
            ],
        ]);
    }

    public function additionalReportSaveScores(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        AdditionalReportService $service
    ): JsonResponse {
        $validated = $request->validate([
            'rows' => 'required|array|min:1',
            'rows.*.student_id' => 'required|integer',
            'rows.*.final_score' => 'nullable|numeric|between:0,100',
            'rows.*.competency_description' => 'nullable|string|max:5000',
        ]);

        $saved = $service->saveBulkScores($request->user(), $period, $subject, $validated['rows']);

        return response()->json([
            'success' => true,
            'message' => "Berhasil menyimpan {$saved} nilai mapel tambahan.",
        ]);
    }

    public function additionalReportFinalize(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ): JsonResponse {
        $service->finalizePeriod($request->user(), $period);

        return response()->json([
            'success' => true,
            'message' => 'Rapor mapel tambahan berhasil difinalisasi.',
        ]);
    }

    public function additionalReportReopen(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ): JsonResponse {
        $validated = $request->validate([
            'reason' => 'required|string|min:10|max:1000',
        ]);

        $service->reopenPeriod($request->user(), $period, $validated['reason']);

        return response()->json([
            'success' => true,
            'message' => 'Periode rapor mapel tambahan dibuka kembali.',
        ]);
    }
}
