<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LmsAssignment;
use App\Models\LmsCourse;
use App\Models\LmsDiscussion;
use App\Models\LmsDiscussionReply;
use App\Models\LmsEnrollment;
use App\Models\LmsMaterial;
use App\Models\LmsMaterialProgress;
use App\Models\LmsMeetingAttendance;
use App\Models\LmsModule;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAnswer;
use App\Models\LmsQuizAttempt;
use App\Models\LmsSubmission;
use App\Models\ReputationLog;
use App\Models\Student;
use App\Services\AgoraTokenService;
use App\Services\LmsEnrollmentService;
use App\Services\LmsMeetingSyncService;
use App\Services\LmsProgressService;
use App\Services\PjjEmergencyService;
use App\Services\VocationalMajorFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentLmsMobileController extends Controller
{
    /**
     * Daftar kursus/mapel LMS aktif milik siswa beserta progres & tugas terdekat.
     */
    public function courses(Request $request): JsonResponse
    {
        \App\Services\LmsMeetingCleanupService::cleanupIfNeeded();
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        app(LmsEnrollmentService::class)->syncStudentEnrollments($student);
        PjjEmergencyService::autoRecordLmsAttendance($student, 'mobile_lms');

        $enrollments = LmsEnrollment::where('student_id', $student->id)
            ->whereIn('status', ['enrolled', 'in_progress'])
            ->whereHas('lmsClass.course', function ($q) use ($student) {
                if ($student->school_id) {
                    $q->where(function ($sq) use ($student) {
                        $sq->where('school_id', $student->school_id)
                            ->orWhereNull('school_id');
                    });
                }
            })
            ->with([
                'lmsClass.course' => fn ($q) => $q
                    ->with(['subject', 'teacher.user'])
                    ->withCount(['modules', 'materials', 'assignments']),
                'lmsClass.classroom',
            ])
            ->get();

        $courses = $enrollments
            ->map(fn ($e) => $e->lmsClass?->course)
            ->filter()
            ->unique('id')
            ->filter(function (LmsCourse $course) use ($student) {
                $keywords = VocationalMajorFilterService::getSubjectMajorKeywords(
                    $course->subject?->name ?? $course->title,
                    $course->subject?->code ?? null,
                    $course->title
                );

                return VocationalMajorFilterService::isStudentMatchingVocationalSubject(
                    $student,
                    $keywords
                );
            })
            ->values();

        $progressDetails = app(LmsProgressService::class)
            ->getMultipleCoursesProgressDetailsForStudent($courses, $student->id);

        $formattedCourses = $courses->map(function (LmsCourse $course) use ($progressDetails) {
            $progress = (int) round($progressDetails[$course->id]['overall'] ?? 0);
            $courseTitle = (string) ($course->course_name ?: $course->name ?: $course->title ?: $course->subject?->subject_name ?: $course->subject?->name ?: 'Kursus LMS');
            $subjectCode = method_exists($course, 'getShortCode')
                ? (string) $course->getShortCode()
                : (string) ($course->subject?->code ?: $course->subject?->subject_code ?: '');
            $teacherName = (string) ($course->teacher?->user?->name ?? $course->teacher?->full_name ?? $course->teacher?->name ?? '-');
            $teacherAvatarUrl = method_exists($course, 'getTeacherPhotoUrl')
                ? $course->getTeacherPhotoUrl()
                : null;

            return [
                'id' => (int) $course->id,
                'title' => $courseTitle,
                'subject_code' => $subjectCode,
                'subject_name' => (string) ($course->subject?->subject_name ?? $course->subject?->name ?? $courseTitle),
                'teacher_name' => $teacherName,
                'teacher_avatar_url' => $teacherAvatarUrl,
                'progress_percent' => $progress,
                'modules_count' => (int) ($course->modules_count ?? 0),
                'materials_count' => (int) ($course->materials_count ?? 0),
                'assignments_count' => (int) ($course->assignments_count ?? 0),
                'meeting_active' => (bool) $course->meeting_active,
                'meeting_started_at' => $course->meeting_started_at?->format('H:i'),
                'meeting_scheduled_at' => ($course->meeting_scheduled_at && $course->meeting_scheduled_at->isFuture())
                    ? $course->meeting_scheduled_at->format('d M Y, H:i') . ' WIB'
                    : null,
                'meeting_scheduled_iso' => ($course->meeting_scheduled_at && $course->meeting_scheduled_at->isFuture())
                    ? $course->meeting_scheduled_at->toIso8601String()
                    : null,
                'meeting_schedule_note' => ($course->meeting_scheduled_at && $course->meeting_scheduled_at->isFuture())
                    ? (string) ($course->meeting_schedule_note ?? '')
                    : null,
            ];
        })->values();

        $courseIds = $courses->pluck('id')->toArray();
        $upcomingAssignments = [];
        if (!empty($courseIds)) {
            $upcomingAssignments = LmsAssignment::whereIn('course_id', $courseIds)
                ->where('is_published', true)
                ->where(function ($q) {
                    $q->whereNull('deadline')->orWhere('deadline', '>=', now()->subDays(1));
                })
                ->with(['course.subject'])
                ->orderBy('deadline')
                ->limit(8)
                ->get()
                ->map(fn (LmsAssignment $a) => $this->formatAssignment($a, $student->id))
                ->values();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'courses' => $formattedCourses,
                'upcoming_assignments' => $upcomingAssignments,
            ],
        ]);
    }

    /**
     * Detail kursus LMS: daftar materi dan daftar tugas.
     */
    public function showCourse(Request $request, LmsCourse $course): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        if (!$this->isEnrolled($student, $course)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak terdaftar pada kursus LMS ini.',
            ], 403);
        }

        $course->load(['subject', 'teacher.user']);

        $completedMaterialIds = LmsMaterialProgress::where('student_id', $student->id)
            ->where('status', 'completed')
            ->pluck('material_id')
            ->toArray();

        $materialsCollection = LmsMaterial::with('module')
            ->where('course_id', $course->id)
            ->where('is_published', true)
            ->orderBy('order_number')
            ->orderBy('id')
            ->get()
            ->map(function (LmsMaterial $m) use ($completedMaterialIds, $course) {
                $resolvedUrl = $m->file_url;
                if (empty($resolvedUrl) && !empty($m->file_path)) {
                    $resolvedUrl = str_starts_with($m->file_path, 'http')
                        ? $m->file_path
                        : asset('storage/' . $m->file_path);
                }

                $detectedType = $this->detectMaterialType($m, $resolvedUrl);
                $embedUrl = $detectedType === 'youtube' && method_exists($m, 'getVideoEmbedUrl')
                    ? $m->getVideoEmbedUrl()
                    : $resolvedUrl;
                $isCompleted = in_array($m->id, $completedMaterialIds, true);
                $isLocked = $this->isMaterialLocked($m, $course, $completedMaterialIds);
                $rawType = strtolower((string) $m->material_type);
                $minReadSeconds = $isCompleted
                    ? 0
                    : ($rawType === 'video' || $detectedType === 'youtube'
                        ? 30
                        : (in_array($rawType, ['pdf', 'document'], true) || $detectedType === 'pdf'
                            ? 20
                            : (in_array($rawType, ['link', 'interactive'], true) ? 15 : 10)));

                return [
                    'id' => (int) $m->id,
                    'module_id' => $m->module_id ? (int) $m->module_id : null,
                    'title' => (string) $m->title,
                    'material_type' => (string) $m->material_type,
                    'detected_type' => $detectedType,
                    'content' => trim(strip_tags((string) ($m->content ?? ''))),
                    'raw_html' => (string) ($m->content ?? ''),
                    'file_url' => $resolvedUrl,
                    'embed_url' => $embedUrl,
                    'is_completed' => $isCompleted,
                    'is_locked' => $isLocked,
                    'min_read_seconds' => $minReadSeconds,
                ];
            })
            ->values();

        $modules = LmsModule::where('course_id', $course->id)
            ->where('is_active', true)
            ->orderBy('sequence')
            ->orderBy('id')
            ->get()
            ->map(function (LmsModule $mod) use ($materialsCollection) {
                $modMaterials = $materialsCollection
                    ->where('module_id', $mod->id)
                    ->values();

                return [
                    'id' => (int) $mod->id,
                    'title' => (string) $mod->title,
                    'description' => trim(strip_tags((string) ($mod->description ?? ''))),
                    'materials' => $modMaterials,
                ];
            })
            ->values();

        $assignedModuleIds = $modules->pluck('id')->toArray();
        $ungroupedMaterials = $materialsCollection
            ->filter(fn ($m) => empty($m['module_id']) || !in_array($m['module_id'], $assignedModuleIds, true))
            ->values();

        if ($ungroupedMaterials->isNotEmpty()) {
            $modules->push([
                'id' => 0,
                'title' => $modules->isEmpty() ? 'Daftar Materi' : 'Materi Lainnya',
                'description' => '',
                'materials' => $ungroupedMaterials,
            ]);
        }

        $assignments = LmsAssignment::where('course_id', $course->id)
            ->where('is_published', true)
            ->orderBy('deadline')
            ->orderByDesc('id')
            ->get()
            ->map(fn (LmsAssignment $a) => $this->formatAssignment($a, $student->id))
            ->values();

        $quizzes = LmsQuiz::where('course_id', $course->id)
            ->where('is_published', true)
            ->withCount('questions')
            ->orderByDesc('id')
            ->get()
            ->map(function (LmsQuiz $q) use ($student, $course) {
                $attempts = LmsQuizAttempt::where('quiz_id', $q->id)
                    ->where('student_id', $student->id)
                    ->get();
                $finished = $attempts->whereNotNull('finished_at');
                $bestScore = $finished->max('score');
                $isPassed = $finished->contains(fn ($a) => (bool) $a->is_passed);

                return [
                    'id' => (int) $q->id,
                    'title' => (string) $q->title,
                    'description' => trim(strip_tags((string) ($q->description ?? ''))),
                    'time_limit' => (int) ($q->time_limit ?? 0),
                    'passing_score' => (int) ($q->passing_score ?? 70),
                    'max_attempts' => (int) ($q->max_attempts ?? 1),
                    'questions_count' => (int) ($q->questions_count ?? 0),
                    'attempts_used' => $finished->count(),
                    'remaining_attempts' => method_exists($q, 'getRemainingAttempts') ? (int) $q->getRemainingAttempts($student->id) : max(0, (int) ($q->max_attempts ?? 1) - $finished->count()),
                    'can_attempt' => method_exists($q, 'canAttempt') ? (bool) $q->canAttempt($student->id) : ($finished->count() < (int) ($q->max_attempts ?? 1)),
                    'is_available' => method_exists($q, 'isAvailable') ? (bool) $q->isAvailable() : true,
                    'best_score' => $bestScore !== null ? (float) $bestScore : null,
                    'is_passed' => $isPassed,
                    'start_time' => optional($q->start_time)->format('d M Y, H:i'),
                    'end_time' => optional($q->end_time)->format('d M Y, H:i'),
                    'web_url' => url("/siswa/lms/{$course->id}"),
                ];
            })
            ->values();

        $courseTitle = (string) ($course->course_name ?: $course->name ?: $course->title ?: $course->subject?->subject_name ?: $course->subject?->name ?: 'Kursus LMS');

        return response()->json([
            'success' => true,
            'data' => [
                'course' => [
                    'id' => (int) $course->id,
                    'title' => $courseTitle,
                    'subject_code' => method_exists($course, 'getShortCode') ? (string) $course->getShortCode() : '',
                    'subject_name' => (string) ($course->subject?->subject_name ?? $course->subject?->name ?? $courseTitle),
                    'teacher_name' => (string) ($course->teacher?->user?->name ?? $course->teacher?->full_name ?? $course->teacher?->name ?? '-'),
                    'description' => trim(strip_tags((string) ($course->description ?? ''))),
                    'meeting_active' => (bool) $course->meeting_active,
                    'meeting_started_at' => $course->meeting_started_at?->format('H:i'),
                    'meeting_scheduled_at' => ($course->meeting_scheduled_at && $course->meeting_scheduled_at->isFuture())
                        ? $course->meeting_scheduled_at->format('d M Y, H:i') . ' WIB'
                        : null,
                    'meeting_scheduled_iso' => ($course->meeting_scheduled_at && $course->meeting_scheduled_at->isFuture())
                        ? $course->meeting_scheduled_at->toIso8601String()
                        : null,
                    'meeting_schedule_note' => ($course->meeting_scheduled_at && $course->meeting_scheduled_at->isFuture())
                        ? (string) ($course->meeting_schedule_note ?? '')
                        : null,
                ],
                'modules' => $modules,
                'materials' => $materialsCollection,
                'assignments' => $assignments,
                'quizzes' => $quizzes,
            ],
        ]);
    }

    /**
     * Tandai materi LMS telah selesai dibaca/dipelajari oleh siswa.
     */
    public function completeMaterial(Request $request, LmsMaterial $material): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $course = $material->course;
        if (!$course || !$this->isEnrolled($student, $course)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses materi tidak diizinkan.',
            ], 403);
        }

        $completedIds = LmsMaterialProgress::where('student_id', $student->id)
            ->where('status', 'completed')
            ->pluck('material_id')
            ->toArray();

        if ($this->isMaterialLocked($material, $course, $completedIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Materi ini masih terkunci. Selesaikan materi sebelumnya terlebih dahulu.',
            ], 422);
        }

        $progress = LmsMaterialProgress::firstOrCreate(
            [
                'material_id' => $material->id,
                'student_id' => $student->id,
            ],
            [
                'status' => 'in_progress',
                'first_viewed_at' => now(),
                'progress_percent' => 50,
            ]
        );

        if (method_exists($progress, 'markCompleted')) {
            $progress->markCompleted();
        } else {
            $progress->update([
                'status' => 'completed',
                'progress_percent' => 100,
                'completed_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Materi ditandai selesai.',
        ]);
    }

    /**
     * Kumpulkan jawaban tugas siswa (teks dan/atau berkas).
     */
    public function submitAssignment(Request $request, LmsAssignment $assignment): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $course = $assignment->course;
        if (!$course || !$this->isEnrolled($student, $course)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak terdaftar pada kursus tugas ini.',
            ], 403);
        }

        $request->validate([
            'submission_text' => 'nullable|string|max:10000',
            'file' => 'nullable|file|max:15360',
        ]);

        if (!$request->filled('submission_text') && !$request->hasFile('file')) {
            return response()->json([
                'success' => false,
                'message' => 'Isi jawaban teks atau lampirkan file tugas terlebih dahulu.',
            ], 422);
        }

        $existing = LmsSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $canResubmit = $existing
            && ($existing->status === 'draft'
                || $existing->status === 'revision_requested'
                || (bool) $assignment->allow_resubmit);

        if ($existing && !$canResubmit) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas ini tidak mengizinkan pengumpulan ulang.',
            ], 422);
        }

        $filePath = $existing?->file_path;
        $fileSize = $existing?->file_size;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $file->store('lms/submissions', 'public');
            $fileSize = $file->getSize();
        }

        $isLate = $assignment->deadline && now()->isAfter($assignment->deadline);
        $status = $isLate ? 'late' : 'submitted';

        $submission = LmsSubmission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ],
            [
                'submission_text' => $request->input('submission_text', $existing?->submission_text),
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'status' => $status,
                'submitted_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => $isLate
                ? 'Tugas berhasil dikumpulkan (terlambat dari tenggat).'
                : 'Tugas berhasil dikumpulkan.',
            'data' => [
                'status' => (string) $submission->status,
                'submitted_at' => optional($submission->submitted_at)->toIso8601String(),
                'submission_text' => $submission->submission_text,
                'file_url' => $submission->file_path ? asset('storage/' . $submission->file_path) : null,
            ],
        ]);
    }

    /**
     * Mulai atau lanjutkan pengerjaan kuis (mengikuti aturan main LmsController::startQuiz di Web).
     */
    public function startQuiz(Request $request, LmsQuiz $quiz): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $course = $quiz->course;
        if (!$course || !$this->isEnrolled($student, $course)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak terdaftar pada kursus kuis ini.',
            ], 403);
        }

        if (method_exists($quiz, 'isAvailable') && !$quiz->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Quiz ini belum tersedia atau sudah ditutup.',
            ], 422);
        }

        if (method_exists($quiz, 'canAttempt') && !$quiz->canAttempt($student->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah mencapai batas percobaan untuk quiz ini.',
            ], 422);
        }

        $attempt = LmsQuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->whereNull('finished_at')
            ->first();

        if (!$attempt || empty($attempt->question_ids)) {
            $allQuestionIds = $quiz->questions()->reorder()->pluck('id')->toArray();
            $selectedIds = $allQuestionIds;

            if ($quiz->question_sample_count && $quiz->question_sample_count > 0 && $quiz->question_sample_count < count($allQuestionIds)) {
                shuffle($allQuestionIds);
                $selectedIds = array_slice($allQuestionIds, 0, $quiz->question_sample_count);
            } elseif ($quiz->shuffle_questions) {
                shuffle($allQuestionIds);
                $selectedIds = $allQuestionIds;
            }

            if (!$attempt) {
                $attempt = LmsQuizAttempt::create([
                    'quiz_id' => $quiz->id,
                    'student_id' => $student->id,
                    'question_ids' => $selectedIds,
                    'started_at' => now(),
                ]);
            } else {
                $attempt->update(['question_ids' => $selectedIds]);
            }
        }

        $questions = $attempt->getQuestions();
        $elapsedSeconds = $attempt->started_at ? abs((int) now()->diffInSeconds($attempt->started_at)) : 0;
        $totalSeconds = $quiz->time_limit ? ($quiz->time_limit * 60) : null;
        $remainingSeconds = $totalSeconds !== null ? max(0, $totalSeconds - $elapsedSeconds) : null;

        $answerMap = $attempt->answers()->get()->keyBy('question_id');

        $formattedQuestions = $questions->map(function ($q) use ($quiz, $attempt, $answerMap) {
            $optionsList = [];
            if ($q->question_type === 'multiple_choice' && is_array($q->options)) {
                $rawOpts = $quiz->shuffle_questions && method_exists($q, 'getShuffledOptions')
                    ? $q->getShuffledOptions($attempt->id)
                    : $q->options;

                $firstOpt = $rawOpts[0] ?? null;
                $isAssoc = is_array($firstOpt) && isset($firstOpt['key']);
                if ($isAssoc) {
                    foreach ($rawOpts as $opt) {
                        $optionsList[] = [
                            'key' => (string) ($opt['key'] ?? ''),
                            'label' => trim(strip_tags((string) ($opt['text'] ?? $opt['label'] ?? $opt['value'] ?? ''))),
                        ];
                    }
                } else {
                    $alphabets = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
                    foreach (array_values($rawOpts) as $idx => $optText) {
                        $optionsList[] = [
                            'key' => (string) $idx,
                            'prefix' => $alphabets[$idx] ?? (string) ($idx + 1),
                            'label' => trim(strip_tags((string) $optText)),
                        ];
                    }
                }
            }

            $videoUrl = null;
            if (!empty($q->video_url)) {
                $rawVideo = trim((string) $q->video_url);
                if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]+)/i', $rawVideo, $m)) {
                    $videoUrl = 'https://www.youtube.com/embed/' . $m[1];
                } elseif (preg_match('/(?:v=|\/embed\/|&v=)([a-zA-Z0-9_-]+)/i', $rawVideo, $m)) {
                    $videoUrl = 'https://www.youtube.com/embed/' . $m[1];
                } else {
                    $videoUrl = $rawVideo;
                }
            }

            return [
                'id' => (int) $q->id,
                'question' => (string) $q->question,
                'question_type' => (string) $q->question_type,
                'image_url' => !empty($q->image_path) ? asset('storage/' . $q->image_path) : null,
                'video_url' => $videoUrl,
                'options' => $optionsList,
                'saved_answer' => $answerMap->has($q->id) ? (string) ($answerMap->get($q->id)->answer ?? '') : null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'attempt_id' => (int) $attempt->id,
                'quiz_title' => (string) $quiz->title,
                'time_limit' => (int) ($quiz->time_limit ?? 0),
                'remaining_seconds' => $remainingSeconds,
                'passing_score' => (int) ($quiz->passing_score ?? 70),
                'questions' => $formattedQuestions,
            ],
        ]);
    }

    /**
     * Kumpulkan jawaban kuis & hitung skor (mengikuti aturan main LmsController::submitQuiz di Web).
     */
    public function submitQuiz(Request $request, LmsQuizAttempt $attempt): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student || $attempt->student_id !== $student->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses percobaan kuis tidak diizinkan.',
            ], 403);
        }

        $claimed = LmsQuizAttempt::where('id', $attempt->id)
            ->whereNull('finished_at')
            ->update(['finished_at' => now()]);

        if ($claimed === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis sudah selesai dikerjakan sebelumnya.',
            ], 422);
        }

        try {
            $quiz = $attempt->quiz;
            $questions = $attempt->getQuestions();
            $submittedAnswers = $request->input('answers', []);

            $effectivePointsPerQuestion = $quiz->getEffectivePointsPerQuestion($questions->count());
            $isQuizLevelScoring = ($quiz->points_per_question !== null || $quiz->question_sample_count !== null);

            $totalScore = 0;
            $maxScore = $isQuizLevelScoring
                ? ($questions->count() * $effectivePointsPerQuestion)
                : $questions->sum('score');

            foreach ($questions as $question) {
                $answer = $submittedAnswers[(string) $question->id] ?? $submittedAnswers[$question->id] ?? null;
                $finalAnswer = $answer;
                $isCorrect = null;
                $questionScore = null;

                if ($question->isAutoGradable() && $question->correct_answer !== null && $question->correct_answer !== '') {
                    $studentAnswer = trim((string) ($answer ?? ''));
                    $correctAnswer = trim((string) $question->correct_answer);

                    if ($studentAnswer === '') {
                        $isCorrect = false;
                    } elseif ($question->question_type === 'multiple_choice' && $question->options) {
                        $options = $question->options;
                        $firstOpt = $options[0] ?? null;
                        $isAssoc = is_array($firstOpt) && isset($firstOpt['key']);

                        if ($isAssoc) {
                            $alphabets = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
                            if (preg_match('/^\d+$/', $correctAnswer)) {
                                $correctAnswer = $alphabets[(int) $correctAnswer] ?? $correctAnswer;
                            }
                            if (preg_match('/^\d+$/', $studentAnswer)) {
                                $studentAnswer = $alphabets[(int) $studentAnswer] ?? $studentAnswer;
                            }
                            $isCorrect = strtolower($studentAnswer) === strtolower($correctAnswer);
                        } else {
                            $alphabetMap = ['a' => 0, 'b' => 1, 'c' => 2, 'd' => 3, 'e' => 4, 'f' => 5, 'g' => 6];
                            if (!preg_match('/^\d+$/', $correctAnswer) && isset($alphabetMap[strtolower($correctAnswer)])) {
                                $correctAnswer = (string) $alphabetMap[strtolower($correctAnswer)];
                            }
                            if (!preg_match('/^\d+$/', $studentAnswer) && isset($alphabetMap[strtolower($studentAnswer)])) {
                                $studentAnswer = (string) $alphabetMap[strtolower($studentAnswer)];
                            }

                            $shuffledOptions = $quiz->shuffle_questions ? $question->getShuffledOptions($attempt->id) : $options;
                            $studentText = $shuffledOptions[(int) $studentAnswer] ?? null;
                            $correctText = $options[(int) $correctAnswer] ?? null;
                            $isCorrect = $studentText !== null && $correctText !== null
                                && strtolower(trim((string) $studentText)) === strtolower(trim((string) $correctText));

                            if ($studentText !== null && $quiz->shuffle_questions) {
                                foreach ($options as $k => $val) {
                                    if (strtolower(trim((string) $val)) === strtolower(trim((string) $studentText))) {
                                        $finalAnswer = (string) $k;
                                        break;
                                    }
                                }
                            }
                        }
                    } elseif ($question->question_type === 'true_false') {
                        $studentVal = strtolower(trim($studentAnswer));
                        $studentNormalized = in_array($studentVal, ['true', '1', 't', 'b', 'benar', 'yes', 'y'], true) ? 'true' : 'false';
                        $correctNormalized = method_exists($question, 'isTrueFalseBenar')
                            ? ($question->isTrueFalseBenar() ? 'true' : 'false')
                            : (in_array(strtolower(trim($correctAnswer)), ['true', '1', 't', 'b', 'benar', 'yes', 'y', 'a'], true) ? 'true' : 'false');
                        $isCorrect = $studentNormalized === $correctNormalized;
                    } else {
                        $isCorrect = strtolower(trim($studentAnswer)) === strtolower(trim($correctAnswer));
                    }

                    $pointVal = $isQuizLevelScoring ? $effectivePointsPerQuestion : $question->score;
                    $questionScore = $isCorrect ? $pointVal : 0;
                    $totalScore += $questionScore;
                }

                LmsQuizAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                    [
                        'answer' => $finalAnswer,
                        'is_correct' => $isCorrect,
                        'score' => $questionScore,
                    ]
                );
            }

            $scorePercentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 1) : 0.0;
            $isPassed = $scorePercentage >= $quiz->passing_score;

            $attempt->update([
                'finished_at' => now(),
                'score' => $scorePercentage,
                'is_passed' => $isPassed,
            ]);

            try {
                app(\App\Services\GradeService::class)->syncQuizAttemptToGrade($attempt);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('LMS mobile quiz sync failed: ' . $e->getMessage());
            }

            if ($student->user_id) {
                try {
                    $expEarned = 10 + (int) (($scorePercentage / 100) * 40);
                    \App\Models\ReputationLog::log(
                        $student->user_id,
                        $expEarned,
                        'lms_quiz',
                        'Menyelesaikan kuis: ' . $quiz->title . ' (' . number_format($scorePercentage, 1) . '%)',
                        $quiz
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Gagal memberikan EXP Quiz Mobile: ' . $e->getMessage());
                }
            }

            $remaining = method_exists($quiz, 'getRemainingAttempts') ? (int) $quiz->getRemainingAttempts($student->id) : 0;

            return response()->json([
                'success' => true,
                'message' => 'Quiz selesai! Skor: ' . number_format($scorePercentage, 1) . '%',
                'data' => [
                    'score' => (float) $scorePercentage,
                    'passing_score' => (int) ($quiz->passing_score ?? 70),
                    'is_passed' => (bool) $isPassed,
                    'show_result' => (bool) ($quiz->show_result ?? true),
                    'remaining_attempts' => $remaining,
                ],
            ]);
        } catch (\Throwable $e) {
            LmsQuizAttempt::where('id', $attempt->id)->update(['finished_at' => null]);
            throw $e;
        }
    }

    protected function isMaterialLocked(LmsMaterial $material, LmsCourse $course, array $completedMaterialIds): bool
    {
        $module = $material->module;
        $isSequential = ($course->is_sequential ?? false)
            || ($module && ($module->is_sequential ?? false))
            || !empty($material->prerequisite_material_id);

        if (!$isSequential) {
            return false;
        }

        if (!empty($material->prerequisite_material_id)
            && !in_array((int) $material->prerequisite_material_id, $completedMaterialIds, true)) {
            return true;
        }

        $previousMaterial = LmsMaterial::where('course_id', $material->course_id)
            ->where('is_published', true)
            ->where('id', '!=', $material->id)
            ->where('order_number', '<', $material->order_number)
            ->orderByDesc('order_number')
            ->first();

        if ($previousMaterial && !in_array((int) $previousMaterial->id, $completedMaterialIds, true)) {
            return true;
        }

        return false;
    }

    protected function detectMaterialType(LmsMaterial $m, ?string $url): string
    {
        $type = strtolower((string) $m->material_type);
        $lowerUrl = strtolower((string) ($url ?? ''));

        if ($lowerUrl === '') {
            return 'text';
        }

        if ((method_exists($m, 'isYouTubeVideo') && $m->isYouTubeVideo())
            || str_contains($lowerUrl, 'youtube.com')
            || str_contains($lowerUrl, 'youtu.be')) {
            return 'youtube';
        }

        if ($type === 'pdf' || str_ends_with($lowerUrl, '.pdf') || str_contains($lowerUrl, '.pdf?')) {
            return 'pdf';
        }

        if ($type === 'image' || preg_match('/\.(jpg|jpeg|png|webp|gif)(\?|$)/i', $lowerUrl)) {
            return 'image';
        }

        if ($type === 'video' || preg_match('/\.(mp4|webm|mov|m4v)(\?|$)/i', $lowerUrl)) {
            return 'video';
        }

        if ($type === 'interactive'
            || str_contains($lowerUrl, 'virtual-lab')
            || str_contains($lowerUrl, 'virtuallab')
            || str_contains($lowerUrl, '/lab')
            || str_contains($lowerUrl, 'phet')
            || str_contains($lowerUrl, 'wordwall')
            || str_contains($lowerUrl, 'game')) {
            return 'interactive';
        }

        if ($type === 'document' || preg_match('/\.(doc|docx|xls|xlsx|ppt|pptx|zip|rar)(\?|$)/i', $lowerUrl)) {
            return 'document';
        }

        if ($type === 'link' || str_starts_with($lowerUrl, 'http://') || str_starts_with($lowerUrl, 'https://')) {
            return 'link';
        }

        return 'document';
    }

    protected function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        return Student::with(['school', 'major'])->where('user_id', $user->id)->first();
    }

    protected function isEnrolled(Student $student, LmsCourse $course): bool
    {
        return LmsEnrollment::where('student_id', $student->id)
            ->whereIn('status', ['enrolled', 'in_progress', 'completed'])
            ->whereHas('lmsClass', fn ($q) => $q->where('course_id', $course->id))
            ->exists();
    }

    protected function formatAssignment(LmsAssignment $assignment, int $studentId): array
    {
        $submission = LmsSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $studentId)
            ->first();

        $courseTitle = (string) ($assignment->course?->course_name ?: $assignment->course?->name ?: $assignment->course?->title ?: $assignment->course?->subject?->subject_name ?: $assignment->course?->subject?->name ?: '');

        $submittedFiles = [];
        if ($submission) {
            $paths = !empty($submission->file_list) ? $submission->file_list : [];
            if (empty($paths) && !empty($submission->file_path)) {
                $paths[] = $submission->file_path;
            }
            if (empty($paths) && is_array($submission->file_paths)) {
                $paths = $submission->file_paths;
            }
            foreach (array_unique(array_filter($paths)) as $p) {
                $pStr = (string) $p;
                $isPdf = LmsSubmission::isPdfPath($pStr);
                $isImg = LmsSubmission::isImagePath($pStr);
                $submittedFiles[] = [
                    'name' => basename($pStr),
                    'type' => $isPdf ? 'pdf' : ($isImg ? 'image' : 'file'),
                    'url' => str_starts_with($pStr, 'http')
                        ? $pStr
                        : asset('storage/' . $pStr),
                ];
            }
        }

        return [
            'id' => (int) $assignment->id,
            'course_id' => (int) $assignment->course_id,
            'course_name' => $courseTitle,
            'title' => (string) $assignment->title,
            'description' => trim(strip_tags((string) ($assignment->description ?? ''))),
            'raw_description' => (string) ($assignment->description ?? ''),
            'deadline' => optional($assignment->deadline)->format('d M Y, H:i'),
            'is_overdue' => $assignment->deadline ? now()->isAfter($assignment->deadline) : false,
            'max_score' => (int) ($assignment->max_score ?? 100),
            'allow_resubmit' => (bool) ($assignment->allow_resubmit ?? false),
            'attachment_url' => $assignment->file_path ? asset('storage/' . $assignment->file_path) : null,
            'submission' => $submission ? [
                'status' => (string) $submission->status,
                'needs_revision' => $submission->status === 'revision_requested',
                'submission_text' => $submission->submission_text,
                'score' => $submission->score !== null ? (float) $submission->score : null,
                'feedback' => $submission->feedback ?: $submission->teacher_notes,
                'revision_notes' => $submission->status === 'revision_requested' ? $submission->revision_notes : null,
                'submitted_at' => optional($submission->submitted_at)->format('d M Y, H:i'),
                'file_name' => $submission->file_path ? basename((string) $submission->file_path) : null,
                'file_url' => $submission->file_path ? asset('storage/' . $submission->file_path) : ($submittedFiles[0]['url'] ?? null),
                'files' => $submittedFiles,
            ] : null,
        ];
    }

    /**
     * Gabung sesi live PembdaTEMU (Agora RTC + catat kehadiran).
     */
    public function joinMeeting(Request $request, LmsCourse $course): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        if (!$this->isEnrolled($student, $course)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak terdaftar di kursus ini.',
            ], 403);
        }

        if (!$course->meeting_active) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi PembdaTEMU untuk kelas ini sedang tidak aktif.',
            ], 422);
        }

        $sessionId = cache()->get('lms_meeting_session_' . $course->id);
        if ($sessionId) {
            $attendance = LmsMeetingAttendance::where('session_id', $sessionId)
                ->where('student_id', $student->id)
                ->first();

            if (!$attendance) {
                LmsMeetingAttendance::create([
                    'session_id' => $sessionId,
                    'course_id'  => $course->id,
                    'student_id' => $student->id,
                    'joined_at'  => now(),
                ]);
            } elseif ($attendance->left_at !== null) {
                $attendance->update(['left_at' => null]);
            }
        }

        $course->loadMissing(['subject', 'teacher.user']);
        $userId = (int) $request->user()->id;
        $studentName = (string) ($student->full_name ?? $request->user()->name ?? 'Siswa');
        $agoraChannel = AgoraTokenService::generateChannelName($course->id);
        $agoraToken = AgoraTokenService::buildToken($agoraChannel, $userId, AgoraTokenService::ROLE_SUBSCRIBER);
        $agoraAppId = (string) config('services.agora.app_id', '');

        LmsMeetingSyncService::syncUser(
            $course->id,
            $userId,
            $studentName,
            'siswa',
            $student->id
        );
        $state = LmsMeetingSyncService::getState($course->id, $userId);

        return response()->json([
            'success' => true,
            'data' => [
                'course_id' => (int) $course->id,
                'course_title' => (string) ($course->course_name ?: $course->name ?: $course->subject?->name ?: 'PembdaTEMU'),
                'teacher_name' => (string) ($course->teacher?->user?->name ?? $course->teacher?->full_name ?? 'Guru'),
                'teacher_user_id' => (int) ($course->teacher?->user_id ?? 0),
                'agora_app_id' => $agoraAppId,
                'agora_channel' => $agoraChannel,
                'agora_token' => $agoraToken,
                'agora_uid' => $userId,
                'student_name' => $studentName,
                'state' => $state,
            ],
        ]);
    }

    /**
     * Tinggalkan sesi PembdaTEMU — catat durasi kehadiran & poin reputasi.
     */
    public function leaveMeeting(Request $request, LmsCourse $course): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $sessionId = cache()->get('lms_meeting_session_' . $course->id);
        $pointsAwarded = 0;
        $durationLabel = '';

        if ($sessionId) {
            $attendance = LmsMeetingAttendance::where('session_id', $sessionId)
                ->where('student_id', $student->id)
                ->whereNull('left_at')
                ->first();

            if ($attendance) {
                $attendance->recordLeave();
                $durationLabel = (string) ($attendance->duration_label ?? '');

                $studentUserId = $student->user_id ?? $request->user()->id;
                if ($attendance->duration_seconds >= 300 && $studentUserId) {
                    ReputationLog::log(
                        $studentUserId,
                        25,
                        'lms_meeting_attendance',
                        "Kehadiran KBM Live PembdaTEMU: {$course->course_name} ({$durationLabel})",
                        $attendance
                    );
                    $pointsAwarded = 25;
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'points_awarded' => $pointsAwarded,
                'duration_label' => $durationLabel,
            ],
        ]);
    }

    /**
     * Heartbeat & interaksi real-time PembdaTEMU (Angkat Tangan, Mood, Chat).
     */
    public function syncMeeting(Request $request, LmsCourse $course): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student || !$this->isEnrolled($student, $course)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        $userId = (int) $request->user()->id;
        $studentName = (string) ($student->full_name ?? $request->user()->name ?? 'Siswa');
        $action = $request->input('action');
        $extra = [];

        if ($request->has('raise_hand')) {
            $extra['raise_hand'] = $request->boolean('raise_hand');
        }
        if ($request->filled('mood')) {
            $extra['mood'] = (string) $request->input('mood');
        }

        LmsMeetingSyncService::syncUser(
            $course->id,
            $userId,
            $studentName,
            'siswa',
            $student->id,
            $extra
        );

        if ($action === 'send_chat') {
            $text = trim((string) $request->input('text', ''));
            if ($text !== '') {
                LmsMeetingSyncService::sendChat(
                    $course->id,
                    $userId,
                    $studentName,
                    'siswa',
                    $request->input('recipient_id', 'all'),
                    (string) $request->input('recipient_name', 'Semua Orang'),
                    $text
                );
            }
        } elseif ($action === 'vote_poll') {
            LmsMeetingSyncService::votePoll($course->id, $userId, (int) $request->input('option_index', 0));
        } elseif ($action === 'ask_question') {
            $text = trim((string) $request->input('text', ''));
            if ($text !== '') {
                LmsMeetingSyncService::askQuestion($course->id, $userId, $studentName, 'siswa', $text);
            }
        } elseif ($action === 'upvote_qa') {
            $questionId = (string) $request->input('question_id', '');
            if ($questionId !== '') {
                LmsMeetingSyncService::upvoteQuestion($course->id, $questionId, $userId);
            }
        } elseif ($action === 'submit_quiz_answer') {
            LmsMeetingSyncService::submitQuizAnswer($course->id, $userId, $studentName, (int) $request->input('answer_index', 0));
        }

        $state = LmsMeetingSyncService::getState($course->id, $userId);
        $state['is_active'] = (bool) ($course->meeting_active && cache()->has('lms_meeting_session_' . $course->id));

        return response()->json([
            'success' => true,
            'data' => $state,
        ]);
    }

    /**
     * GET /api/v1/student/lms/courses/{course}/discussions
     */
    public function discussions(Request $request, LmsCourse $course): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }
        if (!$this->isEnrolled($student, $course)) {
            return response()->json(['success' => false, 'message' => 'Anda belum terdaftar di kelas ini.'], 403);
        }

        $userId = (int) $request->user()->id;
        $discussions = $course->discussions()
            ->with(['author:id,name,role', 'latestReply.author:id,name'])
            ->withCount('replies')
            ->orderByDesc('is_pinned')
            ->orderByDesc('last_reply_at')
            ->orderByDesc('created_at')
            ->take(50)
            ->get()
            ->map(fn (LmsDiscussion $d) => [
                'id'            => (int) $d->id,
                'title'         => (string) $d->title,
                'content'       => (string) $d->content,
                'type'          => (string) ($d->type ?? 'discussion'),
                'type_label'    => (string) ($d->type_label ?? 'Diskusi'),
                'is_pinned'     => (bool) $d->is_pinned,
                'is_locked'     => (bool) $d->is_locked,
                'is_resolved'   => (bool) $d->is_resolved,
                'replies_count' => (int) ($d->replies_count ?? 0),
                'author_name'   => (string) ($d->author?->name ?? 'Pengguna'),
                'author_role'   => (string) ($d->author?->role ?? 'siswa'),
                'is_mine'       => (int) $d->user_id === $userId,
                'created_at'    => $d->created_at ? $d->created_at->format('d M Y H:i') : '',
                'last_reply_by' => $d->latestReply?->author?->name,
                'last_reply_at' => $d->last_reply_at ? $d->last_reply_at->format('d M Y H:i') : null,
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data'    => $discussions,
        ]);
    }

    /**
     * POST /api/v1/student/lms/courses/{course}/discussions
     */
    public function storeDiscussion(Request $request, LmsCourse $course): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }
        if (!$this->isEnrolled($student, $course)) {
            return response()->json(['success' => false, 'message' => 'Anda belum terdaftar di kelas ini.'], 403);
        }

        $validated = $request->validate([
            'title'   => 'required|string|max:300',
            'content' => 'required|string',
            'type'    => 'required|in:discussion,question',
        ]);

        $discussion = $course->discussions()->create([
            'user_id' => $request->user()->id,
            'title'   => trim($validated['title']),
            'content' => trim($validated['content']),
            'type'    => $validated['type'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Topik diskusi berhasil dibuat.',
            'data'    => ['id' => (int) $discussion->id],
        ], 201);
    }

    /**
     * GET /api/v1/student/lms/courses/{course}/discussions/{discussion}
     */
    public function showDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }
        if (!$this->isEnrolled($student, $course) || (int) $discussion->course_id !== (int) $course->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $userId = (int) $request->user()->id;
        $discussion->load([
            'author:id,name,role',
            'topLevelReplies' => fn ($q) => $q->with(['author:id,name,role', 'children.author:id,name,role'])->orderBy('created_at'),
        ]);

        $formatReply = function (LmsDiscussionReply $r) use ($userId): array {
            return [
                'id'                  => (int) $r->id,
                'author_name'         => (string) ($r->author?->name ?? 'Pengguna'),
                'author_role'         => (string) ($r->author?->role ?? 'siswa'),
                'content'             => (string) $r->content,
                'is_best_answer'      => (bool) $r->is_best_answer,
                'is_teacher_verified' => (bool) $r->is_teacher_verified,
                'is_mine'             => (int) $r->user_id === $userId,
                'created_at'          => $r->created_at ? $r->created_at->format('d M Y H:i') : '',
                'children'            => $r->relationLoaded('children')
                    ? $r->children->map(fn (LmsDiscussionReply $ch) => [
                        'id'                  => (int) $ch->id,
                        'author_name'         => (string) ($ch->author?->name ?? 'Pengguna'),
                        'author_role'         => (string) ($ch->author?->role ?? 'siswa'),
                        'content'             => (string) $ch->content,
                        'is_best_answer'      => (bool) $ch->is_best_answer,
                        'is_teacher_verified' => (bool) $ch->is_teacher_verified,
                        'is_mine'             => (int) $ch->user_id === $userId,
                        'created_at'          => $ch->created_at ? $ch->created_at->format('d M Y H:i') : '',
                        'children'            => [],
                    ])->values()->all()
                    : [],
            ];
        };

        return response()->json([
            'success' => true,
            'data'    => [
                'discussion' => [
                    'id'          => (int) $discussion->id,
                    'title'       => (string) $discussion->title,
                    'content'     => (string) $discussion->content,
                    'type'        => (string) ($discussion->type ?? 'discussion'),
                    'type_label'  => (string) ($discussion->type_label ?? 'Diskusi'),
                    'is_pinned'   => (bool) $discussion->is_pinned,
                    'is_locked'   => (bool) $discussion->is_locked,
                    'is_resolved' => (bool) $discussion->is_resolved,
                    'author_name' => (string) ($discussion->author?->name ?? 'Pengguna'),
                    'author_role' => (string) ($discussion->author?->role ?? 'siswa'),
                    'is_mine'     => (int) $discussion->user_id === $userId,
                    'created_at'  => $discussion->created_at ? $discussion->created_at->format('d M Y H:i') : '',
                ],
                'replies' => $discussion->topLevelReplies->map($formatReply)->values()->all(),
            ],
        ]);
    }

    /**
     * PUT /api/v1/student/lms/courses/{course}/discussions/{discussion}
     */
    public function updateDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student || !$this->isEnrolled($student, $course) || (int) $discussion->course_id !== (int) $course->id || (int) $discussion->user_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'title'   => 'required|string|max:300',
            'content' => 'required|string',
            'type'    => 'required|in:discussion,question',
        ]);

        $discussion->update([
            'title'   => trim($validated['title']),
            'content' => trim($validated['content']),
            'type'    => $validated['type'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Topik diskusi berhasil diperbarui.',
        ]);
    }

    /**
     * POST /api/v1/student/lms/courses/{course}/discussions/{discussion}/reply
     */
    public function replyDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }
        if (!$this->isEnrolled($student, $course) || (int) $discussion->course_id !== (int) $course->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        if ($discussion->is_locked) {
            return response()->json(['success' => false, 'message' => 'Diskusi ini sudah dikunci.'], 422);
        }

        $validated = $request->validate([
            'content'   => 'required|string',
            'parent_id' => 'nullable|integer|exists:lms_discussion_replies,id',
        ]);

        $discussion->replies()->create([
            'user_id'   => $request->user()->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'content'   => trim($validated['content']),
        ]);

        $discussion->incrementRepliesCount();

        return response()->json([
            'success' => true,
            'message' => 'Balasan berhasil ditambahkan.',
        ], 201);
    }

    protected function studentNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Data profil siswa tidak ditemukan untuk akun ini.',
        ], 404);
    }
}
