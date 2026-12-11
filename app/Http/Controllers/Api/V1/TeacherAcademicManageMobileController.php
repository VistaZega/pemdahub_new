<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CbtExam;
use App\Models\CbtExamParticipant;
use App\Models\CbtExamQuestion;
use App\Models\CbtQuestion;
use App\Models\CbtQuestionBank;
use App\Models\CbtQuestionOption;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Grade;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentCounselingRecord;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\CbtService;
use App\Services\VocationalMajorFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeacherAcademicManageMobileController extends Controller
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
        if ($teacher && $teacher->id) {
            return [(int) $teacher->id];
        }
        return [];
    }

    /**
     * GET /api/v1/teacher/cbt/exams
     */
    public function cbtIndex(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $user = $request->user();
        $isExecutive = $user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan();
        $tIds = $this->teacherIdsFor($request, $teacher);

        $exams = CbtExam::with(['subject:id,subject_name,name'])
            ->withCount(['examQuestions as questions_count', 'sessions as sessions_count'])
            ->when(
                !empty($tIds) && !$isExecutive,
                fn ($q) => $q->whereIn('teacher_id', $tIds),
                fn ($q) => $isExecutive ? $q->take(40) : $q->whereRaw('1 = 0')
            )
            ->latest('id')
            ->get()
            ->map(fn (CbtExam $e) => [
                'id'               => (int) $e->id,
                'title'            => (string) $e->exam_title,
                'exam_type'        => strtoupper((string) ($e->exam_type ?? 'CBT')),
                'subject_name'     => (string) ($e->subject?->subject_name ?? $e->subject?->name ?? '-'),
                'duration_minutes' => (int) ($e->duration_minutes ?? 60),
                'passing_score'    => (float) ($e->passing_score ?? 75),
                'status'           => (string) ($e->status ?? 'draft'),
                'is_paused'        => (bool) $e->is_paused,
                'access_code'      => $e->access_code,
                'questions_count'  => (int) $e->questions_count,
                'sessions_count'   => (int) $e->sessions_count,
                'start_time'       => $e->start_time ? $e->start_time->format('d M Y H:i') : '-',
                'end_time'         => $e->end_time ? $e->end_time->format('d M Y H:i') : '-',
            ])->values()->all();

        return response()->json(['success' => true, 'data' => $exams]);
    }

    /**
     * POST /api/v1/teacher/cbt/exams
     */
    public function cbtStore(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request, true);
        if (!$teacher || !$teacher->id) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'school_id'        => 'nullable|integer|exists:schools,id',
            'subject_id'       => 'required|integer|exists:subjects,id',
            'exam_title'       => 'required|string|max:200',
            'exam_type'        => 'required|in:tugas,quiz,uts,uas,remedial,tryout',
            'duration_minutes' => 'required|integer|min:5|max:300',
            'passing_score'    => 'nullable|numeric|min:0|max:100',
            'max_attempts'     => 'nullable|integer|min:1|max:5',
            'access_code'      => 'nullable|string|max:20',
            'start_time'       => 'nullable|date',
            'end_time'         => 'nullable|date',
            'classroom_ids'    => 'required|array|min:1',
            'classroom_ids.*'  => 'integer|exists:classrooms,id',
        ]);

        $classroomIds = array_values(array_unique(array_map('intval', $validated['classroom_ids'])));
        $firstClassroom = Classroom::find($classroomIds[0]);
        $schoolId = (int) ($validated['school_id'] ?? $firstClassroom?->school_id ?? $teacher->school_id ?? 1);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $activeSem = Semester::where('is_active', true)->first();

        $startTime = !empty($validated['start_time']) ? \Carbon\Carbon::parse($validated['start_time']) : now();
        $endTime = !empty($validated['end_time']) ? \Carbon\Carbon::parse($validated['end_time']) : now()->addDays(7);

        $exam = CbtExam::create([
            'school_id'           => $schoolId,
            'subject_id'          => (int) $validated['subject_id'],
            'teacher_id'          => $teacher->id,
            'academic_year_id'    => $activeYear?->id,
            'semester_id'         => $activeSem?->id,
            'exam_title'          => trim($validated['exam_title']),
            'exam_type'           => $validated['exam_type'],
            'status'              => 'active',
            'start_time'          => $startTime,
            'end_time'            => $endTime,
            'duration_minutes'    => (int) $validated['duration_minutes'],
            'total_questions_shown' => 0,
            'randomize_questions' => true,
            'randomize_options'   => true,
            'show_result'         => true,
            'show_answer_key'     => false,
            'allow_review'        => true,
            'passing_score'       => (float) ($validated['passing_score'] ?? 75),
            'max_attempts'        => (int) ($validated['max_attempts'] ?? 1),
            'access_code'         => !empty($validated['access_code']) ? strtoupper(trim($validated['access_code'])) : null,
            'prevent_tab_switch'  => true,
            'auto_sync_grade'     => true,
            'created_by'          => $request->user()->id,
        ]);

        foreach ($classroomIds as $cid) {
            CbtExamParticipant::firstOrCreate([
                'exam_id'      => $exam->id,
                'classroom_id' => $cid,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ujian CBT berhasil dibuat. Tambahkan soal sekarang.',
            'data'    => ['id' => (int) $exam->id],
        ], 201);
    }

    /**
     * GET /api/v1/teacher/cbt/exams/{exam}
     */
    public function cbtShow(Request $request, CbtExam $exam): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $exam->loadMissing(['subject:id,subject_name,name']);
        $questions = $exam->examQuestions()
            ->with(['question.options'])
            ->orderBy('sort_order')
            ->get()
            ->map(function (CbtExamQuestion $eq) {
                $q = $eq->question;
                if (!$q) return null;
                $correctOpt = $q->options->firstWhere('is_correct', true)?->option_label;
                return [
                    'id'            => (int) $q->id,
                    'question_type' => (string) $q->question_type,
                    'question_text' => (string) $q->question_text,
                    'points'        => (int) ($eq->points_override ?? $q->points ?? 10),
                    'correct_label' => $correctOpt ?: $q->answer_key,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'exam' => [
                    'id'               => (int) $exam->id,
                    'title'            => (string) $exam->exam_title,
                    'exam_type'        => strtoupper((string) ($exam->exam_type ?? 'CBT')),
                    'subject_name'     => (string) ($exam->subject?->subject_name ?? $exam->subject?->name ?? '-'),
                    'status'           => (string) $exam->status,
                    'is_paused'        => (bool) $exam->is_paused,
                    'access_code'      => $exam->access_code,
                    'duration_minutes' => (int) $exam->duration_minutes,
                ],
                'questions' => $questions,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/cbt/exams/{exam}/questions
     */
    public function cbtStoreQuestion(Request $request, CbtExam $exam): JsonResponse
    {
        $teacher = $this->resolveTeacher($request, true);
        if (!$teacher || !$teacher->id) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'question_text'   => 'required|string',
            'question_type'   => 'required|in:multiple_choice,true_false,essay',
            'points'          => 'required|integer|min:1|max:100',
            'difficulty'      => 'nullable|in:easy,medium,hard,Easy,Medium,Hard',
            'correct_label'   => 'nullable|string',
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

        $bank = CbtQuestionBank::firstOrCreate(
            [
                'school_id'  => $exam->school_id,
                'subject_id' => $exam->subject_id,
                'teacher_id' => $teacher->id,
            ],
            [
                'academic_year_id' => $exam->academic_year_id,
                'bank_name'        => 'Bank Soal ' . ($exam->exam_title ?? 'CBT'),
                'is_active'        => true,
                'is_shared'        => false,
            ]
        );

        DB::transaction(function () use ($exam, $bank, $validated, $options, $imagePath, $difficulty) {
            $q = CbtQuestion::create([
                'question_bank_id' => $bank->id,
                'question_type'    => $validated['question_type'],
                'question_text'    => trim($validated['question_text']),
                'question_image'   => $imagePath,
                'difficulty'       => $difficulty,
                'points'           => (int) $validated['points'],
                'is_active'        => true,
            ]);

            if ($validated['question_type'] === 'multiple_choice' && !empty($options)) {
                $correctLabel = strtoupper(trim((string) ($validated['correct_label'] ?? 'A')));
                foreach ($options as $idx => $opt) {
                    $lbl = strtoupper(trim((string) $opt['label']));
                    CbtQuestionOption::create([
                        'question_id'  => $q->id,
                        'option_label' => $lbl,
                        'option_text'  => trim((string) $opt['text']),
                        'is_correct'   => $lbl === $correctLabel,
                        'sort_order'   => $idx + 1,
                    ]);
                }
            } elseif ($validated['question_type'] === 'true_false') {
                $correctLabel = strtoupper(trim((string) ($validated['correct_label'] ?? 'A')));
                CbtQuestionOption::create([
                    'question_id'  => $q->id,
                    'option_label' => 'A',
                    'option_text'  => 'Benar',
                    'is_correct'   => $correctLabel === 'A' || $correctLabel === 'TRUE',
                    'sort_order'   => 1,
                ]);
                CbtQuestionOption::create([
                    'question_id'  => $q->id,
                    'option_label' => 'B',
                    'option_text'  => 'Salah',
                    'is_correct'   => $correctLabel === 'B' || $correctLabel === 'FALSE',
                    'sort_order'   => 2,
                ]);
            }

            $sortOrder = (int) ($exam->examQuestions()->max('sort_order') ?? 0) + 1;
            CbtExamQuestion::create([
                'exam_id'    => $exam->id,
                'question_id' => $q->id,
                'sort_order' => $sortOrder,
            ]);

            $bank->update(['total_questions' => $bank->questions()->count()]);
            $exam->update(['total_questions_shown' => $exam->examQuestions()->count()]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Soal CBT berhasil ditambahkan.',
        ], 201);
    }

    /**
     * DELETE /api/v1/teacher/cbt/exams/{exam}/questions/{question}
     */
    public function cbtDestroyQuestion(Request $request, CbtExam $exam, CbtQuestion $question): JsonResponse
    {
        CbtExamQuestion::where('exam_id', $exam->id)->where('question_id', $question->id)->delete();
        $exam->update(['total_questions_shown' => $exam->examQuestions()->count()]);
        return response()->json(['success' => true, 'message' => 'Soal dihapus dari ujian CBT.']);
    }

    /**
     * POST /api/v1/teacher/cbt/exams/{exam}/toggle-status
     */
    public function cbtToggleStatus(Request $request, CbtExam $exam): JsonResponse
    {
        $action = (string) $request->input('action', 'activate');
        if ($action === 'pause') {
            $this->cbtService->pauseExam($exam);
            $msg = 'Ujian CBT dijeda.';
        } elseif ($action === 'resume') {
            $this->cbtService->resumeExam($exam);
            $msg = 'Ujian CBT dilanjutkan.';
        } elseif ($action === 'finish') {
            $exam->update(['status' => 'completed', 'is_paused' => false]);
            $msg = 'Ujian CBT ditandai selesai.';
        } else {
            $exam->update(['status' => 'active', 'is_paused' => false]);
            $msg = 'Ujian CBT diaktifkan.';
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'data'    => ['status' => (string) $exam->fresh()->status, 'is_paused' => (bool) $exam->fresh()->is_paused],
        ]);
    }

    /**
     * GET /api/v1/teacher/grades/form?classroom_id=...&subject_id=...&grade_type=...
     */
    public function gradesForm(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $classroomId = (int) $request->query('classroom_id', 0);
        $subjectId = (int) $request->query('subject_id', 0);
        $gradeType = (string) $request->query('grade_type', 'tugas');
        $activeSem = Semester::where('is_active', true)->first();

        $studentsList = [];
        if ($classroomId > 0) {
            $classroom = Classroom::find($classroomId);
            if ($classroom) {
                $students = $classroom->students()
                    ->whereIn('student_classes.status', ['aktif', 'enrolled', 'active'])
                    ->orderBy('full_name')
                    ->get();

                if ($subjectId > 0) {
                    $subj = Subject::with(['programKeahlian', 'major'])->find($subjectId);
                    if ($subj) {
                        $filtered = app(VocationalMajorFilterService::class)->filterStudents($students, $subj, $classroom);
                        if ($filtered->isNotEmpty()) {
                            $students = $filtered;
                        }
                    }
                }

                $existingGrades = ($subjectId > 0 && $activeSem)
                    ? Grade::whereIn('student_id', $students->pluck('id'))
                        ->where('subject_id', $subjectId)
                        ->where('semester_id', $activeSem->id)
                        ->where('grade_type', $gradeType)
                        ->latest('id')
                        ->get()
                        ->unique('student_id')
                        ->keyBy('student_id')
                    : collect();

                foreach ($students as $st) {
                    $g = $existingGrades->get($st->id);
                    $studentsList[] = [
                        'id'        => (int) $st->id,
                        'full_name' => (string) $st->full_name,
                        'nis'       => (string) ($st->nis ?? ''),
                        'score'     => $g ? (float) $g->score : null,
                        'notes'     => $g?->notes,
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'semester_name' => (string) ($activeSem?->name ?? 'Semester Aktif'),
                'students'      => $studentsList,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/grades/store
     */
    public function gradesStore(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request, true);
        if (!$teacher || !$teacher->id) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'subject_id' => 'required|integer|exists:subjects,id',
            'grade_type' => 'required|in:tugas,uts,uas,sikap',
            'notes'      => 'nullable|string|max:255',
            'scores'     => 'required|array',
        ]);

        $activeSem = Semester::where('is_active', true)->first();
        if (!$activeSem) {
            return response()->json(['success' => false, 'message' => 'Tidak ada semester aktif.'], 422);
        }

        $saved = 0;
        foreach ($validated['scores'] as $sid => $rawScore) {
            if ($rawScore === null || $rawScore === '') {
                continue;
            }
            $score = (float) $rawScore;
            if ($score < 0 || $score > 100) {
                continue;
            }
            Grade::updateOrCreate(
                [
                    'student_id'  => (int) $sid,
                    'subject_id'  => (int) $validated['subject_id'],
                    'semester_id' => $activeSem->id,
                    'grade_type'  => $validated['grade_type'],
                ],
                [
                    'teacher_id' => $teacher->id,
                    'score'      => $score,
                    'notes'      => $validated['notes'] ?? 'Input Nilai Mobile Guru',
                    'created_by' => $request->user()->id,
                ]
            );
            $saved++;
        }

        return response()->json([
            'success' => true,
            'message' => "Berhasil menyimpan nilai untuk {$saved} siswa.",
        ]);
    }

    /**
     * GET /api/v1/teacher/counseling
     */
    public function counselingIndex(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $classroomId = (int) $request->query('classroom_id', 0);
        $students = [];
        if ($classroomId > 0) {
            $cls = Classroom::find($classroomId);
            if ($cls) {
                $students = $cls->students()
                    ->whereIn('student_classes.status', ['aktif', 'enrolled', 'active'])
                    ->orderBy('full_name')
                    ->get()
                    ->map(fn ($s) => ['id' => (int) $s->id, 'full_name' => (string) $s->full_name, 'nis' => (string) ($s->nis ?? '')])
                    ->values()
                    ->all();
            }
        }

        $records = StudentCounselingRecord::with(['student:id,full_name,nis', 'counselor:id,name'])
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->take(40)
            ->get()
            ->map(fn (StudentCounselingRecord $r) => [
                'id'              => (int) $r->id,
                'student_name'    => (string) ($r->student?->full_name ?? 'Siswa'),
                'record_type'     => (string) ($r->record_type ?? 'konseling'),
                'category'        => (string) ($r->category ?? ''),
                'title'           => (string) ($r->title ?? ''),
                'description'     => (string) ($r->description ?? ''),
                'follow_up'       => (string) ($r->follow_up ?? $r->action_taken ?? ''),
                'counselor_name'  => (string) ($r->counselor?->name ?? 'Guru'),
                'parent_notified' => (bool) $r->parent_notified,
                'date'            => $r->incident_date ? $r->incident_date->format('d M Y') : '',
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'students' => $students,
                'records'  => $records,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/counseling
     */
    public function counselingStore(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'student_id'      => 'required|integer|exists:students,id',
            'record_type'     => 'required|in:konseling,bimbingan,prestasi,pelanggaran',
            'category'        => 'nullable|string|max:100',
            'title'           => 'required|string|max:200',
            'description'     => 'required|string',
            'follow_up'       => 'nullable|string',
            'parent_notified' => 'nullable|boolean',
        ]);

        $student = Student::findOrFail((int) $validated['student_id']);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $activeSem = Semester::where('is_active', true)->first();

        StudentCounselingRecord::create([
            'student_id'      => $student->id,
            'school_id'       => $student->school_id ?? $teacher->school_id,
            'academic_year_id' => $activeYear?->id,
            'semester_id'     => $activeSem?->id,
            'record_type'     => $validated['record_type'],
            'category'        => $validated['category'] ?? ucfirst($validated['record_type']),
            'title'           => trim($validated['title']),
            'description'     => trim($validated['description']),
            'action_taken'    => $validated['follow_up'] ?? null,
            'follow_up'       => $validated['follow_up'] ?? null,
            'incident_date'   => now()->toDateString(),
            'parent_notified' => (bool) ($validated['parent_notified'] ?? true),
            'parent_notified_date' => ($validated['parent_notified'] ?? true) ? now()->toDateString() : null,
            'status'          => 'open',
            'counselor_id'    => $request->user()->id,
            'is_confidential' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Catatan perkembangan / BK siswa berhasil disimpan.',
        ], 201);
    }
}
