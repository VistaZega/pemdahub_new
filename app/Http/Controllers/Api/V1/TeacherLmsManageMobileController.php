<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\LmsAssignment;
use App\Models\LmsClass;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsMaterial;
use App\Models\LmsModule;
use App\Models\LmsQuiz;
use App\Models\LmsQuizQuestion;
use App\Models\ReputationLog;
use App\Models\Schedule;
use App\Models\School;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\LmsEnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TeacherLmsManageMobileController extends Controller
{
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

    /**
     * GET /api/v1/teacher/lms/form-options
     */
    public function formOptions(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $user = $request->user();
        $isExecutive = $user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan();

        $tIds = method_exists($user, 'teacherIds') ? $user->teacherIds() : [];
        if (empty($tIds) && method_exists($teacher, 'allTeacherIds')) {
            $tIds = $teacher->allTeacherIds();
        }
        if (empty($tIds) && $teacher->id) {
            $tIds = [(int) $teacher->id];
        }
        $tIds = array_values(array_unique(array_filter(array_map('intval', $tIds))));

        $activeYear = AcademicYear::where('is_active', true)->first();

        // Ambil penugasan mengajar aktif (TeachingAssignment + Schedule + Wali Kelas) seperti Web
        $teachingSubjectIds = !empty($tIds)
            ? TeachingAssignment::whereIn('teacher_id', $tIds)
                ->where('is_active', true)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->pluck('subject_id')
                ->unique()
                ->filter()
            : collect();

        if ($teachingSubjectIds->isEmpty() && !empty($tIds)) {
            $teachingSubjectIds = TeachingAssignment::whereIn('teacher_id', $tIds)
                ->where('is_active', true)
                ->pluck('subject_id')
                ->unique()
                ->filter();
        }

        $assignedClassroomIds = collect();
        if (!empty($tIds)) {
            $taClassIds = TeachingAssignment::whereIn('teacher_id', $tIds)
                ->where('is_active', true)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->pluck('classroom_id');
            $assignedClassroomIds = $assignedClassroomIds->merge($taClassIds);

            if ($assignedClassroomIds->isEmpty()) {
                $assignedClassroomIds = $assignedClassroomIds->merge(
                    TeachingAssignment::whereIn('teacher_id', $tIds)
                        ->where('is_active', true)
                        ->pluck('classroom_id')
                );
            }

            $schedClassIds = Schedule::whereIn('teacher_id', $tIds)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->pluck('classroom_id');
            $assignedClassroomIds = $assignedClassroomIds->merge($schedClassIds);

            $homeroomClassIds = Classroom::whereIn('homeroom_teacher_id', $tIds)
                ->where('is_active', true)
                ->pluck('id');
            $assignedClassroomIds = $assignedClassroomIds->merge($homeroomClassIds);
        }
        $assignedClassroomIds = $assignedClassroomIds->unique()->filter()->values();

        // Sesuai aturan AGENTS.md: selalu filter 3 unit sekolah aktif (tidak menyertakan Yayasan)
        $schoolsQuery = School::schoolsOnly()->where('is_active', true);
        if (!$isExecutive && $teacher->school_id) {
            $schoolsQuery->where('id', $teacher->school_id);
        } elseif ($assignedClassroomIds->isNotEmpty()) {
            $assignedSchoolIds = Classroom::whereIn('id', $assignedClassroomIds)->pluck('school_id')->unique()->filter();
            if ($assignedSchoolIds->isNotEmpty()) {
                $schoolsQuery->whereIn('id', $assignedSchoolIds);
            }
        }
        $schools = $schoolsQuery->orderBy('name')->get(['id', 'name', 'type']);
        $schoolIds = $schools->pluck('id')->all();

        $semesters = Semester::with('academicYear')
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        if ($teachingSubjectIds->isNotEmpty()) {
            $subjects = Subject::whereIn('id', $teachingSubjectIds)
                ->where('is_active', true)
                ->orderBy('subject_name')
                ->get()
                ->map(fn ($s) => [
                    'id'        => (int) $s->id,
                    'name'      => (string) ($s->subject_name ?: $s->name ?: 'Mata Pelajaran'),
                    'school_id' => $s->school_id ? (int) $s->school_id : null,
                ])
                ->values()
                ->all();
        } else {
            $subjects = Subject::query()
                ->where('is_active', true)
                ->when(!empty($schoolIds), fn ($q) => $q->whereIn('school_id', $schoolIds)->orWhereNull('school_id'))
                ->orderBy('subject_name')
                ->get()
                ->map(fn ($s) => [
                    'id'        => (int) $s->id,
                    'name'      => (string) ($s->subject_name ?: $s->name ?: 'Mata Pelajaran'),
                    'school_id' => $s->school_id ? (int) $s->school_id : null,
                ])
                ->values()
                ->all();
        }

        if ($assignedClassroomIds->isNotEmpty()) {
            $classrooms = Classroom::whereIn('id', $assignedClassroomIds)
                ->where('is_active', true)
                ->orderBy('class_name')
                ->get()
                ->map(fn ($c) => [
                    'id'        => (int) $c->id,
                    'name'      => (string) ($c->class_name ?: $c->name ?: 'Kelas'),
                    'school_id' => (int) $c->school_id,
                ])
                ->values()
                ->all();
        } else {
            $classrooms = Classroom::where('is_active', true)
                ->whereIn('school_id', $schoolIds)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->orderBy('class_name')
                ->get()
                ->map(fn ($c) => [
                    'id'        => (int) $c->id,
                    'name'      => (string) ($c->class_name ?: $c->name ?: 'Kelas'),
                    'school_id' => (int) $c->school_id,
                ])
                ->values()
                ->all();
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'schools'    => $schools->map(fn ($s) => [
                    'id'   => (int) $s->id,
                    'name' => (string) $s->name,
                    'type' => (string) $s->type,
                ])->values()->all(),
                'semesters'  => $semesters->map(fn ($s) => [
                    'id'        => (int) $s->id,
                    'name'      => (string) (($s->semester_name ?? 'Semester') . ($s->academicYear ? ' • ' . $s->academicYear->year_name : '')),
                    'is_active' => (bool) $s->is_active,
                ])->values()->all(),
                'subjects'   => $subjects,
                'classrooms' => $classrooms,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/lms/courses
     */
    public function storeCourse(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request, true);
        if (!$teacher || !$teacher->id) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $validated = $request->validate([
            'school_id'     => 'nullable|integer|exists:schools,id',
            'subject_id'    => 'required|integer|exists:subjects,id',
            'semester_id'   => 'nullable|integer|exists:semesters,id',
            'course_name'   => 'required|string|max:200',
            'description'   => 'nullable|string',
            'classroom_ids' => 'required|array|min:1',
            'classroom_ids.*' => 'integer|exists:classrooms,id',
        ]);

        $classroomIds = array_values(array_unique(array_map('intval', $validated['classroom_ids'])));
        $firstClassroom = Classroom::find($classroomIds[0]);
        $schoolId = (int) ($validated['school_id'] ?? $firstClassroom?->school_id ?? $teacher->school_id ?? 1);
        $semesterId = $validated['semester_id'] ?? Semester::where('is_active', true)->value('id');

        $course = LmsCourse::create([
            'school_id'     => $schoolId,
            'teacher_id'    => $teacher->id,
            'subject_id'    => (int) $validated['subject_id'],
            'semester_id'   => $semesterId,
            'classroom_id'  => $classroomIds[0] ?? null,
            'code'          => 'LMS-' . strtoupper(Str::random(8)),
            'course_name'   => trim($validated['course_name']),
            'description'   => $validated['description'] ?? null,
            'status'        => 'active',
            'is_published'  => true,
            'is_active'     => true,
            'is_sequential' => false,
        ]);

        $activeYear = AcademicYear::where('is_active', true)->first();
        foreach ($classroomIds as $cid) {
            $lmsClass = LmsClass::firstOrCreate(
                ['course_id' => $course->id, 'classroom_id' => $cid],
                ['school_id' => $schoolId, 'status' => 'active']
            );
            $classroom = Classroom::find($cid);
            if ($classroom) {
                $studentsQ = $classroom->students()->wherePivot('status', 'aktif');
                if ($activeYear) {
                    $studentsQ->wherePivot('academic_year_id', $activeYear->id);
                }
                foreach ($studentsQ->get() as $st) {
                    LmsEnrollment::firstOrCreate(
                        ['lms_class_id' => $lmsClass->id, 'student_id' => $st->id],
                        ['status' => 'enrolled', 'enrolled_at' => now()]
                    );
                }
            }
        }

        try {
            app(LmsEnrollmentService::class)->syncCourseEnrollments($course);
        } catch (\Throwable $e) {
            Log::warning('Mobile syncCourseEnrollments warning: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Course LMS berhasil dibuat.',
            'data'    => ['id' => (int) $course->id],
        ], 201);
    }

    /**
     * GET /api/v1/teacher/lms/courses/{course}/manage
     */
    public function showCourse(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Tidak memiliki akses ke kursus ini.'], 403);
        }

        $course->load(['subject', 'lmsClasses.classroom']);
        $classNames = $course->lmsClasses
            ->map(fn ($lc) => $lc->classroom?->class_name ?? $lc->classroom?->name)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $enrolledCount = LmsEnrollment::whereHas('lmsClass', fn ($q) => $q->where('course_id', $course->id))
            ->whereIn('status', ['enrolled', 'in_progress', 'completed'])
            ->count();

        $modules = $course->modules()->orderBy('sequence')->get()->map(fn (LmsModule $m) => [
            'id'          => (int) $m->id,
            'title'       => (string) $m->title,
            'description' => (string) ($m->description ?? ''),
            'sequence'    => (int) $m->sequence,
        ])->values()->all();

        $materials = $course->materials()->orderBy('order_number')->get()->map(fn (LmsMaterial $m) => [
            'id'            => (int) $m->id,
            'module_id'     => $m->module_id ? (int) $m->module_id : null,
            'title'         => (string) $m->title,
            'material_type' => (string) ($m->material_type ?? 'text'),
            'content'       => (string) ($m->content ?? ''),
            'file_url'      => $m->file_url ?: ($m->file_path ? asset('storage/' . $m->file_path) : null),
            'is_published'  => (bool) $m->is_published,
        ])->values()->all();

        $assignments = $course->assignments()
            ->withCount([
                'submissions as total_submissions',
                'submissions as ungraded_count' => fn ($q) => $q->whereIn('status', ['submitted', 'late']),
            ])
            ->latest()
            ->get()
            ->map(fn (LmsAssignment $a) => [
                'id'                => (int) $a->id,
                'module_id'         => $a->module_id ? (int) $a->module_id : null,
                'title'             => (string) $a->title,
                'description'       => (string) ($a->description ?? ''),
                'deadline'          => $a->deadline ? $a->deadline->format('d M Y H:i') : null,
                'max_score'         => (float) ($a->max_score ?? 100),
                'total_submissions' => (int) $a->total_submissions,
                'ungraded_count'    => (int) $a->ungraded_count,
            ])->values()->all();

        $quizzes = $course->quizzes()
            ->withCount('questions')
            ->latest()
            ->get()
            ->map(fn (LmsQuiz $q) => [
                'id'              => (int) $q->id,
                'module_id'       => $q->module_id ? (int) $q->module_id : null,
                'title'           => (string) $q->title,
                'description'     => (string) ($q->description ?? ''),
                'time_limit'      => (int) ($q->time_limit ?? 30),
                'max_attempts'    => (int) ($q->max_attempts ?? 1),
                'total_score'     => (float) ($q->total_score ?? 100),
                'is_published'    => (bool) $q->is_published,
                'questions_count' => (int) $q->questions_count,
            ])->values()->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'course' => [
                    'id'             => (int) $course->id,
                    'course_name'    => (string) ($course->course_name ?: $course->name ?: 'Course LMS'),
                    'subject_name'   => (string) ($course->subject?->subject_name ?? $course->subject?->name ?? ''),
                    'class_labels'   => implode(', ', $classNames),
                    'code'           => (string) ($course->code ?? ''),
                    'enrolled_count' => $enrolledCount,
                ],
                'modules'     => $modules,
                'materials'   => $materials,
                'assignments' => $assignments,
                'quizzes'     => $quizzes,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/lms/courses/{course}/modules
     */
    public function storeModule(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'title'       => 'required|string|max:200',
            'description' => 'nullable|string',
        ]);

        $seq = (int) ($course->modules()->max('sequence') ?? 0) + 1;
        $mod = $course->modules()->create([
            'title'         => trim($validated['title']),
            'description'   => $validated['description'] ?? null,
            'sequence'      => $seq,
            'is_active'     => true,
            'is_sequential' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Modul berhasil ditambahkan.',
            'data'    => ['id' => (int) $mod->id],
        ], 201);
    }

    /**
     * DELETE /api/v1/teacher/lms/modules/{module}
     */
    public function destroyModule(Request $request, LmsModule $module): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $course = $module->course;
        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        $module->delete();
        return response()->json(['success' => true, 'message' => 'Modul dihapus.']);
    }

    /**
     * POST /api/v1/teacher/lms/courses/{course}/materials
     */
    public function storeMaterial(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'module_id'     => 'nullable|integer|exists:lms_modules,id',
            'title'         => 'required|string|max:200',
            'material_type' => 'required|in:text,link,video,pdf,document,image',
            'content'       => 'nullable|string',
            'file_url'      => 'nullable|string|max:500',
            'file'          => 'nullable|file|max:20480',
        ]);

        $filePath = null;
        $fileSize = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('lms/materials', 'public');
            $fileSize = $request->file('file')->getSize();
        }

        $maxOrder = (int) ($course->materials()->max('order_number') ?? 0);
        $material = $course->materials()->create([
            'module_id'     => $validated['module_id'] ?? null,
            'title'         => trim($validated['title']),
            'material_type' => $validated['material_type'],
            'content'       => $validated['content'] ?? null,
            'file_url'      => $validated['file_url'] ?? null,
            'file_path'     => $filePath,
            'file_size'     => $fileSize,
            'order_number'  => $maxOrder + 1,
            'is_published'  => true,
        ]);

        try {
            ReputationLog::log($request->user()->id, 30, 'lms_content', 'Membuat materi LMS baru: ' . $material->title, $material);
        } catch (\Throwable $e) {
            // ignore
        }

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil ditambahkan.',
            'data'    => ['id' => (int) $material->id],
        ], 201);
    }

    /**
     * DELETE /api/v1/teacher/lms/materials/{material}
     */
    public function destroyMaterial(Request $request, LmsMaterial $material): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $course = $material->course;
        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        if ($material->file_path) {
            Storage::disk('public')->delete($material->file_path);
        }
        $material->delete();
        return response()->json(['success' => true, 'message' => 'Materi dihapus.']);
    }

    /**
     * POST /api/v1/teacher/lms/courses/{course}/assignments
     */
    public function storeAssignment(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'module_id'      => 'nullable|integer|exists:lms_modules,id',
            'title'          => 'required|string|max:200',
            'description'    => 'required|string',
            'deadline'       => 'nullable|date',
            'max_score'      => 'nullable|numeric|min:1|max:100',
            'allow_resubmit' => 'nullable|boolean',
        ]);

        $assignment = $course->assignments()->create([
            'module_id'       => $validated['module_id'] ?? null,
            'title'           => trim($validated['title']),
            'description'     => trim($validated['description']),
            'assignment_type' => 'file_text',
            'deadline'        => $validated['deadline'] ?? null,
            'max_score'       => (float) ($validated['max_score'] ?? 100),
            'is_published'    => true,
            'allow_resubmit'  => (bool) ($validated['allow_resubmit'] ?? false),
            'max_resubmissions' => 1,
        ]);

        try {
            ReputationLog::log($request->user()->id, 30, 'lms_content', 'Membuat tugas LMS baru: ' . $assignment->title, $assignment);
        } catch (\Throwable $e) {
            // ignore
        }

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil dibuat.',
            'data'    => ['id' => (int) $assignment->id],
        ], 201);
    }

    /**
     * DELETE /api/v1/teacher/lms/assignments/{assignment}
     */
    public function destroyAssignment(Request $request, LmsAssignment $assignment): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $course = $assignment->course;
        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        $assignment->delete();
        return response()->json(['success' => true, 'message' => 'Tugas dihapus.']);
    }

    /**
     * POST /api/v1/teacher/lms/courses/{course}/quizzes
     */
    public function storeQuiz(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'module_id'         => 'nullable|integer|exists:lms_modules,id',
            'title'             => 'required|string|max:200',
            'description'       => 'nullable|string',
            'time_limit'        => 'nullable|integer|min:1|max:300',
            'passing_score'     => 'nullable|integer|min:0|max:100',
            'max_attempts'      => 'nullable|integer|min:1|max:10',
            'shuffle_questions' => 'nullable|boolean',
            'is_published'      => 'nullable|boolean',
        ]);

        $quiz = $course->quizzes()->create([
            'module_id'         => $validated['module_id'] ?? null,
            'title'             => trim($validated['title']),
            'description'       => $validated['description'] ?? null,
            'time_limit'        => (int) ($validated['time_limit'] ?? 30),
            'total_score'       => 100,
            'passing_score'     => (int) ($validated['passing_score'] ?? 75),
            'max_attempts'      => (int) ($validated['max_attempts'] ?? 1),
            'shuffle_questions' => (bool) ($validated['shuffle_questions'] ?? true),
            'show_result'       => true,
            'is_published'      => (bool) ($validated['is_published'] ?? false),
        ]);

        try {
            ReputationLog::log($request->user()->id, 30, 'lms_content', 'Membuat quiz LMS baru: ' . $quiz->title, $quiz);
        } catch (\Throwable $e) {
            // ignore
        }

        return response()->json([
            'success' => true,
            'message' => 'Quiz berhasil dibuat. Tambahkan soal sekarang.',
            'data'    => ['id' => (int) $quiz->id],
        ], 201);
    }

    /**
     * POST /api/v1/teacher/lms/quizzes/{quiz}/toggle-publish
     */
    public function toggleQuizPublish(Request $request, LmsQuiz $quiz): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $course = $quiz->course;
        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $quiz->update(['is_published' => !$quiz->is_published]);
        return response()->json([
            'success' => true,
            'message' => $quiz->is_published ? 'Quiz dipublikasikan ke siswa.' : 'Quiz disimpan sebagai draft.',
            'data'    => ['is_published' => (bool) $quiz->is_published],
        ]);
    }

    /**
     * GET /api/v1/teacher/lms/quizzes/{quiz}
     */
    public function showQuiz(Request $request, LmsQuiz $quiz): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $course = $quiz->course;
        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $questions = $quiz->questions()->orderBy('order_number')->get()->map(fn (LmsQuizQuestion $q) => [
            'id'             => (int) $q->id,
            'question'       => (string) $q->question,
            'question_type'  => (string) $q->question_type,
            'options'        => $q->options ?? [],
            'correct_answer' => (string) ($q->correct_answer ?? ''),
            'score'          => (float) $q->score,
            'order_number'   => (int) $q->order_number,
        ])->values()->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'quiz' => [
                    'id'           => (int) $quiz->id,
                    'title'        => (string) $quiz->title,
                    'description'  => (string) ($quiz->description ?? ''),
                    'time_limit'   => (int) ($quiz->time_limit ?? 30),
                    'max_attempts' => (int) ($quiz->max_attempts ?? 1),
                    'total_score'  => (float) ($quiz->total_score ?? 0),
                    'is_published' => (bool) $quiz->is_published,
                ],
                'questions' => $questions,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/lms/quizzes/{quiz}/questions
     */
    public function storeQuizQuestion(Request $request, LmsQuiz $quiz): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $course = $quiz->course;
        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'question'       => 'required|string',
            'question_type'  => 'required|in:multiple_choice,true_false,short_answer,essay',
            'score'          => 'required|numeric|min:0.5',
            'correct_answer' => $request->question_type === 'essay' ? 'nullable|string' : 'required|string',
            'options'        => 'nullable|array',
            'options.*.key'  => 'required_with:options|string',
            'options.*.text' => 'required_with:options|string',
        ]);

        $maxOrder = (int) ($quiz->questions()->max('order_number') ?? 0);
        $correctAnswer = $validated['correct_answer'] ?? '';
        $options = $validated['options'] ?? null;

        if ($validated['question_type'] === 'true_false') {
            $val = strtolower(trim((string) $correctAnswer));
            $correctAnswer = in_array($val, ['true', '1', 't', 'benar', 'ya', 'yes', 'a'], true) ? 'true' : 'false';
            $options = null;
        }

        $q = $quiz->questions()->create([
            'question'       => trim($validated['question']),
            'question_type'  => $validated['question_type'],
            'options'        => $options,
            'correct_answer' => $correctAnswer,
            'order_number'   => $maxOrder + 1,
            'score'          => (float) $validated['score'],
        ]);

        $quiz->update(['total_score' => $quiz->questions()->sum('score')]);

        return response()->json([
            'success' => true,
            'message' => 'Soal quiz berhasil ditambahkan.',
            'data'    => ['id' => (int) $q->id],
        ], 201);
    }

    /**
     * DELETE /api/v1/teacher/lms/quiz-questions/{question}
     */
    public function destroyQuizQuestion(Request $request, LmsQuizQuestion $question): JsonResponse
    {
        $quiz = $question->quiz;
        $teacher = $this->resolveTeacher($request);
        $course = $quiz?->course;
        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $question->delete();
        $quiz->update(['total_score' => $quiz->questions()->sum('score')]);

        return response()->json(['success' => true, 'message' => 'Soal dihapus.']);
    }

    /**
     * POST /api/v1/teacher/lms/courses/{course}/meeting/schedule
     */
    public function scheduleMeeting(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'meeting_scheduled_at'  => 'nullable|date',
            'meeting_schedule_note' => 'nullable|string|max:255',
        ]);

        if (\Illuminate\Support\Facades\Schema::hasColumn('lms_courses', 'meeting_scheduled_at')) {
            $course->update([
                'meeting_scheduled_at'  => $validated['meeting_scheduled_at'] ?? null,
                'meeting_schedule_note' => $validated['meeting_schedule_note'] ?? null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => !empty($validated['meeting_scheduled_at'])
                ? 'Jadwal PembdaTEMU LIVE berhasil disimpan.'
                : 'Jadwal PembdaTEMU LIVE dibatalkan.',
        ]);
    }
}
