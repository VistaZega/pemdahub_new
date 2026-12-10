<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CbtAnswer;
use App\Models\CbtExam;
use App\Models\CbtExamResult;
use App\Models\CbtExamSession;
use App\Models\CbtQuestion;
use App\Models\Student;
use App\Models\StudentClass;
use App\Services\CbtService;
use App\Services\CbtTuitionComplianceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentCbtMobileController extends Controller
{
    public function __construct(
        private CbtService $cbtService,
        private CbtTuitionComplianceService $complianceService
    ) {}

    private function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }
        return Student::where('user_id', $user->id)->first();
    }

    private function getActiveClassroomIds(Student $student): array
    {
        $activeAy = AcademicYear::where('is_active', true)->first();
        $classQuery = StudentClass::where('student_id', $student->id)
            ->where('status', 'aktif');

        if ($activeAy) {
            $ids = (clone $classQuery)->where('academic_year_id', $activeAy->id)
                ->pluck('classroom_id')
                ->filter()
                ->toArray();
            if (!empty($ids)) {
                if ($student->classroom_id && !in_array($student->classroom_id, $ids)) {
                    $ids[] = $student->classroom_id;
                }
                return array_values(array_unique(array_map('intval', $ids)));
            }
        }

        $ids = $classQuery->latest('id')->pluck('classroom_id')->filter()->toArray();
        if ($student->classroom_id && !in_array($student->classroom_id, $ids)) {
            $ids[] = $student->classroom_id;
        }
        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function resolveStorageUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return asset('storage/' . ltrim($path, '/'));
    }

    private function resolveEligibleClassroomId(CbtExam $exam, Student $student, array $classroomIds): ?int
    {
        if ($exam->participation_mode === 'team') {
            $team = $exam->competitionTeams()
                ->whereHas('members', fn ($m) => $m->where('student_id', $student->id)->where('is_operator', true))
                ->first();
            if (!$team) {
                return null;
            }
            return (int) ($team->classroom_id ?? ($classroomIds[0] ?? 0));
        }

        $participant = $exam->participants()
            ->whereIn('classroom_id', $classroomIds)
            ->first();

        return $participant ? (int) $participant->classroom_id : null;
    }

    private function formatResultSummary(?CbtExamResult $result, CbtExam $exam): ?array
    {
        if (!$result) {
            return null;
        }
        $pendingEssays = 0;
        if ($result->session_id) {
            $pendingEssays = CbtAnswer::where('session_id', $result->session_id)
                ->whereHas('question', fn ($q) => $q->whereIn('question_type', ['essay', 'fill_blank']))
                ->whereNull('manual_score')
                ->count();
        }

        return [
            'id'                   => (int) $result->id,
            'session_id'           => (int) $result->session_id,
            'total_questions'      => (int) $result->total_questions,
            'answered_questions'   => (int) $result->answered_questions,
            'correct_answers'      => (int) $result->correct_answers,
            'wrong_answers'        => (int) $result->wrong_answers,
            'unanswered'           => (int) $result->unanswered,
            'final_score'          => round((float) $result->final_score, 1),
            'passing_score'        => round((float) ($exam->passing_score ?? 75), 1),
            'is_passed'            => (bool) $result->is_passed,
            'predicate'            => (string) ($result->predicate ?? '-'),
            'predicate_label'      => (string) ($result->predicate_label ?? '-'),
            'time_spent_seconds'   => (int) $result->time_spent_seconds,
            'pending_essays_count' => $pendingEssays,
            'created_at'           => $result->created_at?->format('d M Y H:i') ?? '-',
        ];
    }

    /**
     * GET /api/v1/student/cbt/exams/{exam}
     */
    public function show(Request $request, CbtExam $exam): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Profil siswa tidak ditemukan.'], 404);
        }

        $classroomIds = $this->getActiveClassroomIds($student);
        if (empty($classroomIds)) {
            return response()->json(['success' => false, 'message' => 'Anda belum terdaftar di kelas aktif.'], 422);
        }

        $classroomId = $this->resolveEligibleClassroomId($exam, $student, $classroomIds);
        if ($classroomId === null) {
            return response()->json(['success' => false, 'message' => 'Anda tidak terdaftar untuk ujian ini.'], 403);
        }

        $exam->loadMissing(['subject:id,subject_name,name', 'teacher:id,full_name']);
        $compliance = $this->complianceService->checkStudentCompliance($exam, $student);

        $activeSession = CbtExamSession::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->first();

        $attemptsUsed = CbtExamSession::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->count();

        $lastResult = CbtExamResult::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->latest()
            ->first();

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                   => (int) $exam->id,
                'title'                => (string) ($exam->exam_title ?? 'Ujian CBT'),
                'description'          => (string) ($exam->exam_description ?? ''),
                'exam_type'            => strtoupper((string) ($exam->exam_type ?? 'CBT')),
                'subject_name'         => (string) ($exam->subject?->subject_name ?? $exam->subject?->name ?? '-'),
                'teacher_name'         => (string) ($exam->teacher?->full_name ?? '-'),
                'start_time'           => $exam->start_time?->format('d M Y H:i') ?? '-',
                'end_time'             => $exam->end_time?->format('d M Y H:i') ?? '-',
                'duration_minutes'     => (int) ($exam->duration_minutes ?? 0),
                'passing_score'        => round((float) ($exam->passing_score ?? 75), 1),
                'max_attempts'         => (int) ($exam->max_attempts ?? 1),
                'attempts_used'        => $attemptsUsed,
                'has_active_session'   => (bool) $activeSession,
                'active_session_id'    => $activeSession?->id,
                'requires_access_code' => !empty($exam->access_code) && !$activeSession,
                'prevent_tab_switch'   => (bool) $exam->prevent_tab_switch,
                'show_result'          => (bool) $exam->show_result,
                'allow_review'         => (bool) $exam->allow_review,
                'is_accessible'        => (bool) $exam->isAccessible(),
                'is_paused'            => (bool) $exam->is_paused,
                'status'               => (string) $exam->status,
                'compliance'           => [
                    'allowed' => (bool) ($compliance['allowed'] ?? true),
                    'message' => $compliance['message'] ?? null,
                ],
                'last_result'          => $exam->show_result ? $this->formatResultSummary($lastResult, $exam) : null,
                'last_session_id'      => $lastResult?->session_id,
            ],
        ]);
    }

    /**
     * POST /api/v1/student/cbt/exams/{exam}/start
     */
    public function start(Request $request, CbtExam $exam): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Profil siswa tidak ditemukan.'], 404);
        }

        $classroomIds = $this->getActiveClassroomIds($student);
        if (empty($classroomIds)) {
            return response()->json(['success' => false, 'message' => 'Anda belum terdaftar di kelas aktif.'], 422);
        }

        $classroomId = $this->resolveEligibleClassroomId($exam, $student, $classroomIds);
        if ($classroomId === null) {
            return response()->json(['success' => false, 'message' => 'Anda tidak terdaftar untuk ujian ini.'], 403);
        }

        $compliance = $this->complianceService->checkStudentCompliance($exam, $student);
        if (!($compliance['allowed'] ?? true)) {
            return response()->json([
                'success' => false,
                'message' => $compliance['message'] ?? 'Akses ujian dibatasi karena kepatuhan uang sekolah.',
            ], 403);
        }

        if (!$exam->isAccessible()) {
            return response()->json([
                'success' => false,
                'message' => 'Ujian tidak tersedia saat ini (belum aktif atau sudah melewati batas waktu).',
            ], 422);
        }

        $session = CbtExamSession::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->first();

        if (!$session) {
            if ($exam->access_code && trim((string) $request->input('access_code')) !== trim((string) $exam->access_code)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode akses / token ujian salah.',
                ], 422);
            }
            try {
                $session = $this->cbtService->startExamSession($exam, $student, $classroomId ?: null);
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        if (!$exam->is_paused && $session->deadline_at && now()->greaterThan($session->deadline_at)) {
            $result = $this->cbtService->submitSession($session, true);
            return response()->json([
                'success' => true,
                'data'    => [
                    'auto_submitted' => true,
                    'message'        => 'Waktu ujian telah habis. Jawaban Anda telah dikumpulkan otomatis.',
                    'show_result'    => (bool) $exam->show_result,
                    'allow_review'   => (bool) $exam->allow_review,
                    'session_id'     => (int) $session->id,
                    'result'         => $exam->show_result ? $this->formatResultSummary($result, $exam) : null,
                ],
            ]);
        }

        $questionIds = $session->question_order ?? [];
        if (!$exam->randomize_questions) {
            $orderedIds = $exam->examQuestions()->pluck('question_id')->toArray();
            if (!empty($orderedIds) && (empty($questionIds) || count($orderedIds) === count($questionIds))) {
                $questionIds = $orderedIds;
            }
        }

        $questionsMap = !empty($questionIds)
            ? CbtQuestion::with('options')->whereIn('id', $questionIds)->get()->keyBy('id')
            : collect();

        $answers = CbtAnswer::where('session_id', $session->id)
            ->get()
            ->keyBy('question_id');

        $optionOrders = $exam->randomize_options ? ($session->option_orders ?? []) : [];
        $exam->loadMissing(['subject:id,subject_name,name']);

        $formattedQuestions = [];
        foreach ($questionIds as $qId) {
            $q = $questionsMap->get($qId);
            if (!$q) {
                continue;
            }

            $options = $q->options->sortBy([['sort_order', 'asc'], ['option_label', 'asc']]);
            if ($exam->randomize_options && isset($optionOrders[$q->id]) && is_array($optionOrders[$q->id])) {
                $options = collect($optionOrders[$q->id])
                    ->map(fn ($lbl) => $q->options->firstWhere('option_label', $lbl))
                    ->filter();
            }

            $ans = $answers->get($q->id);

            $formattedQuestions[] = [
                'id'               => (int) $q->id,
                'question_type'    => (string) $q->question_type,
                'question_text'    => (string) $q->question_text,
                'question_image'   => $this->resolveStorageUrl($q->question_image),
                'question_audio'   => $this->resolveStorageUrl($q->question_audio),
                'points'           => (int) ($q->points ?? 1),
                'selected_option'  => $ans?->selected_option,
                'text_answer'      => $ans?->text_answer,
                'is_flagged'       => (bool) ($ans?->is_flagged ?? false),
                'options'          => $options->map(fn ($o) => [
                    'label'     => (string) $o->option_label,
                    'text'      => (string) $o->option_text,
                    'image_url' => $this->resolveStorageUrl($o->option_image),
                ])->values()->all(),
            ];
        }

        $remainingSeconds = 0;
        if ($session->deadline_at) {
            if ($exam->is_paused && $exam->paused_at) {
                $remainingSeconds = max(0, (int) $exam->paused_at->diffInSeconds($session->deadline_at, false));
            } else {
                $remainingSeconds = max(0, (int) now()->diffInSeconds($session->deadline_at, false));
            }
        } else {
            $remainingSeconds = (int) ($exam->duration_minutes * 60);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'auto_submitted' => false,
                'exam'           => [
                    'id'                 => (int) $exam->id,
                    'title'              => (string) ($exam->exam_title ?? 'Ujian CBT'),
                    'subject_name'       => (string) ($exam->subject?->subject_name ?? $exam->subject?->name ?? '-'),
                    'prevent_tab_switch' => (bool) $exam->prevent_tab_switch,
                    'show_result'        => (bool) $exam->show_result,
                    'allow_review'       => (bool) $exam->allow_review,
                ],
                'session'        => [
                    'id'                => (int) $session->id,
                    'attempt_number'    => (int) $session->attempt_number,
                    'remaining_seconds' => $remainingSeconds,
                    'is_paused'         => (bool) $exam->is_paused,
                    'tab_switch_count'  => (int) $session->tab_switch_count,
                    'max_tab_switches'  => (int) config('cbt.max_tab_switches', 5),
                ],
                'questions'      => $formattedQuestions,
            ],
        ]);
    }

    /**
     * POST /api/v1/student/cbt/sessions/{session}/save-answer
     */
    public function saveAnswer(Request $request, CbtExamSession $session): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student || (int) $session->student_id !== (int) $student->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'question_id'     => 'required|integer',
            'selected_option' => 'nullable|string',
            'text_answer'     => 'nullable|string',
            'is_flagged'      => 'nullable|boolean',
        ]);

        try {
            $payload = [
                'selected_option' => $validated['selected_option'] ?? null,
                'text_answer'     => $validated['text_answer'] ?? null,
            ];
            if (array_key_exists('is_flagged', $validated)) {
                $payload['is_flagged'] = (bool) $validated['is_flagged'];
            }

            $this->cbtService->saveAnswer($session, (int) $validated['question_id'], $payload);

            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/v1/student/cbt/sessions/{session}/tab-switch
     */
    public function tabSwitch(Request $request, CbtExamSession $session): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student || (int) $session->student_id !== (int) $student->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if (!$session->isInProgress()) {
            return response()->json([
                'success' => true,
                'data'    => ['auto_submitted' => false, 'tab_switch_count' => (int) $session->tab_switch_count],
            ]);
        }

        $session->increment('tab_switch_count');
        $session->refresh();
        $maxTabSwitches = (int) config('cbt.max_tab_switches', 5);

        if ($session->tab_switch_count >= $maxTabSwitches) {
            $exam = $session->exam;
            $result = $this->cbtService->submitSession($session);
            return response()->json([
                'success' => true,
                'data'    => [
                    'auto_submitted'   => true,
                    'tab_switch_count' => (int) $session->tab_switch_count,
                    'remaining'        => 0,
                    'message'          => 'Ujian dikumpulkan otomatis karena terlalu sering meninggalkan layar ujian.',
                    'show_result'      => (bool) $exam->show_result,
                    'allow_review'     => (bool) $exam->allow_review,
                    'result'           => $exam->show_result ? $this->formatResultSummary($result, $exam) : null,
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'auto_submitted'   => false,
                'tab_switch_count' => (int) $session->tab_switch_count,
                'remaining'        => max(0, $maxTabSwitches - (int) $session->tab_switch_count),
            ],
        ]);
    }

    /**
     * GET /api/v1/student/cbt/sessions/{session}/heartbeat
     */
    public function heartbeat(Request $request, CbtExamSession $session): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student || (int) $session->student_id !== (int) $student->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $exam = $session->exam;
        $isPaused = (bool) $exam->is_paused;

        $remainingSeconds = 0;
        if ($session->deadline_at) {
            if ($isPaused && $exam->paused_at) {
                $remainingSeconds = max(0, (int) $exam->paused_at->diffInSeconds($session->deadline_at, false));
            } else {
                $remainingSeconds = max(0, (int) now()->diffInSeconds($session->deadline_at, false));
            }
        } else {
            $remainingSeconds = (int) ($exam->duration_minutes * 60);
        }

        $autoSubmitted = false;
        $resultSummary = null;
        if (!$isPaused && $session->isInProgress() && $session->deadline_at && now()->greaterThan($session->deadline_at)) {
            $result = $this->cbtService->submitSession($session, true);
            $session->refresh();
            $autoSubmitted = true;
            $resultSummary = $exam->show_result ? $this->formatResultSummary($result, $exam) : null;
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'is_paused'         => $isPaused,
                'remaining_seconds' => $remainingSeconds,
                'status'            => (string) $session->status,
                'auto_submitted'    => $autoSubmitted,
                'show_result'       => (bool) $exam->show_result,
                'allow_review'      => (bool) $exam->allow_review,
                'result'            => $resultSummary,
            ],
        ]);
    }

    /**
     * POST /api/v1/student/cbt/sessions/{session}/submit
     */
    public function submit(Request $request, CbtExamSession $session): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student || (int) $session->student_id !== (int) $student->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $exam = $session->exam;
        $result = $this->cbtService->submitSession($session);

        return response()->json([
            'success' => true,
            'message' => 'Ujian berhasil dikumpulkan.',
            'data'    => [
                'session_id'   => (int) $session->id,
                'show_result'  => (bool) $exam->show_result,
                'allow_review' => (bool) $exam->allow_review,
                'result'       => $exam->show_result ? $this->formatResultSummary($result, $exam) : null,
            ],
        ]);
    }

    /**
     * GET /api/v1/student/cbt/sessions/{session}/review
     */
    public function review(Request $request, CbtExamSession $session): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student || (int) $session->student_id !== (int) $student->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $exam = $session->exam->loadMissing(['subject:id,subject_name,name']);
        if (!$exam->allow_review) {
            return response()->json([
                'success' => false,
                'message' => 'Review jawaban tidak diizinkan untuk ujian ini.',
            ], 403);
        }

        $answers = CbtAnswer::where('session_id', $session->id)->get()->keyBy('question_id');
        $questionIds = $session->question_order ?? [];
        $questionsMap = CbtQuestion::with('options')->whereIn('id', $questionIds)->get()->keyBy('id');

        $showKey = (bool) $exam->show_answer_key;
        $items = [];
        foreach ($questionIds as $qId) {
            $q = $questionsMap->get($qId);
            if (!$q) {
                continue;
            }
            $ans = $answers->get($q->id);
            $correctOpt = $showKey ? $q->options->firstWhere('is_correct', true)?->option_label : null;

            $items[] = [
                'id'               => (int) $q->id,
                'question_type'    => (string) $q->question_type,
                'question_text'    => (string) $q->question_text,
                'question_image'   => $this->resolveStorageUrl($q->question_image),
                'selected_option'  => $ans?->selected_option,
                'text_answer'      => $ans?->text_answer,
                'is_correct'       => $ans?->is_correct,
                'score_obtained'   => (float) ($ans?->manual_score ?? $ans?->score_obtained ?? 0),
                'teacher_feedback' => $ans?->teacher_feedback,
                'correct_option'   => $correctOpt,
                'answer_key'       => $showKey ? $q->answer_key : null,
                'explanation'      => $showKey ? $q->explanation : null,
                'options'          => $q->options->sortBy([['sort_order', 'asc'], ['option_label', 'asc']])
                    ->map(fn ($o) => [
                        'label'      => (string) $o->option_label,
                        'text'       => (string) $o->option_text,
                        'is_correct' => $showKey ? (bool) $o->is_correct : false,
                    ])->values()->all(),
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'exam_title'      => (string) ($exam->exam_title ?? 'Ujian CBT'),
                'subject_name'    => (string) ($exam->subject?->subject_name ?? $exam->subject?->name ?? '-'),
                'show_answer_key' => $showKey,
                'items'           => $items,
            ],
        ]);
    }
}
