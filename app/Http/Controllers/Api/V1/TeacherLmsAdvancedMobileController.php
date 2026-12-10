<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\LmsAssignment;
use App\Models\LmsClass;
use App\Models\LmsCourse;
use App\Models\LmsDiscussion;
use App\Models\LmsDiscussionReply;
use App\Models\LmsEnrollment;
use App\Models\LmsMaterial;
use App\Models\LmsMaterialProgress;
use App\Models\LmsModule;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizQuestion;
use App\Models\LmsSubmission;
use App\Models\Notification;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\LmsEnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TeacherLmsAdvancedMobileController extends Controller
{
    private function resolveTeacher(Request $request): ?Teacher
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

    private function ownsCourse(Request $request, ?Teacher $teacher, LmsCourse $course): bool
    {
        $user = $request->user();
        if ($user && ($user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan())) {
            return true;
        }
        if (!$teacher) {
            return false;
        }
        $tIds = method_exists($user, 'teacherIds') ? $user->teacherIds() : [];
        if (empty($tIds) && $teacher->id) {
            $tIds = [(int) $teacher->id];
        }
        return in_array((int) $course->teacher_id, array_map('intval', $tIds), true);
    }

    // ----------------------------------------------------------------
    // 1. DISKUSI LMS SISI GURU
    // ----------------------------------------------------------------

    public function discussions(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $userId = (int) $request->user()->id;
        $list = $course->discussions()
            ->with(['author:id,name,role'])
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
            ])
            ->values()
            ->all();

        return response()->json(['success' => true, 'data' => $list]);
    }

    public function storeDiscussion(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'title'     => 'required|string|max:300',
            'content'   => 'required|string',
            'type'      => 'required|in:discussion,question,announcement',
            'is_pinned' => 'nullable|boolean',
        ]);

        $d = $course->discussions()->create([
            'user_id'   => $request->user()->id,
            'title'     => trim($validated['title']),
            'content'   => trim($validated['content']),
            'type'      => $validated['type'],
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Topik diskusi berhasil dibuat.',
            'data'    => ['id' => (int) $d->id],
        ], 201);
    }

    public function showDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course) || (int) $discussion->course_id !== (int) $course->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $userId = (int) $request->user()->id;
        $discussion->load([
            'author:id,name,role',
            'topLevelReplies' => fn ($q) => $q->with(['author:id,name,role', 'children.author:id,name,role'])->orderBy('created_at'),
        ]);

        $replies = $discussion->topLevelReplies->map(fn (LmsDiscussionReply $r) => [
            'id'                  => (int) $r->id,
            'author_name'         => (string) ($r->author?->name ?? 'Pengguna'),
            'author_role'         => (string) ($r->author?->role ?? 'siswa'),
            'content'             => (string) $r->content,
            'is_best_answer'      => (bool) $r->is_best_answer,
            'is_teacher_verified' => (bool) $r->is_teacher_verified,
            'is_mine'             => (int) $r->user_id === $userId,
            'created_at'          => $r->created_at ? $r->created_at->format('d M Y H:i') : '',
            'children'            => $r->children->map(fn (LmsDiscussionReply $ch) => [
                'id'                  => (int) $ch->id,
                'author_name'         => (string) ($ch->author?->name ?? 'Pengguna'),
                'author_role'         => (string) ($ch->author?->role ?? 'siswa'),
                'content'             => (string) $ch->content,
                'is_best_answer'      => (bool) $ch->is_best_answer,
                'is_teacher_verified' => (bool) $ch->is_teacher_verified,
                'is_mine'             => (int) $ch->user_id === $userId,
                'created_at'          => $ch->created_at ? $ch->created_at->format('d M Y H:i') : '',
                'children'            => [],
            ])->values()->all(),
        ])->values()->all();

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
                'replies' => $replies,
            ],
        ]);
    }

    public function replyDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course) || (int) $discussion->course_id !== (int) $course->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        if ($discussion->is_locked) {
            return response()->json(['success' => false, 'message' => 'Diskusi sedang dikunci.'], 422);
        }

        $validated = $request->validate([
            'content'   => 'required|string',
            'parent_id' => 'nullable|integer|exists:lms_discussion_replies,id',
        ]);

        $discussion->replies()->create([
            'user_id'             => $request->user()->id,
            'parent_id'           => $validated['parent_id'] ?? null,
            'content'             => trim($validated['content']),
            'is_teacher_verified' => true,
        ]);
        $discussion->incrementRepliesCount();

        return response()->json(['success' => true, 'message' => 'Balasan guru berhasil dikirim.'], 201);
    }

    public function togglePinDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course) || (int) $discussion->course_id !== (int) $course->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        $discussion->update(['is_pinned' => !$discussion->is_pinned]);
        return response()->json([
            'success' => true,
            'message' => $discussion->is_pinned ? 'Topik disematkan.' : 'Semat topik dilepas.',
            'data'    => ['is_pinned' => (bool) $discussion->is_pinned],
        ]);
    }

    public function toggleLockDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course) || (int) $discussion->course_id !== (int) $course->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        $discussion->update(['is_locked' => !$discussion->is_locked]);
        return response()->json([
            'success' => true,
            'message' => $discussion->is_locked ? 'Diskusi dikunci.' : 'Diskusi dibuka kembali.',
            'data'    => ['is_locked' => (bool) $discussion->is_locked],
        ]);
    }

    public function markBestAnswer(Request $request, LmsCourse $course, LmsDiscussion $discussion, LmsDiscussionReply $reply): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course) || (int) $discussion->course_id !== (int) $course->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        $reply->markAsBestAnswer();
        return response()->json(['success' => true, 'message' => 'Ditandai sebagai Jawaban Terbaik.']);
    }

    public function destroyDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course) || (int) $discussion->course_id !== (int) $course->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        $discussion->delete();
        return response()->json(['success' => true, 'message' => 'Topik diskusi dihapus.']);
    }

    // ----------------------------------------------------------------
    // 2. EDIT COURSE, MATERI & TUGAS
    // ----------------------------------------------------------------

    public function updateCourse(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'course_name' => 'required|string|max:200',
            'description' => 'nullable|string',
        ]);

        $course->update([
            'course_name' => trim($validated['course_name']),
            'description' => $validated['description'] ?? $course->description,
        ]);

        return response()->json(['success' => true, 'message' => 'Course berhasil diperbarui.']);
    }

    public function updateMaterial(Request $request, LmsMaterial $material): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $course = $material->course;
        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'title'    => 'required|string|max:200',
            'content'  => 'nullable|string',
            'file_url' => 'nullable|string|max:500',
        ]);

        $material->update([
            'title'    => trim($validated['title']),
            'content'  => $validated['content'] ?? $material->content,
            'file_url' => $validated['file_url'] ?? $material->file_url,
        ]);

        return response()->json(['success' => true, 'message' => 'Materi berhasil diperbarui.']);
    }

    public function updateAssignment(Request $request, LmsAssignment $assignment): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $course = $assignment->course;
        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'title'       => 'required|string|max:200',
            'description' => 'required|string',
            'max_score'   => 'nullable|numeric|min:1|max:100',
        ]);

        $assignment->update([
            'title'       => trim($validated['title']),
            'description' => trim($validated['description']),
            'max_score'   => (float) ($validated['max_score'] ?? $assignment->max_score),
        ]);

        return response()->json(['success' => true, 'message' => 'Tugas berhasil diperbarui.']);
    }

    // ----------------------------------------------------------------
    // 3. MONITORING PROGRES SISWA PER COURSE
    // ----------------------------------------------------------------

    public function courseMonitoring(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        try {
            app(LmsEnrollmentService::class)->syncCourseEnrollments($course);
        } catch (\Throwable $e) {
            Log::warning('Monitoring syncCourseEnrollments warning: ' . $e->getMessage());
        }

        $materialIds = $course->materials()->where('is_published', true)->pluck('id')->all();
        $assignmentIds = $course->assignments()->where('is_published', true)->pluck('id')->all();
        $quizIds = $course->quizzes()->where('is_published', true)->pluck('id')->all();

        $totalMat = count($materialIds);
        $totalAss = count($assignmentIds);
        $totalQuiz = count($quizIds);

        $enrollments = LmsEnrollment::with(['student.classroom', 'lmsClass.classroom'])
            ->whereHas('lmsClass', fn ($q) => $q->where('course_id', $course->id))
            ->whereIn('status', ['enrolled', 'in_progress', 'completed'])
            ->get()
            ->unique('student_id');

        $studentIds = $enrollments->pluck('student_id')->filter()->all();

        $matProgress = !empty($studentIds) && $totalMat > 0
            ? LmsMaterialProgress::whereIn('student_id', $studentIds)
                ->whereIn('material_id', $materialIds)
                ->where('is_completed', true)
                ->selectRaw('student_id, count(distinct material_id) as cnt')
                ->groupBy('student_id')
                ->pluck('cnt', 'student_id')
            : collect();

        $subCounts = !empty($studentIds) && $totalAss > 0
            ? LmsSubmission::whereIn('student_id', $studentIds)
                ->whereIn('assignment_id', $assignmentIds)
                ->whereIn('status', ['submitted', 'late', 'graded'])
                ->selectRaw('student_id, count(distinct assignment_id) as cnt')
                ->groupBy('student_id')
                ->pluck('cnt', 'student_id')
            : collect();

        $quizCounts = !empty($studentIds) && $totalQuiz > 0
            ? LmsQuizAttempt::whereIn('student_id', $studentIds)
                ->whereIn('quiz_id', $quizIds)
                ->whereIn('status', ['submitted', 'graded'])
                ->selectRaw('student_id, count(distinct quiz_id) as cnt')
                ->groupBy('student_id')
                ->pluck('cnt', 'student_id')
            : collect();

        $studentsData = [];
        foreach ($enrollments as $en) {
            $st = $en->student;
            if (!$st) continue;
            $doneMat = (int) ($matProgress[$st->id] ?? 0);
            $doneAss = (int) ($subCounts[$st->id] ?? 0);
            $doneQuiz = (int) ($quizCounts[$st->id] ?? 0);

            $totalItems = $totalMat + $totalAss + $totalQuiz;
            $doneItems = $doneMat + $doneAss + $doneQuiz;
            $pct = $totalItems > 0 ? round(($doneItems / $totalItems) * 100, 1) : 100.0;

            $studentsData[] = [
                'student_id'          => (int) $st->id,
                'full_name'           => (string) $st->full_name,
                'nis'                 => (string) ($st->nis ?? ''),
                'classroom_name'      => (string) ($en->lmsClass?->classroom?->class_name ?? $st->classroom?->class_name ?? '-'),
                'materials_done'      => $doneMat,
                'materials_total'     => $totalMat,
                'assignments_done'    => $doneAss,
                'assignments_total'   => $totalAss,
                'quizzes_done'        => $doneQuiz,
                'quizzes_total'       => $totalQuiz,
                'progress_pct'        => $pct,
                'parent_phone'        => $st->parent_phone ?: $st->guardian_phone,
            ];
        }

        usort($studentsData, fn ($a, $b) => $a['progress_pct'] <=> $b['progress_pct']);

        return response()->json([
            'success' => true,
            'data'    => [
                'course_name' => (string) ($course->course_name ?: $course->name),
                'summary'     => [
                    'students_count'   => count($studentsData),
                    'total_materials'  => $totalMat,
                    'total_assignments'=> $totalAss,
                    'total_quizzes'    => $totalQuiz,
                    'avg_progress'     => count($studentsData) > 0
                        ? round(collect($studentsData)->avg('progress_pct'), 1)
                        : 0.0,
                ],
                'students'    => $studentsData,
            ],
        ]);
    }

    public function sendMonitoringAction(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'type'       => 'required|in:apresiasi,peringatan,tugas',
            'message'    => 'required|string|max:1000',
        ]);

        $student = Student::findOrFail((int) $validated['student_id']);
        $title = match ($validated['type']) {
            'apresiasi'  => 'Apresiasi Belajar dari Guru',
            'peringatan' => 'Pengingat Keaktifan Belajar LMS',
            default      => 'Pengingat Tugas LMS',
        };

        if ($student->user_id) {
            Notification::create([
                'user_id'       => $student->user_id,
                'title'         => $title,
                'message'       => trim($validated['message']),
                'type'          => $validated['type'] === 'apresiasi' ? 'info' : 'warning',
                'related_model' => 'LmsCourse',
                'related_id'    => $course->id,
                'is_read'       => false,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Pesan {$title} berhasil dikirim ke {$student->full_name}.",
        ]);
    }

    // ----------------------------------------------------------------
    // 4. SHARING COURSE ANTAR GURU
    // ----------------------------------------------------------------

    public function shareOptions(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $teachers = Teacher::where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'school_id'])
            ->map(fn ($t) => [
                'id'        => (int) $t->id,
                'name'      => (string) $t->full_name,
                'school_id' => $t->school_id ? (int) $t->school_id : null,
            ])
            ->values()
            ->all();

        $schoolIds = School::schoolsOnly()->where('is_active', true)->pluck('id')->all();
        $classrooms = Classroom::where('is_active', true)
            ->whereIn('school_id', $schoolIds)
            ->orderBy('class_name')
            ->get(['id', 'class_name', 'name', 'school_id'])
            ->map(fn ($c) => [
                'id'        => (int) $c->id,
                'name'      => (string) ($c->class_name ?: $c->name),
                'school_id' => (int) $c->school_id,
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'teachers'   => $teachers,
                'classrooms' => $classrooms,
            ],
        ]);
    }

    public function shareCourse(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($course->shared_from_course_id) {
            return response()->json([
                'success' => false,
                'message' => 'Course ini merupakan hasil sharing. Hanya course sumber/asli yang dapat dibagikan ulang.',
            ], 422);
        }

        $validated = $request->validate([
            'target_teacher_id' => 'required|integer|exists:teachers,id',
            'classroom_ids'     => 'required|array|min:1',
            'classroom_ids.*'   => 'integer|exists:classrooms,id',
            'course_name'       => 'nullable|string|max:200',
            'copy_materials'    => 'nullable|boolean',
            'copy_assignments'  => 'nullable|boolean',
            'copy_quizzes'      => 'nullable|boolean',
        ]);

        $targetTeacher = Teacher::findOrFail((int) $validated['target_teacher_id']);
        $firstTargetCls = Classroom::find((int) $validated['classroom_ids'][0]);
        $targetSchoolId = (int) ($firstTargetCls?->school_id ?? $targetTeacher->school_id ?? $course->school_id ?? 1);

        $copyMaterials = (bool) ($validated['copy_materials'] ?? true);
        $copyAssignments = (bool) ($validated['copy_assignments'] ?? true);
        $copyQuizzes = (bool) ($validated['copy_quizzes'] ?? true);

        $newCourse = DB::transaction(function () use ($course, $teacher, $targetTeacher, $targetSchoolId, $validated, $copyMaterials, $copyAssignments, $copyQuizzes) {
            $newCourse = LmsCourse::create([
                'school_id'             => $targetSchoolId,
                'teacher_id'            => $targetTeacher->id,
                'subject_id'            => $course->subject_id,
                'semester_id'           => $course->semester_id,
                'classroom_id'          => (int) $validated['classroom_ids'][0],
                'code'                  => 'LMS-' . strtoupper(Str::random(8)),
                'course_name'           => !empty($validated['course_name']) ? trim($validated['course_name']) : $course->course_name,
                'description'           => ($course->description ? $course->description . "\n\n" : '') . '(Dishare dari Guru: ' . ($teacher->full_name ?: 'Guru') . ')',
                'cover_image'           => $course->cover_image,
                'status'                => 'active',
                'is_published'          => true,
                'is_active'             => true,
                'is_sequential'         => (bool) $course->is_sequential,
                'review_status'         => 'approved',
                'shared_from_course_id' => $course->id,
            ]);

            foreach (array_unique(array_map('intval', $validated['classroom_ids'])) as $cid) {
                LmsClass::firstOrCreate(
                    ['course_id' => $newCourse->id, 'classroom_id' => $cid],
                    ['school_id' => $targetSchoolId, 'status' => 'active']
                );
            }

            $moduleMap = [];
            foreach ($course->modules()->orderBy('sequence')->get() as $oldMod) {
                $newMod = LmsModule::create([
                    'course_id'     => $newCourse->id,
                    'title'         => $oldMod->title,
                    'description'   => $oldMod->description,
                    'sequence'      => $oldMod->sequence,
                    'color'         => $oldMod->color,
                    'is_active'     => $oldMod->is_active ?? true,
                    'is_sequential' => (bool) ($oldMod->is_sequential ?? false),
                ]);
                $moduleMap[$oldMod->id] = $newMod->id;
            }

            if ($copyMaterials) {
                foreach ($course->materials()->orderBy('order_number')->get() as $oldMat) {
                    LmsMaterial::create([
                        'course_id'     => $newCourse->id,
                        'module_id'     => $oldMat->module_id ? ($moduleMap[$oldMat->module_id] ?? null) : null,
                        'title'         => $oldMat->title,
                        'content'       => $oldMat->content,
                        'material_type' => $oldMat->material_type,
                        'file_path'     => $oldMat->file_path,
                        'file_url'      => $oldMat->file_url,
                        'file_size'     => $oldMat->file_size,
                        'order_number'  => $oldMat->order_number,
                        'is_published'  => true,
                    ]);
                }
            }

            if ($copyAssignments) {
                foreach ($course->assignments()->get() as $oldAss) {
                    LmsAssignment::create([
                        'course_id'       => $newCourse->id,
                        'module_id'       => $oldAss->module_id ? ($moduleMap[$oldAss->module_id] ?? null) : null,
                        'title'           => $oldAss->title,
                        'description'     => $oldAss->description,
                        'assignment_type' => $oldAss->assignment_type,
                        'deadline'        => $oldAss->deadline,
                        'max_score'       => $oldAss->max_score,
                        'is_published'    => true,
                    ]);
                }
            }

            if ($copyQuizzes) {
                foreach ($course->quizzes()->with('questions')->get() as $oldQuiz) {
                    $newQuiz = LmsQuiz::create([
                        'course_id'         => $newCourse->id,
                        'module_id'         => $oldQuiz->module_id ? ($moduleMap[$oldQuiz->module_id] ?? null) : null,
                        'title'             => $oldQuiz->title,
                        'description'       => $oldQuiz->description,
                        'time_limit'        => $oldQuiz->time_limit,
                        'total_score'       => $oldQuiz->total_score,
                        'passing_score'     => $oldQuiz->passing_score,
                        'max_attempts'      => $oldQuiz->max_attempts,
                        'shuffle_questions' => $oldQuiz->shuffle_questions,
                        'show_result'       => $oldQuiz->show_result,
                        'is_published'      => $oldQuiz->is_published,
                    ]);
                    foreach ($oldQuiz->questions as $oq) {
                        LmsQuizQuestion::create([
                            'quiz_id'        => $newQuiz->id,
                            'question'       => $oq->question,
                            'question_type'  => $oq->question_type,
                            'options'        => $oq->options,
                            'correct_answer' => $oq->correct_answer,
                            'order_number'   => $oq->order_number,
                            'score'          => $oq->score,
                            'image_path'     => $oq->image_path,
                            'video_url'      => $oq->video_url,
                        ]);
                    }
                }
            }

            return $newCourse;
        });

        try {
            app(LmsEnrollmentService::class)->syncCourseEnrollments($newCourse);
        } catch (\Throwable $e) {
            Log::warning('Share course sync enrollments warning: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => "Course berhasil dibagikan kepada {$targetTeacher->full_name}.",
            'data'    => ['new_course_id' => (int) $newCourse->id],
        ], 201);
    }
}
