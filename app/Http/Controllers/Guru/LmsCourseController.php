<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lms\StoreLmsCourseRequest;
use App\Http\Requests\Lms\UpdateLmsCourseRequest;
use App\Http\Requests\Lms\StoreLmsModuleRequest;
use App\Http\Requests\Lms\StoreLmsMaterialRequest;
use App\Models\LmsCourse;
use App\Models\LmsModule;
use App\Models\LmsMaterial;
use App\Models\LmsClass;
use App\Models\LmsEnrollment;
use App\Models\LmsMeetingSession;
use App\Models\LmsMeetingAttendance;
use App\Models\LmsMaterialProgress;
use App\Models\LmsSubmission;
use App\Models\LmsQuizAttempt;
use App\Models\LmsDiscussionReply;
use App\Models\Notification;
use App\Models\Teacher;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\LmsAssignment;
use App\Models\LmsQuiz;
use App\Models\LmsQuizQuestion;
use App\Models\Classroom;
use App\Models\School;
use App\Models\TeachingAssignment;
use App\Models\ReputationLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LmsCourseController extends Controller
{
    use HasMultiSchool;
    private function getTeacher(): ?Teacher
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        // 1. Coba ambil teacher berdasarkan active_school_id sesi saat ini
        $sessionSchoolId = session('active_school_id');
        if ($sessionSchoolId) {
            $teacher = Teacher::where('user_id', $user->id)
                ->where('school_id', $sessionSchoolId)
                ->first();
            if ($teacher) {
                return $teacher;
            }
        }

        // 2. Coba ambil teacher berdasarkan user_id
        $teacher = Teacher::where('user_id', $user->id)->first();
        if ($teacher) {
            return $teacher;
        }

        // 3. Coba ambil via relasi employee
        $employee = $user->employee ?? \App\Models\Employee::where('user_id', $user->id)->first();
        if ($employee) {
            $teacher = Teacher::where('employee_id', $employee->id)->first();
            if ($teacher) {
                return $teacher;
            }
        }

        // 4. Fallback ke relasi $user->teacher
        return $user->teacher;
    }

    private function getActiveSemester(): ?Semester
    {
        return Semester::where('is_active', true)->first();
    }

    private function authorizeAccess(LmsCourse $course, Teacher $teacher): bool
    {
        $user = Auth::user();
        if ($user && ($user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan())) {
            return true;
        }

        $tIds = $user ? $user->teacherIds() : [];
        if (empty($tIds)) {
            $tIds = $teacher->allTeacherIds();
        }
        if (empty($tIds)) {
            $tIds = [$teacher->id];
        }

        if (in_array($course->teacher_id, $tIds)) {
            return true;
        }

        // Izinkan juga jika guru ini adalah Pembina Ekstrakurikuler dari course tersebut
        $ekskul = $course->extracurricular ?? \App\Models\Extracurricular::where('lms_course_id', $course->id)->first();
        if ($ekskul && in_array($ekskul->advisor_teacher_id, $tIds)) {
            return true;
        }

        return false;
    }

    /**
     * List all courses for this teacher
     */
    public function index(Request $request)
    {
        $teacher = $this->getTeacher();
        if (!$teacher) {
            return redirect()->route('guru.dashboard')->with('error', 'Data guru tidak ditemukan.');
        }

        $user = Auth::user();
        $tIds = $user ? $user->teacherIds() : [];
        if (empty($tIds)) {
            $tIds = $teacher->allTeacherIds();
        }
        if (empty($tIds)) {
            $tIds = [$teacher->id];
        }

        // Auto-sync: Pastikan setiap Ekstrakurikuler yang dibina oleh guru ini otomatis memiliki Course LMS & ter-assign ke guru ini
        $advisedEkskuls = \App\Models\Extracurricular::whereIn('advisor_teacher_id', $tIds)
            ->where('is_active', true)
            ->get();
        foreach ($advisedEkskuls as $advEkskul) {
            app(\App\Services\ExtracurricularService::class)->ensureLmsCourse($advEkskul, $user);
        }

        $effectiveSchoolId = $this->getEffectiveSchoolId($teacher);

        $activeSemester = $this->getActiveSemester();

        // Ambil rombel yang relevan untuk unit sekolah yang SEDANG AKTIF
        $classrooms = \App\Models\Classroom::where('school_id', $effectiveSchoolId)
            ->whereHas('lmsClasses.course', function($q) use ($tIds) {
                $q->whereIn('teacher_id', $tIds);
            })
            ->orderBy('class_name')
            ->get();

        $selectedClassroomId = $request->query('classroom_id');
        
        // Ambil course yang relevan untuk unit sekolah yang SEDANG AKTIF
        $courses = LmsCourse::whereIn('teacher_id', $tIds)
            ->where(function($q) use ($effectiveSchoolId) {
                // Course yang memiliki rombel HARUS rombelnya berada di unit sekolah yang sedang aktif
                $q->whereHas('lmsClasses.classroom', function($sq) use ($effectiveSchoolId) {
                    $sq->where('school_id', $effectiveSchoolId);
                })
                // Atau untuk course tanpa rombel / rombel lama / kelas LMS Ekstrakurikuler, dipadankan dengan school_id pada tabel lms_courses atau classroom lama
                ->orWhere(function($sq) use ($effectiveSchoolId) {
                    $sq->whereDoesntHave('lmsClasses.classroom')
                       ->where(function($nsq) use ($effectiveSchoolId) {
                           $nsq->where('school_id', $effectiveSchoolId)
                               ->orWhereNull('school_id')
                               ->orWhere('school_id', 4)
                               ->orWhereHas('classroom', fn($csq) => $csq->where('school_id', $effectiveSchoolId));
                       });
                });
            })
            ->when($selectedClassroomId, function($q) use ($selectedClassroomId) {
                $q->whereHas('lmsClasses', fn($sq) => $sq->where('classroom_id', $selectedClassroomId));
            })
            ->with(['subject', 'semester', 'classroom', 'lmsClasses.classroom', 'extracurricular'])
            ->withCount(['materials', 'assignments', 'quizzes'])
            ->orderByDesc('created_at')
            ->paginate(12)->withQueryString();

        // Hitung total seluruh course milik guru lintas semua unit sekolah
        $totalAllUnitsCourses = LmsCourse::whereIn('teacher_id', $tIds)->count();

        // Orphan courses: milik guru, tidak punya rombel pada unit sekolah aktif (kecuali Kelas LMS Ekstrakurikuler)
        $orphanCourses = LmsCourse::whereIn('teacher_id', $tIds)
            ->where(function($q) use ($effectiveSchoolId) {
                $q->where('school_id', $effectiveSchoolId)
                  ->orWhereNull('school_id');
            })
            ->whereNull('extracurricular_id')
            ->whereNotNull('subject_id')
            ->whereDoesntHave('lmsClasses')
            ->with(['subject', 'semester'])
            ->withCount(['materials', 'assignments', 'quizzes'])
            ->get();

        // Rombel yang dipilih untuk context banner
        $selectedClassroom = $selectedClassroomId
            ? $classrooms->firstWhere('id', $selectedClassroomId)
            : null;

        return view('guru.lms.index', compact(
            'teacher', 'courses', 'activeSemester',
            'classrooms', 'selectedClassroomId', 'selectedClassroom',
            'orphanCourses', 'totalAllUnitsCourses'
        ));
    }

    public function indexByClassroom($classroomId)
    {
        return redirect()->route('guru.lms.index', ['classroom_id' => $classroomId]);
    }

    /**
     * Show create course form
     */
    public function create()
    {
        $teacher = $this->getTeacher();
        if (!$teacher) {
            return redirect()->route('guru.dashboard')->with('error', 'Data guru tidak ditemukan.');
        }
        $teacher->load('school');

        $user = Auth::user();
        $tIds = $user ? $user->teacherIds() : [];
        if (empty($tIds)) {
            $tIds = $teacher->allTeacherIds();
        }
        if (empty($tIds)) {
            $tIds = [$teacher->id];
        }

        $activeSemester = $this->getActiveSemester();
        $activeYear = AcademicYear::where('is_active', true)->first();

        // Ambil mata pelajaran dari Teaching Assignment aktif
        $teachingSubjectIds = \App\Models\TeachingAssignment::whereIn('teacher_id', $tIds)
            ->where('is_active', true)
            ->pluck('subject_id')
            ->unique();

        // Fallback jika penugasan belum diisi: ambil mapel aktif di sekolah guru
        if ($teachingSubjectIds->isEmpty()) {
            $subjects = \App\Models\Subject::where('school_id', $teacher->school_id)
                ->where('is_active', true)
                ->orderBy('subject_name')
                ->get();
        } else {
            $subjects = \App\Models\Subject::whereIn('id', $teachingSubjectIds)
                ->where('is_active', true)
                ->orderBy('subject_name')
                ->get();
        }

        // Get classrooms from teacher's school for active academic year
        $classroomIds = collect();

        // From schedules
        if (method_exists($teacher, 'schedules')) {
            $scheduleClassrooms = $teacher->schedules()
                ->with('classroom')
                ->get()
                ->pluck('classroom')
                ->filter()
                ->pluck('id');
            $classroomIds = $classroomIds->merge($scheduleClassrooms);
        }

        // From teaching assignments
        $teachingClassrooms = \App\Models\TeachingAssignment::whereIn('teacher_id', $tIds)
            ->where('is_active', true)
            ->pluck('classroom_id');
        $classroomIds = $classroomIds->merge($teachingClassrooms);

        // From homeroom
        $homeroomClassrooms = \App\Models\Classroom::whereIn('homeroom_teacher_id', $tIds)
            ->where('is_active', true)
            ->pluck('id');
        $classroomIds = $classroomIds->merge($homeroomClassrooms);

        $effectiveSchoolId = $this->getEffectiveSchoolId($teacher);
        $canAccessAll = $user && $user->canAccessAllSchools();

        // Fallback: Jika tidak ditemukan kelas penugasan eksplisit, tampilkan seluruh kelas aktif di sekolah tersebut
        if ($classroomIds->unique()->filter()->isEmpty()) {
            $classrooms = \App\Models\Classroom::when(!$canAccessAll, fn($q) => $q->where('school_id', $effectiveSchoolId))
                ->when($canAccessAll, fn($q) => $q->whereIn('school_id', \App\Models\School::schoolsOnly()->pluck('id')))
                ->where('is_active', true)
                ->when($activeYear, fn($q) => $q->where('academic_year_id', $activeYear->id))
                ->orderBy('class_name')
                ->get();
        } else {
            $classrooms = \App\Models\Classroom::whereIn('id', $classroomIds->unique())
                ->where('is_active', true)
                ->orderBy('class_name')
                ->get();
        }

        $semesters = Semester::with('academicYear')
            ->when($activeYear, fn($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('semester_number')
            ->get();

        return view('guru.lms.create', compact('teacher', 'subjects', 'classrooms', 'semesters', 'activeSemester'));
    }

    /**
     * Store new course
     */
    public function store(StoreLmsCourseRequest $request)
    {
        $teacher = $this->getTeacher();
        if (!$teacher) {
            return redirect()->route('guru.dashboard')->with('error', 'Data guru tidak ditemukan.');
        }

        $validated = $request->validated();

        // 🛡️ Anti-Duplicate / Anti-Double Submit Check (within last 15 seconds)
        $recentDuplicate = LmsCourse::where('teacher_id', $teacher->id)
            ->where('subject_id', $request->subject_id)
            ->where('semester_id', $request->semester_id)
            ->where('course_name', $request->name)
            ->where('created_at', '>=', now()->subSeconds(15))
            ->first();

        if ($recentDuplicate) {
            return redirect()->route('guru.lms.show', $recentDuplicate->id)
                ->with('success', 'Course berhasil dibuat.');
        }

        $code = 'LMS-' . strtoupper(Str::random(8));

        // Use first classroom_id for the direct classroom_id column
        $firstClassroomId = $request->classroom_ids[0] ?? null;

        $course = LmsCourse::create([
            'school_id' => $this->getEffectiveSchoolId($teacher),
            'teacher_id' => $teacher->id,
            'subject_id' => $request->subject_id,
            'semester_id' => $request->semester_id,
            'classroom_id' => $firstClassroomId,
            'code' => $code,
            'course_name' => $request->name,
            'description' => $request->description,
            'status' => 'active',
            'is_published' => true,
            'is_active' => true,
            'is_sequential' => $request->has('is_sequential'),
        ]);

        // Assign classrooms via lms_classes and auto-enroll students
        $rawClassroomIds = array_values(array_unique(array_filter((array)$request->classroom_ids)));
        if (!empty($rawClassroomIds)) {
            foreach ($rawClassroomIds as $classroomId) {
                $lmsClass = LmsClass::firstOrCreate([
                    'course_id' => $course->id,
                    'classroom_id' => $classroomId,
                ], [
                    'school_id' => $this->getEffectiveSchoolId($teacher),
                    'status' => 'active',
                ]);

                // Auto-enroll active students
                $classroom = \App\Models\Classroom::find($classroomId);
                if ($classroom) {
                    $activeYear = AcademicYear::where('is_active', true)->first();
                    $students = $classroom->students();
                    if ($activeYear) {
                        $students = $students->wherePivot('academic_year_id', $activeYear->id);
                    }
                    $students = $students->wherePivot('status', 'aktif')->get();

                    foreach ($students as $student) {
                        LmsEnrollment::firstOrCreate([
                            'lms_class_id' => $lmsClass->id,
                            'student_id' => $student->id,
                        ], [
                            'status' => 'enrolled',
                            'enrolled_at' => now(),
                        ]);
                    }
                }
            }
        }

        app(\App\Services\LmsEnrollmentService::class)->syncCourseEnrollments($course);

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', 'Course berhasil dibuat.');
    }

    /**
     * Show course detail with materials, assignments, quizzes
     */
    public function show(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403, 'Anda tidak memiliki akses ke course ini.');
        }
        $teacher->load('school');

        $course->load([
            'subject',
            'semester',
            'materials' => fn($q) => $q->orderBy('order_number'),
            'modules' => fn($q) => $q->orderBy('sequence')->with(['materials' => fn($mq) => $mq->orderBy('order_number')]),
            'assignments' => fn($q) => $q->orderByDesc('created_at')->withCount('submissions'),
            'quizzes' => fn($q) => $q->orderByDesc('created_at')->withCount('attempts'),
            'lmsClasses.classroom',
            'announcements' => fn($q) => $q->with('author')->orderByDesc('is_pinned')->orderByDesc('created_at'),
            'courseGroups' => fn($q) => $q->with(['leader.user', 'leader.studentClasses.classroom', 'members.user', 'members.studentClasses.classroom']),
        ]);

        $course->loadCount(['materials', 'assignments', 'quizzes', 'discussions', 'announcements', 'courseGroups']);

        // Ambil daftar rombel/kelas yang terhubung ke course ini
        $classrooms = $course->lmsClasses->pluck('classroom')->filter()->values();
        if ($classrooms->isEmpty() && $course->classroom_id) {
            $c = \App\Models\Classroom::find($course->classroom_id);
            if ($c) {
                $classrooms = collect([$c]);
            }
        }

        // Ambil data siswa untuk tab manajemen kelompok kursus
        $assignmentCtrl = app(LmsAssignmentController::class);
        $refMethod = new \ReflectionMethod($assignmentCtrl, 'getEnrolledStudentsForCourse');
        $refMethod->setAccessible(true);
        $allEnrolledStudents = $refMethod->invoke($assignmentCtrl, $course);
        $totalStudents = $allEnrolledStudents->count();

        // Ambil daftar modul yang terhapus (soft-deleted) untuk fitur restore
        $trashedModules = $course->modules()->onlyTrashed()->withCount('materials')->orderByDesc('deleted_at')->get();

        // Ambil materi tanpa modul (unassigned materials / module_id = null)
        $unassignedMaterials = $course->materials()
            ->where(function($q) {
                $q->whereNull('module_id')
                  ->orWhereDoesntHave('module');
            })
            ->orderBy('order_number')
            ->get();

        // IoT Classroom Telemetry & Smart Attendance Sync (RFID + Noise Sensor ESP32)
        $iotTelemetry = [
            'rfid_present_today' => 0,
            'total_students'     => $totalStudents,
            'noise_db'           => null,
            'noise_status'       => 'Belum Terpasang',
            'noise_alert'        => false,
            'noise_updated_at'   => null,
        ];
        try {
            $enrolledIds = $allEnrolledStudents->pluck('id')->filter()->values()->all();
            if (!empty($enrolledIds)) {
                $iotTelemetry['rfid_present_today'] = \App\Models\StudentAttendance::whereIn('student_id', $enrolledIds)
                    ->whereDate('date', today())
                    ->whereNotNull('time_in')
                    ->distinct('student_id')
                    ->count('student_id');
            }
            $classroomIds = $classrooms->pluck('id')->filter()->values()->all();
            if (!empty($classroomIds)) {
                $latestNoise = \App\Models\NoiseLog::whereIn('classroom_id', $classroomIds)
                    ->whereDate('created_at', today())
                    ->latest('id')
                    ->first();
                if ($latestNoise) {
                    $iotTelemetry['noise_db'] = round((float) $latestNoise->db_level, 1);
                    $iotTelemetry['noise_alert'] = (bool) $latestNoise->is_alert_triggered;
                    $iotTelemetry['noise_status'] = $latestNoise->is_alert_triggered ? 'Bising / Perlu Perhatian' : 'Kondusif';
                    $iotTelemetry['noise_updated_at'] = $latestNoise->created_at?->diffForHumans();
                } elseif (\App\Models\NoiseDevice::whereIn('classroom_id', $classroomIds)->exists()) {
                    $iotTelemetry['noise_status'] = 'Sensor Siaga';
                }
            }
        } catch (\Throwable $e) {
            // abaikan jika tabel IoT belum tersedia
        }

        return view('guru.lms.show', compact('teacher', 'course', 'totalStudents', 'allEnrolledStudents', 'classrooms', 'trashedModules', 'unassignedMaterials', 'iotTelemetry'));
    }

    /**
     * Show edit form
     */
    public function edit(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }
        $teacher->load('school');
        $user = Auth::user();
        $tIds = $user ? $user->teacherIds() : [];
        if (empty($tIds)) {
            $tIds = $teacher->allTeacherIds();
        }
        if (empty($tIds)) {
            $tIds = [$teacher->id];
        }

        $activeYear = AcademicYear::where('is_active', true)->first();

        // Ambil mata pelajaran dari Teaching Assignment + kompetensi guru
        $subjectIds = collect();

        $teachingSubjectIds = \App\Models\TeachingAssignment::whereIn('teacher_id', $tIds)
            ->where('is_active', true)
            ->pluck('subject_id');
        $subjectIds = $subjectIds->merge($teachingSubjectIds);

        $competentSubjectIds = $teacher->competentSubjects()->pluck('subjects.id');
        $subjectIds = $subjectIds->merge($competentSubjectIds);

        if ($subjectIds->isEmpty()) {
            $subjects = \App\Models\Subject::where('school_id', $teacher->school_id)
                ->where('is_active', true)
                ->orderBy('subject_name')
                ->get();
        } else {
            $subjects = \App\Models\Subject::whereIn('id', $subjectIds->unique())
                ->where('is_active', true)
                ->orderBy('subject_name')
                ->get();
        }

        $semesters = Semester::orderByDesc('start_date')->limit(4)->get();

        // Get classrooms from teacher's school
        $classroomIds = collect();

        if (method_exists($teacher, 'schedules')) {
            $scheduleClassrooms = $teacher->schedules()->with('classroom')->get()->pluck('classroom')->filter()->pluck('id');
            $classroomIds = $classroomIds->merge($scheduleClassrooms);
        }

        $teachingClassrooms = \App\Models\TeachingAssignment::whereIn('teacher_id', $tIds)
            ->where('is_active', true)
            ->pluck('classroom_id');
        $classroomIds = $classroomIds->merge($teachingClassrooms);

        $homeroomClassrooms = \App\Models\Classroom::whereIn('homeroom_teacher_id', $tIds)->where('is_active', true)->pluck('id');
        $classroomIds = $classroomIds->merge($homeroomClassrooms);

        // Selalu sertakan kelas yang sudah pernah di-assign di course ini
        $assignedClassroomIds = $course->lmsClasses->pluck('classroom_id')->toArray();
        $classroomIds = $classroomIds->merge($assignedClassroomIds);

        $effectiveSchoolId = $this->getEffectiveSchoolId($teacher);
        $canAccessAll = $user && $user->canAccessAllSchools();

        if ($classroomIds->unique()->filter()->isEmpty()) {
            $classrooms = \App\Models\Classroom::when(!$canAccessAll, fn($q) => $q->where('school_id', $effectiveSchoolId))
                ->when($canAccessAll, fn($q) => $q->whereIn('school_id', \App\Models\School::schoolsOnly()->pluck('id')))
                ->where('is_active', true)
                ->orderBy('class_name')
                ->get();
        } else {
            $classrooms = \App\Models\Classroom::whereIn('id', $classroomIds->unique())
                ->where('is_active', true)
                ->orderBy('class_name')
                ->get();
        }

        return view('guru.lms.edit', compact('teacher', 'course', 'subjects', 'classrooms', 'semesters', 'assignedClassroomIds'));
    }

    /**
     * Update course
     */
    public function update(UpdateLmsCourseRequest $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $validated = $request->validated();

        $course->update([
            'course_name' => $request->name,
            'description' => $request->description,
            'status' => $request->status,
            'is_published' => $request->status === 'active',
            'is_sequential' => $request->has('is_sequential'),
            'code' => $request->code,
        ]);

        // Sync classrooms assignment
        $classroomIds = array_values(array_unique(array_filter((array)$request->input('classroom_ids', []))));
        $currentClasses = $course->lmsClasses;
        $currentClassroomIds = $currentClasses->pluck('classroom_id')->toArray();

        $toAdd = array_values(array_diff($classroomIds, $currentClassroomIds));
        $toRemove = array_values(array_diff($currentClassroomIds, $classroomIds));

        // Add new classrooms
        foreach ($toAdd as $classroomId) {
            $lmsClass = LmsClass::firstOrCreate([
                'course_id' => $course->id,
                'classroom_id' => $classroomId,
            ], [
                'school_id' => $this->getEffectiveSchoolId($teacher),
                'status' => 'active',
            ]);

            // Auto-enroll active students
            $classroom = \App\Models\Classroom::find($classroomId);
            if ($classroom) {
                $activeYear = AcademicYear::where('is_active', true)->first();
                $students = $classroom->students();
                if ($activeYear) {
                    $students = $students->wherePivot('academic_year_id', $activeYear->id);
                }
                $students = $students->wherePivot('status', 'aktif')->get();

                foreach ($students as $student) {
                    LmsEnrollment::firstOrCreate([
                        'lms_class_id' => $lmsClass->id,
                        'student_id' => $student->id,
                    ], [
                        'status' => 'enrolled',
                        'enrolled_at' => now(),
                    ]);
                }
            }
        }

        // Remove unselected classrooms (preserve null classroom_id for Extracurricular cohort)
        if (!empty($toRemove)) {
            $classesToRemove = $currentClasses->whereNotNull('classroom_id')->whereIn('classroom_id', $toRemove);
            foreach ($classesToRemove as $classToRemove) {
                LmsEnrollment::where('lms_class_id', $classToRemove->id)->delete();
                $classToRemove->delete();
            }
        }

        app(\App\Services\LmsEnrollmentService::class)->syncCourseEnrollments($course);

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', 'Course berhasil diperbarui.');
    }

    /**
     * Delete course
     */
    public function destroy(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus course ini.');
        }

        // Clean up linked LMS classes & enrollments safely
        $lmsClassIds = $course->lmsClasses()->pluck('id');
        if ($lmsClassIds->isNotEmpty()) {
            LmsEnrollment::whereIn('lms_class_id', $lmsClassIds)->delete();
            $course->lmsClasses()->delete();
        }

        $course->delete();

        return redirect()->route('guru.lms.index')
            ->with('success', 'Course berhasil dihapus.');
    }

    /**
     * Resolve academic unit school ID for a course (Strictly excludes Yayasan)
     */
    protected function resolveCourseAcademicSchoolId(LmsCourse $course, Teacher $teacher): int
    {
        // 1. Cek dari rombel yang terhubung (lmsClasses)
        $firstLmsClass = $course->lmsClasses()->with('classroom.school')->first();
        if ($firstLmsClass?->classroom?->school && !$firstLmsClass->classroom->school->isYayasan()) {
            return (int) $firstLmsClass->classroom->school_id;
        }

        // 2. Cek dari classroom langsung di course
        if ($course->classroom && $course->classroom->school && !$course->classroom->school->isYayasan()) {
            return (int) $course->classroom->school_id;
        }

        // 3. Cek dari subject (mata pelajaran)
        if ($course->subject && $course->subject->school && !$course->subject->school->isYayasan()) {
            return (int) $course->subject->school_id;
        }

        // 4. Cek dari course->school_id jika bukan yayasan
        if ($course->school_id) {
            $s = School::find($course->school_id);
            if ($s && !$s->isYayasan()) {
                return (int) $s->id;
            }
        }

        // 5. Cek dari teaching assignments guru untuk mapel ini
        $ta = TeachingAssignment::with('classroom.school')
            ->where('teacher_id', $teacher->id)
            ->where('subject_id', $course->subject_id)
            ->where('is_active', true)
            ->first();
        if ($ta?->classroom?->school && !$ta->classroom->school->isYayasan()) {
            return (int) $ta->classroom->school_id;
        }

        // 6. Cek dari session active_school_id jika bukan yayasan
        $sessionSchoolId = session('active_school_id');
        if ($sessionSchoolId) {
            $s = School::find($sessionSchoolId);
            if ($s && !$s->isYayasan()) {
                return (int) $s->id;
            }
        }

        // 7. Fallback ke unit sekolah aktif pertama (SMK/SMA/SMP)
        $fallback = School::schoolsOnly()->first();
        return $fallback ? (int) $fallback->id : 1;
    }

    /**
     * Get candidate teachers & classrooms for Sharing Course
     */
    public function getShareCandidates(LmsCourse $course, Request $request)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            return response()->json(['error' => 'Akses tidak diizinkan.'], 403);
        }

        try {
            $user = Auth::user();
            $activeYear = AcademicYear::where('is_active', true)->first();

            // Tentukan Unit Sekolah Akademik yang sebenarnya (BUKAN Yayasan)
            $defaultSchoolId = $this->resolveCourseAcademicSchoolId($course, $teacher);
            $requestedSchoolId = $request->input('school_id');

            if ($requestedSchoolId && School::where('id', $requestedSchoolId)->where('type', '!=', 'yayasan')->exists()) {
                $schoolId = (int) $requestedSchoolId;
            } else {
                $schoolId = $defaultSchoolId;
            }

            // Jika course asli tersimpan dengan school_id yayasan, sinkronkan ke unit akademik riil
            if ($course->school_id && School::find($course->school_id)?->isYayasan()) {
                $course->update(['school_id' => $schoolId]);
            }

            // Ambil semua guru aktif di unit sekolah tersebut (EXCLUDE yayasan)
            $teachers = Teacher::with('user')
                ->where('school_id', $schoolId)
                ->where('is_active', true)
                ->orderBy('full_name')
                ->get();

            // Cari guru yang mengampu mapel yang sama pada unit sekolah ini
            $sameSubjectTeacherIds = TeachingAssignment::where('subject_id', $course->subject_id)
                ->where('is_active', true)
                ->when($activeYear, fn($q) => $q->where('academic_year_id', $activeYear->id))
                ->pluck('teacher_id')
                ->unique()
                ->toArray();

            // Cari penugasan kelas per guru di unit sekolah ini
            $assignments = TeachingAssignment::with('classroom')
                ->where('is_active', true)
                ->whereHas('classroom', fn($q) => $q->where('school_id', $schoolId))
                ->when($activeYear, fn($q) => $q->where('academic_year_id', $activeYear->id))
                ->whereNotNull('classroom_id')
                ->get();

            $teacherClassrooms = [];
            foreach ($assignments as $ta) {
                if ($ta->classroom) {
                    $isMapelMatch = ($ta->subject_id == $course->subject_id);
                    $teacherClassrooms[$ta->teacher_id][] = [
                        'id' => $ta->classroom->id,
                        'class_name' => $ta->classroom->class_name,
                        'is_subject_class' => $isMapelMatch,
                    ];
                }
            }

            // Semua rombel aktif di unit sekolah ini
            $allSchoolClassrooms = Classroom::where('school_id', $schoolId)
                ->where('is_active', true)
                ->when($activeYear, fn($q) => $q->where('academic_year_id', $activeYear->id))
                ->orderBy('class_name')
                ->get(['id', 'class_name']);

            $teacherList = $teachers->map(function ($t) use ($sameSubjectTeacherIds, $teacher, $teacherClassrooms) {
                $isSelf = ($t->id === $teacher->id);
                $classes = collect($teacherClassrooms[$t->id] ?? [])->unique('id')->values();
                $name = $t->full_name ?: ($t->name ?? 'Guru');
                return [
                    'id' => $t->id,
                    'name' => $name . ($isSelf ? ' (Saya Sendiri - Kelas Lain)' : ''),
                    'nip' => $t->teacher_code ?: ($t->nip ?? '-'),
                    'is_same_subject' => in_array($t->id, $sameSubjectTeacherIds),
                    'is_self' => $isSelf,
                    'assigned_classes' => $classes,
                ];
            })->sortByDesc('is_same_subject')->values();

            $hasMultiSchool = $user->hasMultiSchoolAccess() || $user->isKetuaYayasan() || $user->isSuperAdmin() || ($teacher->allSchools()->count() > 1);
            $availableSchools = $hasMultiSchool
                ? School::schoolsOnly()->orderBy('name')->get(['id', 'name'])
                : [];

            $currentSchool = School::find($schoolId);

            return response()->json([
                'course' => [
                    'id' => $course->id,
                    'name' => $course->course_name,
                    'subject_name' => $course->subject->subject_name ?? '-',
                    'materials_count' => $course->materials()->count(),
                    'assignments_count' => $course->assignments()->count(),
                    'quizzes_count' => $course->quizzes()->count(),
                    'modules_count' => $course->modules()->count(),
                    'is_shared_copy' => !is_null($course->shared_from_course_id),
                ],
                'current_school_id' => $schoolId,
                'current_school_name' => $currentSchool?->name ?? 'Unit Sekolah',
                'available_schools' => $availableSchools,
                'teachers' => $teacherList,
                'all_classrooms' => $allSchoolClassrooms,
            ]);
        } catch (\Throwable $e) {
            \Log::error('getShareCandidates error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['error' => 'Gagal memuat daftar guru: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Process Sharing Course to another teacher / classroom
     */
    public function shareCourse(Request $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            return response()->json(['error' => 'Akses tidak diizinkan.'], 403);
        }

        if ($course->shared_from_course_id) {
            return response()->json([
                'error' => 'Course ini merupakan hasil sharing. Hanya course sumber/asli yang dapat dibagikan ulang.'
            ], 422);
        }

        $request->validate([
            'target_teacher_id' => 'required|exists:teachers,id',
            'classroom_ids' => 'required|array|min:1',
            'classroom_ids.*' => 'exists:classrooms,id',
            'course_name' => 'nullable|string|max:200',
            'copy_materials' => 'nullable|boolean',
            'copy_assignments' => 'nullable|boolean',
            'copy_quizzes' => 'nullable|boolean',
            'status' => 'nullable|in:draft,active',
        ]);

        $targetTeacher = Teacher::findOrFail($request->target_teacher_id);
        $newCourseName = $request->filled('course_name') ? trim($request->course_name) : $course->course_name;
        $status = $request->input('status', 'active');
        $copyMaterials = $request->boolean('copy_materials', true);
        $copyAssignments = $request->boolean('copy_assignments', true);
        $copyQuizzes = $request->boolean('copy_quizzes', true);

        // Pastikan targetSchoolId adalah unit sekolah akademik (bukan yayasan)
        $firstTargetClassroom = Classroom::find($request->classroom_ids[0]);
        $targetSchoolId = $firstTargetClassroom?->school_id
            ?: ($targetTeacher->school_id && !School::find($targetTeacher->school_id)?->isYayasan() 
                ? $targetTeacher->school_id 
                : $this->resolveCourseAcademicSchoolId($course, $teacher));

        DB::beginTransaction();
        try {
            $newCode = 'LMS-' . strtoupper(Str::random(8));

            $newCourse = LmsCourse::create([
                'school_id' => $targetSchoolId,
                'teacher_id' => $targetTeacher->id,
                'subject_id' => $course->subject_id,
                'semester_id' => $course->semester_id,
                'classroom_id' => $request->classroom_ids[0] ?? null,
                'code' => $newCode,
                'course_name' => $newCourseName,
                'description' => ($course->description ? $course->description . "\n\n" : '') . "(Course ini dishare dari Guru: " . ($teacher->full_name ?: ($teacher->name ?? 'Guru')) . ")",
                'cover_image' => $course->cover_image,
                'status' => $status,
                'is_published' => ($status === 'active'),
                'is_active' => true,
                'is_sequential' => (bool)$course->is_sequential,
                'review_status' => 'approved',
                'shared_from_course_id' => $course->id,
            ]);

            // Assign classrooms
            $adoptClassroomIds = array_values(array_unique(array_filter((array)$request->classroom_ids)));
            foreach ($adoptClassroomIds as $classroomId) {
                LmsClass::firstOrCreate([
                    'course_id' => $newCourse->id,
                    'classroom_id' => $classroomId,
                ], [
                    'school_id' => $targetSchoolId,
                    'status' => 'active',
                ]);
            }

            // Copy modules
            $moduleMap = [];
            $sourceModules = $course->modules()->orderBy('sequence')->get();
            foreach ($sourceModules as $oldMod) {
                $newMod = LmsModule::create([
                    'course_id' => $newCourse->id,
                    'title' => $oldMod->title,
                    'description' => $oldMod->description,
                    'sequence' => $oldMod->sequence,
                    'color' => $oldMod->color,
                    'is_active' => $oldMod->is_active ?? true,
                    'is_sequential' => (bool)($oldMod->is_sequential ?? false),
                ]);
                $moduleMap[$oldMod->id] = $newMod->id;
            }

            // Copy materials
            if ($copyMaterials) {
                $sourceMaterials = $course->materials()->orderBy('order_number')->get();
                $materialMap = [];
                foreach ($sourceMaterials as $oldMat) {
                    $newMat = LmsMaterial::create([
                        'course_id' => $newCourse->id,
                        'module_id' => $oldMat->module_id ? ($moduleMap[$oldMat->module_id] ?? null) : null,
                        'title' => $oldMat->title,
                        'content' => $oldMat->content,
                        'material_type' => $oldMat->material_type,
                        'file_path' => $oldMat->file_path,
                        'file_url' => $oldMat->file_url,
                        'file_size' => $oldMat->file_size,
                        'order_number' => $oldMat->order_number,
                        'is_published' => $oldMat->is_published,
                    ]);
                    $materialMap[$oldMat->id] = $newMat->id;
                }

                foreach ($sourceMaterials as $oldMat) {
                    if ($oldMat->prerequisite_material_id && isset($materialMap[$oldMat->prerequisite_material_id]) && isset($materialMap[$oldMat->id])) {
                        LmsMaterial::where('id', $materialMap[$oldMat->id])->update([
                            'prerequisite_material_id' => $materialMap[$oldMat->prerequisite_material_id]
                        ]);
                    }
                }
            }

            // Copy assignments
            if ($copyAssignments) {
                $sourceAssignments = $course->assignments()->get();
                foreach ($sourceAssignments as $oldAss) {
                    LmsAssignment::create([
                        'course_id' => $newCourse->id,
                        'module_id' => $oldAss->module_id ? ($moduleMap[$oldAss->module_id] ?? null) : null,
                        'title' => $oldAss->title,
                        'description' => $oldAss->description,
                        'assignment_type' => $oldAss->assignment_type,
                        'is_group_assignment' => (bool)$oldAss->is_group_assignment,
                        'file_path' => $oldAss->file_path,
                        'deadline' => null, // clear deadline so recipient teacher can set their own
                        'max_score' => $oldAss->max_score,
                        'is_published' => $oldAss->is_published,
                        'allow_resubmit' => (bool)$oldAss->allow_resubmit,
                        'max_resubmissions' => $oldAss->max_resubmissions,
                    ]);
                }
            }

            // Copy quizzes & questions
            if ($copyQuizzes) {
                $sourceQuizzes = $course->quizzes()->with('questions')->get();
                foreach ($sourceQuizzes as $oldQuiz) {
                    $newQuiz = LmsQuiz::create([
                        'course_id' => $newCourse->id,
                        'module_id' => $oldQuiz->module_id ? ($moduleMap[$oldQuiz->module_id] ?? null) : null,
                        'question_package_id' => $oldQuiz->question_package_id,
                        'question_sample_count' => $oldQuiz->question_sample_count,
                        'points_per_question' => $oldQuiz->points_per_question,
                        'title' => $oldQuiz->title,
                        'description' => $oldQuiz->description,
                        'start_time' => null,
                        'end_time' => null,
                        'time_limit' => $oldQuiz->time_limit,
                        'total_score' => $oldQuiz->total_score,
                        'passing_score' => $oldQuiz->passing_score,
                        'max_attempts' => $oldQuiz->max_attempts,
                        'shuffle_questions' => (bool)$oldQuiz->shuffle_questions,
                        'show_result' => (bool)$oldQuiz->show_result,
                        'is_published' => $oldQuiz->is_published,
                    ]);

                    foreach ($oldQuiz->questions as $oldQ) {
                        LmsQuizQuestion::create([
                            'quiz_id' => $newQuiz->id,
                            'question' => $oldQ->question,
                            'question_type' => $oldQ->question_type,
                            'options' => $oldQ->options,
                            'correct_answer' => $oldQ->correct_answer,
                            'order_number' => $oldQ->order_number,
                            'score' => $oldQ->score,
                            'image_path' => $oldQ->image_path,
                            'video_url' => $oldQ->video_url,
                        ]);
                    }
                }
            }

            // Auto-enroll students for the new course
            app(\App\Services\LmsEnrollmentService::class)->syncCourseEnrollments($newCourse);

            // Send notification to target teacher if not self
            $senderName = $teacher->full_name ?: ($teacher->name ?? 'Guru');
            $recipientName = $targetTeacher->full_name ?: ($targetTeacher->name ?? 'Guru');

            if ($targetTeacher->user_id && $targetTeacher->id !== $teacher->id) {
                Notification::create([
                    'user_id' => $targetTeacher->user_id,
                    'school_id' => $targetTeacher->school_id ?: $course->school_id,
                    'title' => 'Sharing Course Diterima 📚',
                    'message' => "Guru {$senderName} telah membagikan kursus '{$newCourse->course_name}' ke akun Anda beserta modul, materi, dan tugasnya.",
                    'type' => 'info',
                    'related_model' => LmsCourse::class,
                    'related_id' => $newCourse->id,
                    'is_read' => false,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Kursus berhasil dibagikan ke {$recipientName}!",
                'new_course_id' => $newCourse->id,
                'target_teacher_name' => $recipientName,
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('Sharing course failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'error' => 'Gagal membagikan kursus: ' . $e->getMessage()
            ], 500);
        }
    }

    // ================================================================
    // MODULE MANAGEMENT
    // ================================================================

    public function createModule(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }
        $teacher->load('school');

        return view('guru.lms.modules.create', compact('teacher', 'course'));
    }

    public function editModule(LmsModule $module)
    {
        $course = $module->course;
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }
        $teacher->load('school');

        return view('guru.lms.modules.edit', compact('teacher', 'course', 'module'));
    }

    public function storeModule(StoreLmsModuleRequest $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $validated = $request->validated();

        $maxSequence = $course->modules()->max('sequence') ?? 0;

        $module = $course->modules()->create([
            'title' => $request->title,
            'description' => $request->description,
            'color' => $request->color,
            'sequence' => $maxSequence + 1,
            'is_active' => true,
        ]);

        // Reputation Hook for Teacher (+30 Points per Modul)
        \App\Models\ReputationLog::log(
            Auth::id(),
            30,
            'lms_content',
            "Membuat modul LMS baru: " . ($module->title ?? 'Modul'),
            $module
        );

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', 'Modul berhasil ditambahkan.');
    }

    public function updateModule(StoreLmsModuleRequest $request, LmsModule $module)
    {
        $course = $module->course;
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $validated = $request->validated();

        $module->update([
            'title' => $request->title,
            'description' => $request->description,
            'color' => $request->color,
        ]);

        if ($request->filled('sequence')) {
            $newSeq = max(1, (int)$request->sequence);
            $this->resequenceCourseModules($course, $module, $newSeq);
        }

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', 'Modul berhasil diperbarui.');
    }

    public function destroyModule(LmsModule $module)
    {
        $course = $module->course;
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $module->delete();

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', 'Modul berhasil dihapus.');
    }

    public function moveModule(Request $request, LmsModule $module)
    {
        $course = $module->course;
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $direction = $request->input('direction'); // 'up' or 'down'
        $modules = $course->modules()->where('is_active', true)->orderBy('sequence')->orderBy('id')->get();
        $currentIndex = $modules->search(fn($m) => $m->id === $module->id);

        if ($currentIndex !== false) {
            $swapIndex = ($direction === 'up') ? $currentIndex - 1 : $currentIndex + 1;
            if ($swapIndex >= 0 && $swapIndex < $modules->count()) {
                $otherModule = $modules[$swapIndex];

                $tempSeq = $module->sequence;
                $module->sequence = $otherModule->sequence;
                $otherModule->sequence = $tempSeq;

                if ($module->sequence === $otherModule->sequence) {
                    $module->sequence = $swapIndex + 1;
                    $otherModule->sequence = $currentIndex + 1;
                }

                $module->save();
                $otherModule->save();

                $this->resequenceCourseModules($course);

                return redirect()->route('guru.lms.show', $course->id)
                    ->with('success', 'Urutan modul berhasil dipindahkan.');
            }
        }

        return redirect()->route('guru.lms.show', $course->id);
    }

    public function restoreModule(Request $request, $id)
    {
        $module = LmsModule::onlyTrashed()->findOrFail($id);
        $course = $module->course;
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $module->restore();

        // Restore associated contents if soft-deleted
        \App\Models\LmsMaterial::onlyTrashed()->where('module_id', $module->id)->restore();
        \App\Models\LmsAssignment::onlyTrashed()->where('module_id', $module->id)->restore();
        \App\Models\LmsQuiz::onlyTrashed()->where('module_id', $module->id)->restore();

        $targetSeq = $request->filled('sequence') ? (int)$request->sequence : ($module->sequence ?? 1);
        $this->resequenceCourseModules($course, $module, $targetSeq);

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', "Modul '{$module->title}' berhasil dipulihkan.");
    }

    /**
     * Resequence modules of a course sequentially (1, 2, 3...)
     */
    protected function resequenceCourseModules(LmsCourse $course, ?LmsModule $targetModule = null, ?int $newSequence = null)
    {
        $modules = $course->modules()->where('is_active', true)->orderBy('sequence')->orderBy('id')->get();
        if ($targetModule && $newSequence !== null) {
            $modules = $modules->reject(fn($m) => $m->id === $targetModule->id)->values();
            $targetIndex = max(0, min($newSequence - 1, $modules->count()));
            $modules->splice($targetIndex, 0, [$targetModule]);
        }

        foreach ($modules as $index => $mod) {
            $seq = $index + 1;
            if ($mod->sequence !== $seq) {
                LmsModule::where('id', $mod->id)->update(['sequence' => $seq]);
            }
        }
    }

    // ================================================================
    // MATERIAL MANAGEMENT (Materials linked directly to course)
    // ================================================================

    public function generateAiMaterial(Request $request)
    {
        $request->validate([
            'topic' => 'required|string|max:255',
            'subject' => 'nullable|string|max:255',
            'level' => 'nullable|string|max:100',
        ]);

        $topic = $request->topic;
        $subject = $request->subject ?? 'Mata Pelajaran';
        $level = $request->level ?? 'SMK/SMA';

        $prompt = "Anda adalah seorang pakar pendidik dan pembuat kurikulum pembelajaran. Buatkan artikel materi pembelajaran yang lengkap, terstruktur, rapi, menarik, dan mudah dipahami oleh siswa tingkat {$level} untuk mata pelajaran '{$subject}' dengan topik '{$topic}'.

Format keluaran HARUS berupa HTML rapi (gunakan tag <h2>, <h3>, <p>, <ul>, <li>, <strong>, <em>, blockquote). JANGAN gunakan tag <html> atau <body>.

Struktur materi yang harus dibuat:
1. <h2>📌 Pendahuluan & Tujuan Pembelajaran</h2>
<p>Jelaskan konsep dasar secara singkat & motivasi belajar.</p>

2. <h2>💡 Pembahasan Utama & Konsep Kunci</h2>
<p>Gunakan sub-judul <h3>, poin-poin <ul>/<li>, dan cetak tebal <strong> untuk konsep penting.</p>

3. <h2>🧪 Contoh Penerapan / Studi Kasus Praktis</h2>
<p>Berikan contoh nyata dalam kehidupan sehari-hari atau dunia kerja / industri.</p>

4. <h2>⚡ Ringkasan Poin Penting (Key Takeaways)</h2>
<blockquote>Rangkum 3-4 poin kunci yang wajib diingat siswa.</blockquote>

5. <h2>🔍 Pertanyaan Refleksi Siswa</h2>
<ol>
  <li>Pertanyaan pemantik 1...</li>
  <li>Pertanyaan pemantik 2...</li>
</ol>

Buat dengan bahasa Indonesia yang ramah, jelas, dan edukatif.";

        try {
            $gemini = app(\App\Services\GeminiService::class);
            $htmlContent = $gemini->generateText($prompt);

            // Clean markdown code block wrapper if present
            $htmlContent = trim($htmlContent);
            if (str_starts_with($htmlContent, '```html')) {
                $htmlContent = substr($htmlContent, 7);
            }
            if (str_starts_with($htmlContent, '```')) {
                $htmlContent = substr($htmlContent, 3);
            }
            if (str_ends_with($htmlContent, '```')) {
                $htmlContent = substr($htmlContent, 0, -3);
            }
            $htmlContent = trim($htmlContent);

            return response()->json([
                'success' => true,
                'content' => $htmlContent
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghasilkan materi via AI: ' . $e->getMessage()
            ], 500);
        }
    }

    public function storeMaterial(StoreLmsMaterialRequest $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $validated = $request->validated();

        $filePath = null;
        $fileSize = null;

        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('lms/materials', 'public');
            $fileSize = $request->file('file')->getSize();
        }

        $maxOrder = $course->materials()->max('order_number') ?? 0;

        $material = $course->materials()->create([
            'module_id' => $request->module_id,
            'title' => $request->title,
            'material_type' => $request->material_type,
            'content' => $request->content,
            'file_url' => $request->file_url,
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'order_number' => $maxOrder + 1,
            'is_published' => true,
        ]);

        // Reputation Hook for Teacher
        \App\Models\ReputationLog::log(
            Auth::id(), 
            30, 
            'lms_content', 
            "Membuat materi LMS baru: " . ($request->title ?? 'Materi'),
            $material
        );

        // Send WhatsApp notification to enrolled students
        try {
            $notificationService = app(\App\Services\NotificationService::class);
            $notificationService->sendLmsNotification($course, 'lms.material.published', [
                'title' => $material->title,
            ]);
        } catch (\Exception $e) {
            \Log::error('LMS material notification failed: ' . $e->getMessage());
        }

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', 'Materi berhasil ditambahkan.');
    }

    public function destroyMaterial(LmsMaterial $material)
    {
        $course = $material->course;
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        if ($material->file_path) {
            Storage::disk('public')->delete($material->file_path);
        }

        $material->delete();

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', 'Materi berhasil dihapus.');
    }

    /**
     * Teacher Learning Analytics Dashboard with Class Grouping & WhatsApp Sharing
     */
    public function analytics(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        // Sinkronisasi enrollment sah kursus (membersihkan ghost enrollments secara aman)
        try {
            app(\App\Services\LmsEnrollmentService::class)->syncCourseEnrollments($course);
        } catch (\Throwable $e) {
            \Log::warning('LMS syncCourseEnrollments warning: ' . $e->getMessage());
        }

        $course->load([
            'subject',
            'lmsClasses.classroom.homeroomTeacher.user',
            'modules' => fn($q) => $q->where('is_active', true)->withCount('materials'),
            'materials' => fn($q) => $q->where('is_published', true),
            'assignments' => fn($q) => $q->where('is_published', true)->withCount('submissions'),
            'quizzes' => fn($q) => $q->where('is_published', true)->withCount('attempts'),
        ]);

        $activeYear = \App\Models\AcademicYear::where('is_active', true)->first();
        $courseYearId = $course->academic_year_id ?? $activeYear?->id;

        // Ambil data enrollment beserta siswa, kelas reguler, dan wali kelas
        $enrollments = LmsEnrollment::whereIn('lms_class_id', $course->lmsClasses->pluck('id'))
            ->with([
                'student.user',
                'student.parents',
                'student.classrooms' => function ($q) use ($courseYearId) {
                    if ($courseYearId) {
                        $q->where('student_classes.academic_year_id', $courseYearId);
                    }
                },
                'student.classrooms.homeroomTeacher.user',
                'lmsClass.classroom.homeroomTeacher.user'
            ])
            ->get();

        $materialIds = $course->materials->pluck('id')->toArray();
        $assignmentIds = $course->assignments->pluck('id')->toArray();
        $quizIds = $course->quizzes->pluck('id')->toArray();

        $totalMaterials = count($materialIds);
        $totalAssignments = count($assignmentIds);
        $totalQuizzes = count($quizIds);

        // Ambil enrollment unik per siswa
        $uniqueEnrollments = $enrollments->unique('student_id');
        $studentIds = $uniqueEnrollments->pluck('student_id')->filter()->values()->toArray();

        // Bulk fetch progresses (menghilangkan bottleneck N+1 query)
        $materialProgresses = \App\Models\LmsMaterialProgress::whereIn('student_id', $studentIds)
            ->whereIn('material_id', $materialIds)
            ->get()
            ->groupBy('student_id');

        $submissions = \App\Models\LmsSubmission::whereIn('student_id', $studentIds)
            ->whereIn('assignment_id', $assignmentIds)
            ->get()
            ->groupBy('student_id');

        $quizAttempts = \App\Models\LmsQuizAttempt::whereIn('student_id', $studentIds)
            ->whereIn('quiz_id', $quizIds)
            ->whereNotNull('finished_at')
            ->get()
            ->groupBy('student_id');

        $studentStats = [];
        $atRiskStudents = [];
        $classesMap = [];

        foreach ($uniqueEnrollments as $enr) {
            $student = $enr->student;
            if (!$student) continue;

            $lmsClassroom = $enr->lmsClass?->classroom;

            // Resolusi kelas asli siswa (utamakan kelas reguler jika lmsClass adalah kelas gabungan)
            $resolvedClassroom = null;
            if ($lmsClassroom && !$lmsClassroom->isCombinedClass()) {
                $resolvedClassroom = $lmsClassroom;
            } else {
                $resolvedClassroom = $student->classrooms
                    ->filter(fn($c) => !$c->isCombinedClass())
                    ->first() ?? $lmsClassroom;
            }

            $classId = $resolvedClassroom?->id ?? ($lmsClassroom?->id ?? 0);
            $className = $resolvedClassroom?->class_name ?? ($lmsClassroom?->class_name ?? 'Tanpa Kelas');

            // Data Wali Kelas untuk share WhatsApp
            $wali = $resolvedClassroom?->homeroomTeacher ?? $lmsClassroom?->homeroomTeacher;
            $waliName = $wali?->full_name ?? ($wali?->user?->name ?? null);
            $waliPhone = $wali?->phone ?? ($wali?->user?->phone ?? null);
            if ($waliPhone) {
                $waliPhone = preg_replace('/[^0-9]/', '', $waliPhone);
                if (str_starts_with($waliPhone, '0')) {
                    $waliPhone = '62' . substr($waliPhone, 1);
                }
            }

            // Hitung statistik progres (Materi + Tugas + Kuis = 100%)
            $stMat = $materialProgresses->get($student->id, collect());
            $stSub = $submissions->get($student->id, collect());
            $stQuiz = $quizAttempts->get($student->id, collect());

            $completedMaterials = $stMat->where('status', 'completed')->count();
            $submissionsCount = $stSub->whereIn('status', ['submitted', 'graded', 'late', 'revision_requested'])->count();
            if ($submissionsCount === 0 && $totalAssignments > 0) {
                $submissionsCount = $stSub->count();
            }
            $completedQuizzes = $stQuiz->pluck('quiz_id')->unique()->count();

            $breakdown = app(\App\Services\LmsProgressService::class)->computeProgressBreakdown(
                $totalMaterials,
                $completedMaterials,
                $totalAssignments,
                $submissionsCount,
                $totalQuizzes,
                $completedQuizzes
            );
            $progress = $breakdown['overall'];

            // At-risk: progres gabungan < 40%, atau belum kumpul sama sekali,
            // atau tugas yang dikumpulkan belum lengkap (< total tugas)
            $isAtRisk = (
                $progress < 40 ||
                ($totalAssignments > 0 && $submissionsCount === 0) ||
                ($totalAssignments > 1 && $submissionsCount < $totalAssignments)
            );

            // Kontak WhatsApp siswa atau orang tua
            $studentPhone = $student->formatted_student_wa_phone ?: $student->formatted_parent_wa_phone;

            $stat = [
                'student' => $student,
                'classroom_id' => $classId,
                'class_name' => $className,
                'wali_name' => $waliName,
                'wali_phone' => $waliPhone,
                'progress' => $progress,
                'completed_materials' => $completedMaterials,
                'submissions_count' => $submissionsCount,
                'is_at_risk' => $isAtRisk,
                'phone' => $studentPhone,
            ];

            $studentStats[] = $stat;

            if ($isAtRisk) {
                $atRiskStudents[] = $stat;
            }

            // Kelompokkan per kelas
            if (!isset($classesMap[$className])) {
                $classesMap[$className] = [
                    'id' => $classId,
                    'name' => $className,
                    'wali_name' => $waliName,
                    'wali_phone' => $waliPhone,
                    'students' => [],
                    'at_risk_students' => [],
                    'total_students' => 0,
                    'at_risk_count' => 0,
                    'total_progress' => 0,
                    'avg_progress' => 0,
                ];
            }

            $classesMap[$className]['students'][] = $stat;
            $classesMap[$className]['total_students']++;
            $classesMap[$className]['total_progress'] += $progress;

            if ($isAtRisk) {
                $classesMap[$className]['at_risk_students'][] = $stat;
                $classesMap[$className]['at_risk_count']++;
            }
        }

        // Hitung rata-rata progres kelas dan sortir data
        ksort($classesMap);
        foreach ($classesMap as $k => &$cData) {
            $cData['avg_progress'] = $cData['total_students'] > 0
                ? round($cData['total_progress'] / $cData['total_students'])
                : 0;
            usort($cData['students'], fn($a, $b) => strcasecmp($a['student']->user->name ?? '', $b['student']->user->name ?? ''));
            usort($cData['at_risk_students'], fn($a, $b) => strcasecmp($a['student']->user->name ?? '', $b['student']->user->name ?? ''));
        }
        unset($cData);

        usort($studentStats, function($a, $b) {
            $cmp = strcasecmp($a['class_name'], $b['class_name']);
            return $cmp !== 0 ? $cmp : strcasecmp($a['student']->user->name ?? '', $b['student']->user->name ?? '');
        });
        usort($atRiskStudents, function($a, $b) {
            $cmp = strcasecmp($a['class_name'], $b['class_name']);
            return $cmp !== 0 ? $cmp : strcasecmp($a['student']->user->name ?? '', $b['student']->user->name ?? '');
        });

        $avgCourseProgress = count($studentStats) > 0 ? round(collect($studentStats)->avg('progress')) : 0;
        $students = collect($studentStats)->pluck('student');

        return view('guru.lms.analytics', compact(
            'teacher', 'course', 'students', 'studentStats', 'atRiskStudents', 'avgCourseProgress', 'classesMap'
        ));
    }

    /**
     * Export LMS Gradebook to CSV/Excel
     */
    public function exportGradebook(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $course->load([
            'subject', 'lmsClasses.classroom',
            'materials' => fn($q) => $q->where('is_published', true),
            'assignments' => fn($q) => $q->where('is_published', true),
            'quizzes' => fn($q) => $q->where('is_published', true),
        ]);

        $activeYear = \App\Models\AcademicYear::where('is_active', true)->first();
        $courseYearId = $course->academic_year_id ?? $activeYear?->id;

        $enrollments = LmsEnrollment::whereIn('lms_class_id', $course->lmsClasses->pluck('id'))
            ->with([
                'student.user',
                'student.classrooms' => function ($q) use ($courseYearId) {
                    if ($courseYearId) {
                        $q->where('student_classes.academic_year_id', $courseYearId);
                    }
                },
                'lmsClass.classroom'
            ])
            ->get();

        $uniqueEnrollments = $enrollments->unique('student_id');
        $studentIds = $uniqueEnrollments->pluck('student_id')->filter()->values()->toArray();

        $materialIds = $course->materials->pluck('id')->toArray();
        $assignmentIds = $course->assignments->pluck('id')->toArray();
        $quizIds = $course->quizzes->pluck('id')->toArray();

        $totalMaterials = count($materialIds);

        $materialProgresses = \App\Models\LmsMaterialProgress::whereIn('student_id', $studentIds)
            ->whereIn('material_id', $materialIds)
            ->get()
            ->groupBy('student_id');

        $submissions = \App\Models\LmsSubmission::whereIn('student_id', $studentIds)
            ->whereIn('assignment_id', $assignmentIds)
            ->get()
            ->groupBy('student_id');

        $quizAttempts = \App\Models\LmsQuizAttempt::whereIn('student_id', $studentIds)
            ->whereIn('quiz_id', $quizIds)
            ->whereNotNull('finished_at')
            ->get()
            ->groupBy('student_id');

        $rowsData = [];
        foreach ($uniqueEnrollments as $enr) {
            $student = $enr->student;
            if (!$student) continue;

            $lmsClassroom = $enr->lmsClass?->classroom;
            $resolvedClassroom = null;
            if ($lmsClassroom && !$lmsClassroom->isCombinedClass()) {
                $resolvedClassroom = $lmsClassroom;
            } else {
                $resolvedClassroom = $student->classrooms
                    ->filter(fn($c) => !$c->isCombinedClass())
                    ->first() ?? $lmsClassroom;
            }
            $className = $resolvedClassroom?->class_name ?? ($lmsClassroom?->class_name ?? '-');

            $rowsData[] = [
                'student' => $student,
                'class_name' => $className,
            ];
        }

        // Urutkan berdasarkan kelas lalu nama
        usort($rowsData, function($a, $b) {
            $cmp = strcasecmp($a['class_name'], $b['class_name']);
            return $cmp !== 0 ? $cmp : strcasecmp($a['student']->user->name ?? '', $b['student']->user->name ?? '');
        });

        $filename = 'Rekap_Nilai_LMS_' . Str::slug($course->course_name ?? $course->name) . '_' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rowsData, $course, $materialProgresses, $submissions, $quizAttempts, $totalMaterials) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            $headerRow = ['No', 'NISN', 'Nama Siswa', 'Kelas'];
            foreach ($course->assignments as $asgn) {
                $headerRow[] = 'Tugas: ' . $asgn->title;
            }
            foreach ($course->quizzes as $qz) {
                $headerRow[] = 'Kuis: ' . $qz->title;
            }
            $headerRow[] = 'Progres (%)';

            fputcsv($file, $headerRow);

            $no = 1;
            foreach ($rowsData as $item) {
                $student = $item['student'];
                $row = [
                    $no++,
                    $student->nisn ?? '-',
                    $student->user->name ?? '-',
                    $item['class_name'],
                ];

                $stSub = $submissions->get($student->id, collect());
                foreach ($course->assignments as $asgn) {
                    $sub = $stSub->firstWhere('assignment_id', $asgn->id);
                    $row[] = $sub ? ($sub->score !== null ? $sub->score : 'Dikumpul') : '-';
                }

                $stQuiz = $quizAttempts->get($student->id, collect());
                foreach ($course->quizzes as $qz) {
                    $att = $stQuiz->where('quiz_id', $qz->id)->sortByDesc('score')->first();
                    $row[] = $att ? ($att->score !== null ? $att->score : '-') : '-';
                }

                $stMat = $materialProgresses->get($student->id, collect());
                $completedMats = $stMat->where('status', 'completed')->count();
                $submittedTasks = $stSub->whereIn('status', ['submitted', 'graded', 'late', 'revision_requested'])->count();
                $completedQuizzes = $stQuiz->pluck('quiz_id')->unique()->count();

                $breakdown = app(\App\Services\LmsProgressService::class)->computeProgressBreakdown(
                    $totalMaterials,
                    $completedMats,
                    $totalAssignments,
                    $submittedTasks,
                    $totalQuizzes,
                    $completedQuizzes
                );
                $progress = $breakdown['overall'];
                $row[] = $progress . '%';

                fputcsv($file, $row);
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mark a discussion reply as Best Answer by Teacher
     */
    public function markBestReply(Request $request, LmsDiscussionReply $reply)
    {
        $teacher = $this->getTeacher();
        $course = $reply->discussion->course;
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        // Unmark previous best replies in this discussion
        LmsDiscussionReply::where('discussion_id', $reply->discussion_id)
            ->update(['is_best_answer' => false]);

        $reply->update([
            'is_best_answer' => true,
            'is_teacher_verified' => true,
        ]);

        $reply->discussion->update(['is_resolved' => true]);

        // Award reputation EXP points to student (+15 EXP)
        if ($reply->user_id) {
            \App\Models\ReputationLog::log(
                $reply->user_id,
                15,
                'lms_best_answer',
                "Jawaban terbaik diverifikasi guru pada diskusi: " . Str::limit($reply->discussion->title, 30),
                $reply
            );
        }

        return redirect()->back()->with('success', 'Jawaban berhasil ditandai sebagai Jawaban Terbaik & Poin EXP diberikan ke siswa!');
    }

    /**
     * Update material (title, description, file replacement)
     */
    public function updateMaterial(Request $request, LmsMaterial $material)
    {
        $course = $material->course;
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $request->validate([
            'module_id' => 'required|exists:lms_modules,id',
            'title' => 'required|string|max:255',
            'material_type' => 'nullable|string',
            'file_url' => 'nullable|string|max:1000',
            'content' => 'nullable|string',
            'file' => 'nullable|file|max:30720',
        ], [
            'title.required' => 'Judul materi wajib diisi.',
            'title.max' => 'Judul materi maksimal 255 karakter.',
            'file.max' => 'Ukuran berkas maksimal 30 MB.',
        ]);

        $data = [
            'module_id' => $request->module_id,
            'title' => trim((string) $request->title),
            'content' => $request->content,
        ];
        if ($request->filled('material_type')) {
            $data['material_type'] = $request->material_type;
        }
        if ($request->has('file_url')) {
            $data['file_url'] = $request->file_url;
        }

        if ($request->hasFile('file')) {
            if ($material->file_path) {
                Storage::disk('public')->delete($material->file_path);
            }
            $data['file_path'] = $request->file('file')->store('lms/materials', 'public');
            $data['file_name'] = $request->file('file')->getClientOriginalName();
            $data['file_type'] = $request->file('file')->getClientMimeType();
            $data['file_size'] = $request->file('file')->getSize();
        }

        $material->update($data);

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', 'Materi berhasil diperbarui.');
    }

    public function downloadMaterial(LmsMaterial $material)
    {
        $course = $material->course;
        $teacher = $this->getTeacher();

        // Allow download if teacher belongs to the same school as the course
        if (!$teacher || !$course || !Auth::user()->canAccessSchool($course->school_id)) {
            abort(403, 'Anda tidak memiliki akses untuk mengunduh file ini.');
        }

        if (!$material->fileExists()) {
            \Illuminate\Support\Facades\Log::warning("LMS Material file not found on disk (Guru): id={$material->id}, title={$material->title}, path=" . ($material->file_path ?? 'NULL'));
            return redirect()->back()->with('error', 'Berkas materi "' . $material->title . '" belum tersedia di penyimpanan server ini atau sedang disinkronkan. Silakan periksa atau unggah ulang materi.');
        }

        $cleanPath = ltrim(str_replace('storage/', '', $material->file_path), '/');
        $ext = pathinfo($cleanPath, PATHINFO_EXTENSION);
        $downloadName = str_replace(['/', '\\'], '-', $material->title) . ($ext ? '.' . $ext : '');

        if (Storage::disk('public')->exists($cleanPath)) {
            return Storage::disk('public')->download($cleanPath, $downloadName);
        }

        return Storage::download($cleanPath, $downloadName);
    }

    public function viewMaterial(LmsMaterial $material)
    {
        $course = $material->course;
        $teacher = $this->getTeacher();

        // Allow view if teacher belongs to the same school as the course
        if (!$teacher || !$course || !Auth::user()->canAccessSchool($course->school_id)) {
            abort(403, 'Anda tidak memiliki akses untuk melihat file ini.');
        }

        if (!$material->fileExists()) {
            \Illuminate\Support\Facades\Log::warning("LMS Material file not found on disk (Guru iframe view): id={$material->id}, title={$material->title}, path=" . ($material->file_path ?? 'NULL'));

            $escapedTitle = htmlspecialchars($material->title, ENT_QUOTES, 'UTF-8');
            $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berkas Belum Tersedia - {$escapedTitle}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #fffbeb; color: #334155; margin: 0; padding: 20px; display: flex; align-items: center; justify-content: center; min-height: 75vh; }
        .card { background: #ffffff; border: 2px dashed #f59e0b; border-radius: 20px; padding: 36px 24px; text-align: center; max-width: 480px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .icon { font-size: 44px; margin-bottom: 12px; }
        h3 { margin: 0 0 8px 0; color: #b45309; font-size: 17px; font-weight: 800; }
        p { margin: 0; font-size: 13px; line-height: 1.5; color: #78350f; }
        .badge { display: inline-block; margin-top: 14px; padding: 6px 14px; background: #fef3c7; color: #92400e; border-radius: 9999px; font-size: 11px; font-weight: 700; border: 1px solid #fde68a; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">⚠️</div>
        <h3>Berkas Fisik Tidak Ditemukan di Server</h3>
        <p>Berkas lampiran untuk materi <strong>"{$escapedTitle}"</strong> tidak ditemukan di penyimpanan server. Siswa saat ini belum dapat mengakses berkas ini.</p>
        <div class="badge">💡 Silakan tutup pratinjau ini, klik tombol Edit Materi, dan unggah ulang file materi.</div>
    </div>
</body>
</html>
HTML;
            return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
        }

        $cleanPath = ltrim(str_replace('storage/', '', $material->file_path), '/');
        $path = Storage::disk('public')->exists($cleanPath)
            ? Storage::disk('public')->path($cleanPath)
            : Storage::path($cleanPath);

        $mimeType = \Illuminate\Support\Facades\File::mimeType($path) ?: 'application/pdf';

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline'
        ]);
    }

    // ──────────────────────────────────────────────
    //  ENROLLMENT MANAGEMENT
    // ──────────────────────────────────────────────

    /**
     * View enrolled students for a course
     */
    public function enrolledStudents(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }
        $teacher->load('school');

        $course->load(['lmsClasses.classroom']);

        // Get all enrollments across all classes for this course
        $enrollments = LmsEnrollment::whereIn('lms_class_id', $course->lmsClasses->pluck('id'))
            ->with(['student.user', 'lmsClass.classroom'])
            ->orderBy('enrolled_at', 'desc')
            ->get();

        // Get classrooms available for enrollment (same school, not yet linked)
        $linkedClassroomIds = $course->lmsClasses->pluck('classroom_id')->toArray();
        $availableClassrooms = \App\Models\Classroom::where('school_id', $this->getEffectiveSchoolId($teacher))
            ->whereNotIn('id', $linkedClassroomIds)
            ->orderBy('class_name')
            ->get();

        return view('guru.lms.enrolled-students', compact('teacher', 'course', 'enrollments', 'availableClassrooms'));
    }

    /**
     * Enroll students from a classroom into the course
     */
    public function enrollStudents(Request $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
        ]);

        $classroomId = $request->classroom_id;

        // Create LmsClass for this classroom if not exists
        $lmsClass = LmsClass::firstOrCreate([
            'course_id' => $course->id,
            'classroom_id' => $classroomId,
        ], [
            'school_id' => $this->getEffectiveSchoolId($teacher),
            'status' => 'active',
        ]);

        // Get active students in the classroom
        $classroom = \App\Models\Classroom::findOrFail($classroomId);
        $activeYear = AcademicYear::where('is_active', true)->first();

        $studentsQuery = $classroom->students();
        if ($activeYear) {
            $studentsQuery = $studentsQuery->wherePivot('academic_year_id', $activeYear->id);
        }
        $students = $studentsQuery->wherePivot('status', 'aktif')->get();

        $enrolled = 0;
        foreach ($students as $student) {
            $created = LmsEnrollment::firstOrCreate([
                'lms_class_id' => $lmsClass->id,
                'student_id' => $student->id,
            ], [
                'status' => 'enrolled',
                'enrolled_at' => now(),
            ]);

            if ($created->wasRecentlyCreated) {
                $enrolled++;
            }
        }

        return redirect()->route('guru.lms.students.index', $course->id)
            ->with('success', "Berhasil mendaftarkan {$enrolled} siswa dari kelas {$classroom->class_name}.");
    }

    /**
     * Unenroll a student from a course
     */
    public function unenrollStudent(LmsCourse $course, \App\Models\Student $student)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $lmsClassIds = $course->lmsClasses->pluck('id');

        $deleted = LmsEnrollment::whereIn('lms_class_id', $lmsClassIds)
            ->where('student_id', $student->id)
            ->delete();

        if ($deleted) {
            return redirect()->back()->with('success', "Siswa {$student->full_name} berhasil dikeluarkan dari course.");
        }

        return redirect()->back()->with('error', 'Siswa tidak ditemukan di course ini.');
    }

    /**
     * Start a video conference meeting for this course
     */
    public function startMeeting(Request $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $updateData = [
            'meeting_active'    => true,
            'meeting_started_at' => now(),
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('lms_courses', 'meeting_scheduled_at')) {
            $updateData['meeting_scheduled_at'] = null;
            $updateData['meeting_schedule_note'] = null;
        }
        $course->update($updateData);

        // Invalidasi cache liveStatus semua siswa yang enrolled agar notifikasi live langsung muncul
        LmsEnrollment::whereHas('lmsClass', fn($q) => $q->where('course_id', $course->id))
            ->whereIn('status', ['enrolled', 'in_progress'])
            ->pluck('student_id')
            ->each(fn($sid) => cache()->forget("lms_live_status_{$sid}"));

        // Buat record sesi meeting
        $session = LmsMeetingSession::create([
            'course_id'  => $course->id,
            'started_by' => Auth::id(),
            'started_at' => now(),
        ]);

        // Simpan session_id di cache agar bisa diakses saat siswa join
        cache()->put('lms_meeting_session_' . $course->id, $session->id, now()->addHours(8));

        // Buat notifikasi in-app untuk semua siswa yang enrolled
        try {
            $enrolledStudentIds = LmsEnrollment::whereHas('lmsClass', fn($q) => $q->where('course_id', $course->id))
                ->whereIn('status', ['enrolled', 'in_progress'])
                ->with('student.user')
                ->get()
                ->pluck('student');

            foreach ($enrolledStudentIds as $student) {
                if ($student && $student->user_id) {
                    Notification::create([
                        'user_id'       => $student->user_id,
                        'title'         => '🔴 PembdaTEMU Dimulai!',
                        'message'       => "Guru telah membuka sesi live **PembdaTEMU** untuk mata pelajaran **{$course->name}**. Bergabunglah sekarang!",
                        'type'          => 'info',
                        'related_model' => 'LmsCourse',
                        'related_id'    => $course->id,
                        'is_read'       => false,
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Log::error('LMS meeting in-app notification failed: ' . $e->getMessage());
        }

        // Kirim WhatsApp notification (sudah ada sebelumnya)
        try {
            $notificationService = app(\App\Services\NotificationService::class);
            $notificationService->sendLmsNotification($course, 'lms.meeting.started');
        } catch (\Exception $e) {
            \Log::error('LMS meeting WhatsApp notification failed: ' . $e->getMessage());
        }

        return redirect()->route('guru.lms.meeting.join', $course->id)
            ->with('success', 'Sesi PembdaTEMU berhasil dimulai.');
    }

    /**
     * Stop the video conference meeting for this course
     */
    public function stopMeeting(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $pointEarned = false;
        $totalAttendees = 0;
        $durationMinutes = 0;

        // Tutup sesi meeting yang aktif
        $sessionId = cache()->get('lms_meeting_session_' . $course->id);
        if ($sessionId) {
            $session = LmsMeetingSession::find($sessionId);
            if ($session && $session->isActive()) {
                // Finalize semua attendance yang masih aktif
                LmsMeetingAttendance::where('session_id', $sessionId)
                    ->whereNull('left_at')
                    ->each(function ($att) {
                        $att->recordLeave();
                    });

                // Update jumlah total peserta
                $totalAttendees = LmsMeetingAttendance::where('session_id', $sessionId)->count();
                $session->update([
                    'ended_at'        => now(),
                    'total_attendees' => $totalAttendees,
                ]);

                // Gamifikasi: Poin Reputasi Guru (Host KBM Live)
                // Syarat: Durasi KBM minimal 5 menit (300 detik) dan dihadiri minimal 1 siswa
                $durationSeconds = $session->started_at ? max(0, now()->timestamp - $session->started_at->timestamp) : 0;
                $durationMinutes = intdiv($durationSeconds, 60);
                $teacherUserId = $teacher->user_id ?? auth()->id();

                if ($durationSeconds >= 300 && $totalAttendees >= 1 && $teacherUserId) {
                    ReputationLog::log(
                        $teacherUserId,
                        50,
                        'lms_meeting_host',
                        "Menyelenggarakan KBM Live PembdaTEMU: {$course->course_name} ({$totalAttendees} peserta, {$durationMinutes} menit)",
                        $session
                    );
                    $pointEarned = true;
                }

                // Gamifikasi: Poin Reputasi Siswa yang Hadir
                // Syarat: Siswa hadir aktif minimal 5 menit (300 detik)
                $attendances = LmsMeetingAttendance::where('session_id', $session->id)
                    ->with('student.user')
                    ->get();

                foreach ($attendances as $att) {
                    $studentUserId = $att->student?->user_id;
                    if ($att->duration_seconds >= 300 && $studentUserId) {
                        ReputationLog::log(
                            $studentUserId,
                            25,
                            'lms_meeting_attendance',
                            "Kehadiran KBM Live PembdaTEMU: {$course->course_name} ({$att->duration_label})",
                            $att
                        );
                    }
                }
            }
            cache()->forget('lms_meeting_session_' . $course->id);
            \App\Services\LmsMeetingSyncService::endSession($course->id);
        }

        $course->update([
            'meeting_active'     => false,
            'meeting_started_at' => null,
        ]);

        // Invalidasi cache liveStatus semua siswa enrolled agar tampilan live menghilang segera
        LmsEnrollment::whereHas('lmsClass', fn($q) => $q->where('course_id', $course->id))
            ->whereIn('status', ['enrolled', 'in_progress'])
            ->pluck('student_id')
            ->each(fn($sid) => cache()->forget("lms_live_status_{$sid}"));

        $message = 'Sesi PembdaTEMU berhasil diakhiri.';
        if ($pointEarned) {
            $message .= ' 🎉 Selamat! Anda meraih +50 Poin Reputasi Guru atas penyelenggaraan KBM Live.';
        }

        return redirect()->route('guru.lms.show', $course->id)
            ->with('success', $message);
    }

    /**
     * Atur atau batalkan jadwal PembdaTEMU untuk course
     */
    public function scheduleMeeting(Request $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        if ($request->boolean('clear')) {
            $course->update([
                'meeting_scheduled_at' => null,
                'meeting_schedule_note' => null,
            ]);

            LmsEnrollment::whereHas('lmsClass', fn($q) => $q->where('course_id', $course->id))
                ->whereIn('status', ['enrolled', 'in_progress'])
                ->pluck('student_id')
                ->each(fn($sid) => cache()->forget("lms_live_status_{$sid}"));

            return redirect()->back()->with('success', 'Jadwal PembdaTEMU dibatalkan.');
        }

        $validated = $request->validate([
            'meeting_scheduled_at' => 'required|date',
            'meeting_schedule_note' => 'nullable|string|max:255',
        ]);

        $course->update([
            'meeting_scheduled_at' => \Carbon\Carbon::parse($validated['meeting_scheduled_at']),
            'meeting_schedule_note' => $validated['meeting_schedule_note'] ?? null,
        ]);

        LmsEnrollment::whereHas('lmsClass', fn($q) => $q->where('course_id', $course->id))
            ->whereIn('status', ['enrolled', 'in_progress'])
            ->pluck('student_id')
            ->each(fn($sid) => cache()->forget("lms_live_status_{$sid}"));

        return redirect()->back()->with('success', 'Jadwal PembdaTEMU berhasil disimpan.');
    }

    /**
     * Join the video conference meeting
     */
    public function joinMeeting(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        $course->loadMissing(['school', 'subject', 'classroom', 'classes.classroom', 'modules.materials']);
        $roomName    = 'PembdaHub_Course_' . $course->id . '_' . md5($course->code . config('app.key'));
        $displayName = ($teacher->user->name ?? 'Guru') . ' (Guru)';

        // Ambil sesi aktif untuk ditampilkan di panel peserta
        $activeSessionId = cache()->get('lms_meeting_session_' . $course->id);
        $activeSession   = $activeSessionId ? LmsMeetingSession::with('attendances.student.user')->find($activeSessionId) : null;

        // Generate Agora token untuk guru (publisher role — bisa kirim video & audio)
        $agoraChannel = \App\Services\AgoraTokenService::generateChannelName($course->id);
        $agoraUid     = auth()->id(); // Gunakan user ID sebagai UID Agora
        $agoraToken   = \App\Services\AgoraTokenService::buildToken($agoraChannel, $agoraUid, \App\Services\AgoraTokenService::ROLE_PUBLISHER);
        $agoraAppId   = config('services.agora.app_id');

        // Kuis LMS untuk pilihan Kuis Live KBM (Fase 4)
        $courseQuizzes = \App\Models\LmsQuiz::where('course_id', $course->id)
            ->with(['questions' => fn($q) => $q->orderBy('order_number')])
            ->get();

        return view('guru.lms.meeting', compact('teacher', 'course', 'roomName', 'displayName', 'activeSession', 'agoraToken', 'agoraAppId', 'agoraChannel', 'agoraUid', 'courseQuizzes'));
    }

    /**
     * AJAX: Daftar siswa yang sedang hadir di meeting (polling)
     */
    public function meetingAttendees(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $sessionId = cache()->get('lms_meeting_session_' . $course->id);
        if (!$sessionId) {
            return response()->json(['attendees' => [], 'total' => 0]);
        }

        $attendees = LmsMeetingAttendance::where('session_id', $sessionId)
            ->whereNull('left_at')
            ->with('student.user')
            ->get()
            ->map(fn($a) => [
                'name'      => $a->student->full_name ?? $a->student->user->name ?? 'Siswa',
                'joined_at' => $a->joined_at->diffForHumans(),
                'initials'  => strtoupper(substr($a->student->full_name ?? 'S', 0, 1)),
            ]);

        return response()->json(['attendees' => $attendees, 'total' => $attendees->count()]);
    }

    /**
     * AJAX: Realtime Sync Meeting State (Peserta, Angkat Tangan, Suasana Hati / Mood, Chat Publik & Direct Message)
     */
    public function meetingSync(\Illuminate\Http\Request $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $userId = auth()->id();
        $userName = $teacher->user->name ?? 'Guru Pengajar';

        // Heartbeat guru ke sync service
        \App\Services\LmsMeetingSyncService::syncUser(
            $course->id,
            $userId,
            $userName,
            'guru',
            null,
            ['mood' => 'semangat', 'raise_hand' => false]
        );

        $action = $request->input('action');

        // Handle Chat dari guru
        if ($action === 'send_chat') {
            $text = (string)$request->input('text', '');
            $recipientId = $request->input('recipient_id', 'all');
            $recipientName = (string)$request->input('recipient_name', 'Semua Orang');

            \App\Services\LmsMeetingSyncService::sendChat(
                $course->id,
                $userId,
                $userName,
                'guru',
                $recipientId,
                $recipientName,
                $text
            );
        }

        // Handle Guru menurunkan tangan siswa
        if ($action === 'dismiss_hand') {
            $targetUserId = (int)$request->input('target_user_id');
            if ($targetUserId > 0) {
                \App\Services\LmsMeetingSyncService::dismissHand($course->id, $targetUserId);
            }
        }

        // Handle Polling KBM dari guru
        if ($action === 'create_poll') {
            $question = (string)$request->input('question', 'Apakah materi ini sudah dipahami?');
            $options = (array)$request->input('options', ['Paham', 'Masih Bingung']);
            \App\Services\LmsMeetingSyncService::createPoll($course->id, $question, $options);
        } elseif ($action === 'end_poll') {
            \App\Services\LmsMeetingSyncService::endPoll($course->id);
        } elseif ($action === 'clear_poll') {
            \App\Services\LmsMeetingSyncService::clearPoll($course->id);
        } elseif ($action === 'vote_poll') {
            $optionIndex = (int)$request->input('option_index', 0);
            \App\Services\LmsMeetingSyncService::votePoll($course->id, $userId, $optionIndex);
        }

        // Handle Q&A Moderation dari guru
        if ($action === 'update_qa_status') {
            $questionId = (string)$request->input('question_id', '');
            $status = (string)$request->input('status', 'pending');
            if ($questionId !== '') {
                \App\Services\LmsMeetingSyncService::updateQuestionStatus($course->id, $questionId, $status);
            }
        } elseif ($action === 'upvote_qa') {
            $questionId = (string)$request->input('question_id', '');
            if ($questionId !== '') {
                \App\Services\LmsMeetingSyncService::upvoteQuestion($course->id, $questionId, $userId);
            }
        }

        // Handle Kuis Live Kahoot-style (Fase 4)
        if ($action === 'start_live_quiz') {
            $quizTitle = (string)$request->input('title', 'Kuis Interaktif KBM');
            $timeLimit = (int)$request->input('time_limit', 20);
            $cleanQuestions = [];

            if ($request->filled('quiz_id')) {
                $quizModel = \App\Models\LmsQuiz::with(['questions' => fn($q) => $q->orderBy('order_number')])->find($request->input('quiz_id'));
                if ($quizModel) {
                    $quizTitle = $quizModel->title;
                    foreach ($quizModel->questions as $q) {
                        $rawOpts = $q->options;
                        $options = [];
                        $correctIndex = 0;

                        if (is_array($rawOpts)) {
                            foreach ($rawOpts as $idx => $opt) {
                                if (is_array($opt)) {
                                    $key = strtoupper(trim((string)($opt['key'] ?? '')));
                                    $txt = (string)($opt['text'] ?? ($opt['label'] ?? ''));
                                    $options[] = $txt;
                                    if ($key === strtoupper(trim((string)$q->correct_answer)) || (string)$idx === (string)$q->correct_answer) {
                                        $correctIndex = $idx;
                                    }
                                } else {
                                    $options[] = (string)$opt;
                                    if ((string)$idx === (string)$q->correct_answer || (string)$opt === (string)$q->correct_answer) {
                                        $correctIndex = $idx;
                                    }
                                }
                            }
                        }

                        if (empty($options) && $q->question_type === 'true_false') {
                            $options = ['Benar', 'Salah'];
                            $correctIndex = $q->isTrueFalseBenar() ? 0 : 1;
                        }

                        if (!empty($options)) {
                            $cleanQuestions[] = [
                                'question'       => strip_tags($q->question),
                                'options'        => array_values($options),
                                'correct_answer' => $correctIndex,
                                'time_limit'     => $timeLimit,
                                'explanation'    => strip_tags((string)($q->explanation ?? '')),
                            ];
                        }
                    }
                }
            }

            if (empty($cleanQuestions) && $request->has('questions')) {
                $inputQuestions = (array)$request->input('questions', []);
                foreach ($inputQuestions as $iq) {
                    $text = trim((string)($iq['question'] ?? ''));
                    $opts = array_values(array_filter(array_map('trim', (array)($iq['options'] ?? []))));
                    if ($text !== '' && count($opts) >= 2) {
                        $cleanQuestions[] = [
                            'question'       => $text,
                            'options'        => $opts,
                            'correct_answer' => (int)($iq['correct_answer'] ?? 0),
                            'time_limit'     => (int)($iq['time_limit'] ?? $timeLimit),
                            'explanation'    => trim((string)($iq['explanation'] ?? '')),
                        ];
                    }
                }
            }

            \App\Services\LmsMeetingSyncService::startQuiz($course->id, $quizTitle, $cleanQuestions);
            \App\Services\LmsMeetingSyncService::startQuestion($course->id, 0);
        } elseif ($action === 'next_quiz_question') {
            $nextIndex = (int)$request->input('question_index', 0);
            \App\Services\LmsMeetingSyncService::startQuestion($course->id, $nextIndex);
        } elseif ($action === 'show_quiz_scoreboard') {
            \App\Services\LmsMeetingSyncService::showQuizScoreboard($course->id);
        } elseif ($action === 'end_live_quiz') {
            \App\Services\LmsMeetingSyncService::endQuiz($course->id);
        } elseif ($action === 'clear_live_quiz') {
            \App\Services\LmsMeetingSyncService::clearQuiz($course->id);
        }

        $state = \App\Services\LmsMeetingSyncService::getState($course->id, $userId);

        return response()->json($state);
    }

    /**
     * Laporan kehadiran meeting per course
     */
    public function attendanceReport(LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }
        $teacher->load('school');

        $sessions = LmsMeetingSession::where('course_id', $course->id)
            ->with(['attendances.student.user', 'startedBy'])
            ->orderByDesc('started_at')
            ->paginate(10);

        return view('guru.lms.attendance-report', compact('teacher', 'course', 'sessions'));
    }

    /**
     * Cetak Berita Acara & Rekapitulasi Pelaksanaan KBM Virtual PembdaTEMU
     */
    public function printSessionReport(LmsCourse $course, LmsMeetingSession $session)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            abort(403);
        }

        if ($session->course_id !== $course->id) {
            abort(404);
        }

        $session->load([
            'attendances.student.user',
            'startedBy',
        ]);

        $course->loadMissing(['school', 'subject', 'classroom', 'classes.classroom', 'modules.materials']);

        // Data unit sekolah & Kepala Sekolah
        $school = $course->school;
        $principal = null;
        if ($school) {
            $principal = $school->principal;
        }

        // Hitung total siswa terdaftar di course
        $enrolledStudentsCount = $course->enrolled_students_count ?? 0;
        if ($enrolledStudentsCount === 0) {
            $enrolledStudentsCount = \App\Models\LmsEnrollment::whereIn('lms_class_id', $course->lmsClasses()->pluck('id'))
                ->whereIn('status', ['enrolled', 'in_progress', 'completed'])
                ->distinct('student_id')
                ->count('student_id');
        }

        $attendedCount = $session->attendances->count();
        $attendanceRate = $enrolledStudentsCount > 0 ? round(($attendedCount / $enrolledStudentsCount) * 100, 1) : 100;

        return view('guru.lms.meeting-print', compact(
            'teacher',
            'course',
            'session',
            'school',
            'principal',
            'enrolledStudentsCount',
            'attendedCount',
            'attendanceRate'
        ));
    }

    /**
     * Upload gambar dari WYSIWYG Rich Text Editor (Quill.js) materi LMS
     */
    public function uploadEditorImage(Request $request)
    {
        $teacher = $this->getTeacher();
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp,svg|max:5120',
        ], [
            'image.required' => 'File gambar wajib diunggah.',
            'image.image'    => 'File harus berupa gambar.',
            'image.max'      => 'Ukuran gambar maksimal 5 MB.',
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('lms/editor', 'public');
            $url = asset('storage/' . $path);

            return response()->json([
                'success' => true,
                'url'     => $url,
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Gagal mengunggah gambar.'], 400);
    }

    /**
     * Simpan rekaman video PembdaTEMU langsung sebagai Materi Pembelajaran LMS
     */
    public function saveMeetingRecording(Request $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'video_file'  => 'required|file|max:524288', // Max 512MB
            'title'       => 'required|string|max:255',
            'module_id'   => 'nullable',
            'description' => 'nullable|string',
        ], [
            'video_file.required' => 'File rekaman video wajib dikirim.',
            'video_file.max'      => 'Ukuran rekaman video maksimal 512 MB.',
            'title.required'      => 'Judul materi rekaman wajib diisi.',
        ]);

        $moduleId = $request->input('module_id');
        // Jika modul tidak dipilih atau invalid, pilih modul pertama atau buat modul baru
        if (!$moduleId || !\App\Models\LmsModule::where('id', $moduleId)->where('course_id', $course->id)->exists()) {
            $firstModule = $course->modules()->orderBy('order_number')->first();
            if (!$firstModule) {
                $firstModule = $course->modules()->create([
                    'title'        => 'Rekaman Pembelajaran Tatap Muka (PembdaTEMU)',
                    'description'  => 'Kumpulan arsip video rekaman KBM tatap muka virtual.',
                    'order_number' => 1,
                    'is_published' => true,
                ]);
            }
            $moduleId = $firstModule->id;
        }

        $path = $request->file('video_file')->store('lms/recordings', 'public');
        $fileSize = $request->file('video_file')->getSize();

        $maxOrder = $course->materials()->where('module_id', $moduleId)->max('order_number') ?? 0;

        $material = $course->materials()->create([
            'module_id'     => $moduleId,
            'title'         => $request->input('title'),
            'content'       => $request->input('description') ?: 'Rekaman sesi pembelajaran virtual PembdaTEMU yang dapat dipelajari kembali secara mandiri.',
            'material_type' => 'video',
            'file_path'     => $path,
            'file_url'      => asset('storage/' . $path),
            'file_size'     => $fileSize,
            'order_number'  => $maxOrder + 1,
            'is_published'  => true,
        ]);

        return response()->json([
            'success'  => true,
            'message'  => 'Rekaman berhasil disimpan dan otomatis diterbitkan sebagai Materi Pembelajaran Siswa!',
            'material' => [
                'id'       => $material->id,
                'title'    => $material->title,
                'file_url' => $material->file_url,
            ],
        ]);
    }

    /**
     * Generate AI Remedial & Enrichment Material from Course Analytics.
     */
    public function generateRemedialAi(Request $request, LmsCourse $course)
    {
        $teacher = $this->getTeacher();
        if (!$teacher || !$this->authorizeAccess($course, $teacher)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'topic'            => 'nullable|string|max:255',
            'at_risk_count'    => 'nullable|integer|min:0',
            'save_as_material' => 'nullable|boolean',
        ]);

        $subjectName = $course->subject->subject_name ?? $course->subject->name ?? $course->name;
        $focusTopic = trim((string) ($validated['topic'] ?? '')) ?: ('Materi Inti ' . $course->name);
        $atRiskCount = (int) ($validated['at_risk_count'] ?? 0);

        $prompt = "Anda adalah Asisten Pedagogis PembdaHUB. Buatkan Paket Materi & Latihan Remedial yang sangat jelas, ramah, dan mudah dipahami siswa.\n"
            . "Mata Pelajaran: {$subjectName}\n"
            . "Course: {$course->name}\n"
            . "Topik Fokus Remedial: {$focusTopic}\n"
            . "Jumlah Siswa Perlu Pendampingan: {$atRiskCount} siswa\n\n"
            . "Format keluaran HARUS HTML rapi (gunakan <h2>, <h3>, <p>, <ul>, <ol>, <li>, <strong>, <blockquote>) TANPA tag <html>/<body>:\n"
            . "1. <h2>🎯 Ringkasan Konsep Kunci (Versi Sederhana)</h2>\n"
            . "2. <h2>⚠️ Kesalahan Umum yang Sering Terjadi</h2>\n"
            . "3. <h2>📝 3 Soal Latihan Remedial Bertahap + Kunci Pembahasan</h2>\n"
            . "Gunakan Bahasa Indonesia yang jelas dan memotivasi siswa.";

        try {
            $gemini = app(\App\Services\GeminiService::class);
            $htmlContent = trim($gemini->generateText($prompt));
            foreach (['```html', '```'] as $fence) {
                if (str_starts_with($htmlContent, $fence)) {
                    $htmlContent = substr($htmlContent, strlen($fence));
                }
            }
            if (str_ends_with($htmlContent, '```')) {
                $htmlContent = substr($htmlContent, 0, -3);
            }
            $htmlContent = trim($htmlContent);

            $savedMaterialId = null;
            if (!empty($validated['save_as_material'])) {
                $firstModule = $course->modules()->orderBy('sequence')->first();
                $maxOrder = $course->materials()->where('module_id', $firstModule?->id)->max('order_number') ?? 0;
                $material = $course->materials()->create([
                    'module_id'     => $firstModule?->id,
                    'title'         => 'Materi Remedial AI: ' . \Illuminate\Support\Str::limit($focusTopic, 80),
                    'content'       => $htmlContent,
                    'material_type' => 'text',
                    'order_number'  => $maxOrder + 1,
                    'is_published'  => false,
                ]);
                $savedMaterialId = $material->id;
            }

            return response()->json([
                'success'     => true,
                'html'        => $htmlContent,
                'material_id' => $savedMaterialId,
                'message'     => $savedMaterialId
                    ? 'Materi Remedial AI berhasil dibuat dan disimpan sebagai Draft di LMS!'
                    : 'Materi Remedial AI berhasil dibuat!',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghasilkan materi remedial AI: ' . $e->getMessage(),
            ], 500);
        }
    }
}

