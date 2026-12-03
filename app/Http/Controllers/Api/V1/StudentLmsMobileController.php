<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LmsAssignment;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsMaterial;
use App\Models\LmsMaterialProgress;
use App\Models\LmsModule;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsSubmission;
use App\Models\Student;
use App\Services\LmsEnrollmentService;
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

    protected function studentNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Data profil siswa tidak ditemukan untuk akun ini.',
        ], 404);
    }
}
