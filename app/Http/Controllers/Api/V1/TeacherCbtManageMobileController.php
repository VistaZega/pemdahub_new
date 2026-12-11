<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CbtAnswer;
use App\Models\CbtExam;
use App\Models\CbtExamQuestion;
use App\Models\CbtExamResult;
use App\Models\CbtQuestion;
use App\Models\CbtQuestionBank;
use App\Models\CbtQuestionOption;
use App\Models\Employee;
use App\Models\LmsQuiz;
use App\Models\School;
use App\Models\Teacher;
use App\Services\CbtService;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TeacherCbtManageMobileController extends Controller
{
    public function __construct(private CbtService $cbtService) {}

    private function resolveTeacher(Request $request, bool $persistIfMissing = false): ?Teacher
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        if ($user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan()) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            if ($teacher) {
                return $teacher;
            }
            $emp = Employee::where('user_id', $user->id)->first();
            if ($emp) {
                $teacher = Teacher::where('employee_id', $emp->id)->first();
                if ($teacher) {
                    return $teacher;
                }
            }
            $byName = Teacher::where('full_name', trim((string) $user->name))->first();
            if ($byName) {
                return $byName;
            }
            if ($persistIfMissing) {
                $defaultSchoolId = $emp?->school_id
                    ?? ($user->school_id ?: School::schoolsOnly()->where('is_active', true)->value('id'))
                    ?? 1;
                if (!$emp) {
                    $emp = Employee::create([
                        'school_id'         => $defaultSchoolId,
                        'user_id'           => $user->id,
                        'employee_code'     => 'TCH-' . $user->id,
                        'full_name'         => (string) $user->name,
                        'gender'            => 'L',
                        'employee_type'     => 'guru',
                        'employment_status' => 'yayasan',
                        'is_active'         => true,
                    ]);
                }
                return Teacher::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'employee_id'  => $emp->id,
                        'school_id'    => $defaultSchoolId,
                        'teacher_code' => $emp->employee_code ?? ('TCH-' . $user->id),
                        'full_name'    => (string) ($emp->full_name ?: $user->name),
                        'gender'       => $emp->gender ?? 'L',
                        'birth_place'  => $emp->birth_place ?? '-',
                        'is_active'    => true,
                    ]
                );
            }

            return new Teacher([
                'school_id'    => $emp?->school_id ?? $user->school_id,
                'employee_id'  => $emp?->id,
                'user_id'      => $user->id,
                'teacher_code' => $emp?->employee_code ?? ('YYS-' . $user->id),
                'full_name'    => (string) ($emp?->full_name ?: $user->name),
                'is_active'    => true,
            ]);
        }

        if ($user->role === 'pegawai' || ($user->employee && !$user->employee->isTeacher())) {
            return null;
        }

        return Teacher::where('user_id', $user->id)->first();
    }

    private function teacherIdsFor(Request $request, ?Teacher $teacher): array
    {
        $user = $request->user();
        if ($user && method_exists($user, 'teacherIds')) {
            $ids = $user->teacherIds();
            if (!empty($ids)) {
                return array_map('intval', $ids);
            }
        }
        return ($teacher && $teacher->id) ? [(int) $teacher->id] : [];
    }

    /**
     * GET /api/v1/teacher/cbt/banks
     */
    public function bankIndex(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $user = $request->user();
        $isExecutive = $user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan();
        $tIds = $this->teacherIdsFor($request, $teacher);

        $banks = CbtQuestionBank::with(['subject:id,subject_name,name', 'school:id,name'])
            ->withCount('questions')
            ->where('is_active', true)
            ->when(
                !$isExecutive && !empty($tIds),
                fn ($q) => $q->where(fn ($sq) => $sq->whereIn('teacher_id', $tIds)->orWhere('is_shared', true)),
                fn ($q) => $isExecutive ? $q->take(50) : $q->where('is_shared', true)
            )
            ->latest('id')
            ->get()
            ->map(fn (CbtQuestionBank $b) => [
                'id'              => (int) $b->id,
                'bank_name'       => (string) $b->bank_name,
                'description'     => (string) ($b->description ?? ''),
                'grade_level'     => (string) ($b->grade_level ?? ''),
                'subject_name'    => (string) ($b->subject?->subject_name ?? $b->subject?->name ?? '-'),
                'school_name'     => (string) ($b->school?->name ?? ''),
                'questions_count' => (int) $b->questions_count,
                'is_shared'       => (bool) $b->is_shared,
            ])
            ->values()
            ->all();

        return response()->json(['success' => true, 'data' => $banks]);
    }

    /**
     * POST /api/v1/teacher/cbt/banks
     */
    public function bankStore(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request, true);
        if (!$teacher || !$teacher->id) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'school_id'   => 'nullable|integer|exists:schools,id',
            'subject_id'  => 'required|integer|exists:subjects,id',
            'bank_name'   => 'required|string|max:200',
            'description' => 'nullable|string',
            'grade_level' => 'nullable|string|max:30',
            'is_shared'   => 'nullable|boolean',
        ]);

        $schoolId = (int) ($validated['school_id'] ?? $teacher->school_id ?? 1);
        $activeYear = AcademicYear::where('is_active', true)->first();

        $bank = CbtQuestionBank::create([
            'school_id'        => $schoolId,
            'subject_id'       => (int) $validated['subject_id'],
            'teacher_id'       => $teacher->id,
            'academic_year_id' => $activeYear?->id,
            'bank_name'        => trim($validated['bank_name']),
            'description'      => $validated['description'] ?? null,
            'grade_level'      => $validated['grade_level'] ?? null,
            'total_questions'  => 0,
            'is_active'        => true,
            'is_shared'        => (bool) ($validated['is_shared'] ?? false),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bank Soal berhasil dibuat.',
            'data'    => ['id' => (int) $bank->id],
        ], 201);
    }

    /**
     * GET /api/v1/teacher/cbt/banks/{bank}
     */
    public function bankShow(Request $request, CbtQuestionBank $bank): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $bank->loadMissing(['subject:id,subject_name,name']);
        $questions = $bank->questions()
            ->with(['options' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('id')
            ->get()
            ->map(fn (CbtQuestion $q) => [
                'id'            => (int) $q->id,
                'question_type' => (string) $q->question_type,
                'question_text' => (string) $q->question_text,
                'points'             => (int) ($q->points ?? 10),
                'difficulty'         => (string) ($q->difficulty ?? 'medium'),
                'question_image_url' => $q->question_image_url,
                'explanation'        => (string) ($q->explanation ?? ''),
                'answer_key'    => $q->answer_key,
                'options'       => $q->options->map(fn ($o) => [
                    'label'      => (string) $o->option_label,
                    'text'       => (string) $o->option_text,
                    'is_correct' => (bool) $o->is_correct,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'bank' => [
                    'id'           => (int) $bank->id,
                    'bank_name'    => (string) $bank->bank_name,
                    'subject_name' => (string) ($bank->subject?->subject_name ?? $bank->subject?->name ?? '-'),
                    'grade_level'  => (string) ($bank->grade_level ?? ''),
                ],
                'questions' => $questions,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/cbt/banks/{bank}/questions
     */
    public function bankStoreQuestion(Request $request, CbtQuestionBank $bank): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'question_text'   => 'required|string',
            'question_type'   => 'required|in:multiple_choice,true_false,essay',
            'points'          => 'required|integer|min:1|max:100',
            'difficulty'      => 'nullable|in:easy,medium,hard,Easy,Medium,Hard',
            'correct_label'   => 'nullable|string',
            'explanation'     => 'nullable|string',
            'question_image'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'options_json'    => 'nullable|string',
            'options'         => 'nullable|array',
            'options.*.label' => 'required_with:options|string',
            'options.*.text'  => 'required_with:options|string',
        ]);

        $options = $validated['options'] ?? null;
        if (empty($options) && !empty($validated['options_json'])) {
            $decoded = json_decode($validated['options_json'], true);
            if (is_array($decoded)) {
                $options = $decoded;
            }
        }
        $imagePath = $request->hasFile('question_image')
            ? $request->file('question_image')->store('cbt/questions', 'public')
            : null;
        $difficulty = strtolower((string) ($validated['difficulty'] ?? 'medium'));

        $q = DB::transaction(function () use ($bank, $validated, $options, $imagePath, $difficulty) {
            $question = CbtQuestion::create([
                'question_bank_id' => $bank->id,
                'question_type'    => $validated['question_type'],
                'question_text'    => trim($validated['question_text']),
                'question_image'   => $imagePath,
                'explanation'      => $validated['explanation'] ?? null,
                'difficulty'       => $difficulty,
                'points'           => (int) $validated['points'],
                'is_active'        => true,
            ]);

            if ($validated['question_type'] === 'multiple_choice' && !empty($options)) {
                $correctLabel = strtoupper(trim((string) ($validated['correct_label'] ?? 'A')));
                foreach ($options as $idx => $opt) {
                    $lbl = strtoupper(trim((string) $opt['label']));
                    CbtQuestionOption::create([
                        'question_id'  => $question->id,
                        'option_label' => $lbl,
                        'option_text'  => trim((string) $opt['text']),
                        'is_correct'   => $lbl === $correctLabel,
                        'sort_order'   => $idx + 1,
                    ]);
                }
            } elseif ($validated['question_type'] === 'true_false') {
                $correctLabel = strtoupper(trim((string) ($validated['correct_label'] ?? 'A')));
                CbtQuestionOption::create([
                    'question_id'  => $question->id,
                    'option_label' => 'A',
                    'option_text'  => 'Benar',
                    'is_correct'   => $correctLabel === 'A' || $correctLabel === 'TRUE',
                    'sort_order'   => 1,
                ]);
                CbtQuestionOption::create([
                    'question_id'  => $question->id,
                    'option_label' => 'B',
                    'option_text'  => 'Salah',
                    'is_correct'   => $correctLabel === 'B' || $correctLabel === 'FALSE',
                    'sort_order'   => 2,
                ]);
            }

            $bank->update(['total_questions' => $bank->questions()->count()]);
            return $question;
        });

        return response()->json([
            'success' => true,
            'message' => 'Soal berhasil ditambahkan ke Bank Soal.',
            'data'    => ['id' => (int) $q->id],
        ], 201);
    }

    /**
     * DELETE /api/v1/teacher/cbt/questions/{question}
     */
    public function questionDestroy(Request $request, CbtQuestion $question): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $bank = $question->questionBank;
        $question->options()->delete();
        $question->delete();
        if ($bank) {
            $bank->update(['total_questions' => $bank->questions()->count()]);
        }

        return response()->json(['success' => true, 'message' => 'Soal dihapus dari Bank Soal.']);
    }

    /**
     * POST /api/v1/teacher/cbt/banks/{bank}/ai-generate
     */
    public function aiGenerateQuestions(Request $request, CbtQuestionBank $bank, GeminiService $gemini): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'topic_text'    => 'required|string|min:10',
            'num_questions' => 'required|integer|min:1|max:20',
            'difficulty'    => 'required|in:Easy,Medium,Hard',
            'points'        => 'nullable|integer|min:1|max:100',
        ]);

        $text = substr(trim(preg_replace('/\s+/', ' ', $validated['topic_text']) ?? ''), 0, 30000);
        $prompt = "Berdasarkan materi ajar berikut, buatlah sebanyak {$validated['num_questions']} soal pilihan ganda (A, B, C, D) dengan tingkat kesulitan: {$validated['difficulty']}.\n\n"
            . "Materi Ajar:\n{$text}\n\n"
            . "Format output HARUS berupa JSON Array valid berbahasa Indonesia, tanpa kata pembuka atau penjelasan di luar JSON:\n"
            . "[\n  {\n    \"question\": \"Teks pertanyaan\",\n    \"options\": {\"A\": \"...\", \"B\": \"...\", \"C\": \"...\", \"D\": \"...\"},\n    \"answer\": \"A\",\n    \"explanation\": \"Penjelasan singkat\"\n  }\n]";

        try {
            $generated = $gemini->generateJson($prompt);
            if (empty($generated) || !is_array($generated)) {
                throw new \RuntimeException('AI tidak menghasilkan array soal yang valid.');
            }

            $pts = (int) ($validated['points'] ?? 10);
            $savedCount = 0;

            DB::transaction(function () use ($bank, $generated, $validated, $pts, &$savedCount) {
                foreach ($generated as $item) {
                    if (empty($item['question']) || empty($item['options']) || !is_array($item['options'])) {
                        continue;
                    }
                    $q = CbtQuestion::create([
                        'question_bank_id' => $bank->id,
                        'question_type'    => 'multiple_choice',
                        'question_text'    => trim((string) $item['question']),
                        'explanation'      => isset($item['explanation']) ? trim((string) $item['explanation']) : null,
                        'difficulty'       => strtolower($validated['difficulty']),
                        'points'           => $pts,
                        'is_active'        => true,
                    ]);

                    $ans = strtoupper(trim((string) ($item['answer'] ?? 'A')));
                    $order = 1;
                    foreach ($item['options'] as $lbl => $optText) {
                        $labelUpper = strtoupper(trim((string) $lbl));
                        CbtQuestionOption::create([
                            'question_id'  => $q->id,
                            'option_label' => $labelUpper,
                            'option_text'  => trim((string) $optText),
                            'is_correct'   => $labelUpper === $ans,
                            'sort_order'   => $order++,
                        ]);
                    }
                    $savedCount++;
                }
                $bank->update(['total_questions' => $bank->questions()->count()]);
            });

            return response()->json([
                'success' => true,
                'message' => "Berhasil membuat {$savedCount} soal dengan AI ke Bank Soal.",
                'data'    => ['saved_count' => $savedCount],
            ]);
        } catch (\Throwable $e) {
            Log::error('Mobile AI Question Generator failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal generate soal AI: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/v1/teacher/cbt/exams/{exam}/import-bank
     */
    public function importBankToExam(Request $request, CbtExam $exam): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'bank_id' => 'required|integer|exists:cbt_question_banks,id',
            'limit'   => 'nullable|integer|min:1|max:200',
        ]);

        $bank = CbtQuestionBank::findOrFail((int) $validated['bank_id']);
        $questions = $bank->questions()
            ->where('is_active', true)
            ->when(!empty($validated['limit']), fn ($q) => $q->take((int) $validated['limit']))
            ->get();

        $sort = (int) ($exam->examQuestions()->max('sort_order') ?? 0);
        $added = 0;
        foreach ($questions as $q) {
            $eq = CbtExamQuestion::firstOrCreate(
                ['exam_id' => $exam->id, 'question_id' => $q->id],
                ['sort_order' => ++$sort]
            );
            if ($eq->wasRecentlyCreated) {
                $added++;
            }
        }

        $exam->update(['total_questions_shown' => $exam->examQuestions()->count()]);

        return response()->json([
            'success' => true,
            'message' => "{$added} soal dari Bank Soal '{$bank->bank_name}' berhasil dimasukkan ke ujian CBT.",
        ]);
    }

    /**
     * POST /api/v1/teacher/cbt/banks/{bank}/assign-to-lms
     */
    public function assignBankToLms(Request $request, CbtQuestionBank $bank): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'course_id'  => 'required|integer|exists:lms_courses,id',
            'title'      => 'required|string|max:255',
            'time_limit' => 'required|integer|min:1|max:300',
        ]);

        $quiz = LmsQuiz::create([
            'course_id'           => (int) $validated['course_id'],
            'question_package_id' => $bank->id,
            'title'               => trim($validated['title']),
            'description'         => 'Quiz dari Bank Soal: ' . $bank->bank_name,
            'time_limit'          => (int) $validated['time_limit'],
            'is_published'        => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Bank Soal '{$bank->bank_name}' berhasil ditautkan sebagai Quiz LMS.",
            'data'    => ['quiz_id' => (int) $quiz->id],
        ], 201);
    }

    /**
     * POST /api/v1/teacher/cbt/exams/{exam}/batch-start
     */
    public function examBatchStart(Request $request, CbtExam $exam): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $res = $this->cbtService->batchStartSessions($exam);

        return response()->json([
            'success' => true,
            'message' => "Batch Start selesai: {$res['created']} sesi baru dibuat, {$res['skipped']} dilewati.",
            'data'    => $res,
        ]);
    }

    /**
     * GET /api/v1/teacher/cbt/exams/{exam}/results
     */
    public function examResults(Request $request, CbtExam $exam): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $stats = $this->cbtService->getExamStatistics($exam);

        $results = CbtExamResult::with(['student:id,full_name,nis', 'session.classroom:id,class_name,name'])
            ->where('exam_id', $exam->id)
            ->orderByDesc('final_score')
            ->get()
            ->map(fn (CbtExamResult $r) => [
                'id'              => (int) $r->id,
                'student_name'    => (string) ($r->student?->full_name ?? 'Siswa'),
                'nis'             => (string) ($r->student?->nis ?? ''),
                'classroom_name'  => (string) ($r->session?->classroom?->class_name ?? $r->session?->classroom?->name ?? '-'),
                'final_score'     => round((float) $r->final_score, 1),
                'correct_answers' => (int) $r->correct_answers,
                'wrong_answers'   => (int) $r->wrong_answers,
                'predicate'       => (string) ($r->predicate ?? '-'),
                'is_passed'       => (bool) $r->is_passed,
                'grade_synced'    => (bool) $r->grade_synced,
            ])
            ->values()
            ->all();

        $pendingEssays = CbtAnswer::with(['session.student:id,full_name,nis', 'question:id,question_text,points'])
            ->whereHas('session', fn ($q) => $q->where('exam_id', $exam->id))
            ->whereHas('question', fn ($q) => $q->whereIn('question_type', ['essay', 'fill_blank']))
            ->orderBy('manual_score')
            ->take(100)
            ->get()
            ->map(fn (CbtAnswer $a) => [
                'id'               => (int) $a->id,
                'student_name'     => (string) ($a->session?->student?->full_name ?? 'Siswa'),
                'question_text'    => (string) strip_tags((string) ($a->question?->question_text ?? '')),
                'max_points'       => (int) ($a->question?->points ?? 10),
                'text_answer'      => (string) ($a->text_answer ?? ''),
                'manual_score'     => $a->manual_score !== null ? (float) $a->manual_score : null,
                'teacher_feedback' => $a->teacher_feedback,
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'exam_title'     => (string) $exam->exam_title,
                'stats'          => $stats,
                'results'        => $results,
                'pending_essays' => $pendingEssays,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/cbt/answers/{answer}/grade
     */
    public function gradeEssayStore(Request $request, CbtAnswer $answer): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'manual_score'     => 'required|numeric|min:0|max:100',
            'teacher_feedback' => 'nullable|string|max:500',
        ]);

        $this->cbtService->gradeEssayAnswer(
            $answer,
            (float) $validated['manual_score'],
            $validated['teacher_feedback'] ?? null,
            (int) $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Nilai jawaban esai berhasil disimpan.',
        ]);
    }

    /**
     * POST /api/v1/teacher/cbt/exams/{exam}/sync-grades
     */
    public function syncGrades(Request $request, CbtExam $exam): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $synced = $this->cbtService->syncExamResults($exam);
        return response()->json([
            'success' => true,
            'message' => "{$synced} hasil ujian berhasil disinkronkan ke daftar Nilai siswa.",
        ]);
    }
}
