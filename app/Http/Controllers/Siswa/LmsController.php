<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsAssignment;
use App\Models\LmsSubmission;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizAnswer;
use App\Models\LmsDiscussion;
use App\Models\LmsDiscussionReply;
use App\Models\LmsMaterialProgress;
use App\Models\LmsMaterial;
use App\Models\LmsModule;
use App\Models\LmsMeetingSession;
use App\Models\LmsMeetingAttendance;
use App\Models\ReputationLog;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LmsController extends Controller
{
    private function getStudent(): ?Student
    {
        return Student::where('user_id', Auth::id())->first();
    }

    /**
     * List enrolled courses with progress
     */
    public function index()
    {
        if (request('switch_mode') === 'desktop') {
            session(['prefer_desktop' => true]);
            cookie()->queue('prefer_desktop', '1', 60 * 24 * 365);
            cookie()->queue(cookie()->forget('app_mode'));
        }

        $student = $this->getStudent();
        if (!$student) {
            return redirect()->route('siswa.dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        // Auto-sync LMS enrollment siswa untuk rombel aktifnya
        app(\App\Services\LmsEnrollmentService::class)->syncStudentEnrollments($student);

        // Auto-record presensi PJJ bila siswa aktif membuka LMS (SE Yayasan Butir 3)
        \App\Services\PjjEmergencyService::autoRecordLmsAttendance($student, 'portal_lms');

        $enrollments = LmsEnrollment::where('student_id', $student->id)
            ->whereIn('status', ['enrolled', 'in_progress'])
            ->whereHas('lmsClass.course', function($q) use ($student) {
                if ($student->school_id) {
                    $q->where(function($sq) use ($student) {
                        $sq->where('school_id', $student->school_id)
                           ->orWhereNull('school_id');
                    });
                }
            })
            ->with(['lmsClass.course' => fn($q) => $q->with(['subject', 'teacher.user', 'modules' => fn($mq) => $mq->orderBy('sequence')])
                ->withCount(['modules', 'materials', 'assignments', 'quizzes', 'discussions']),
                    'lmsClass.classroom'])
            ->get();

        $courses = $enrollments->map(fn($e) => $e->lmsClass->course)->filter()->unique('id');

        // Calculate progress per course (Materi + Tugas + Kuis = 100%)
        $progressService = app(\App\Services\LmsProgressService::class);
        $courseProgressDetails = $progressService->getMultipleCoursesProgressDetailsForStudent($courses, $student->id);
        $courseProgress = [];
        foreach ($courses as $course) {
            $courseProgress[$course->id] = $courseProgressDetails[$course->id]['overall'] ?? 0;
        }

        // Calculate upcoming deadlines (Assignments & Quizzes in next 7 days)
        $courseIds = $courses->pluck('id');
        $now = \Carbon\Carbon::now();
        $next7Days = \Carbon\Carbon::now()->addDays(7);

        $upcomingAssignments = LmsAssignment::whereIn('course_id', $courseIds)
            ->where('is_published', true)
            ->whereBetween('deadline', [$now, $next7Days])
            ->with(['course.subject'])
            ->orderBy('deadline')
            ->get();

        $upcomingQuizzes = LmsQuiz::whereIn('course_id', $courseIds)
            ->where('is_published', true)
            ->whereBetween('created_at', [$now->subDays(7), $next7Days])
            ->with(['course.subject'])
            ->orderByDesc('created_at')
            ->get();

        $leaderboard = \App\Models\Reputation::with(['user.student'])
            ->orderByDesc('total_points')
            ->limit(5)
            ->get();

        return view('siswa.lms.index', compact('student', 'courses', 'courseProgress', 'courseProgressDetails', 'upcomingAssignments', 'upcomingQuizzes', 'leaderboard'));
    }

    /**
     * Jump directly to LMS Course/Module matching a specific schedule
     */
    public function jumpSchedule(\App\Models\Schedule $schedule)
    {
        $student = $this->getStudent();
        if (!$student) {
            return redirect()->route('siswa.dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        $schedule->load(['subject', 'teacher', 'classroom']);

        // 1. Get current active classroom of the student
        $classroom = $student->currentClassroom()->first();
        $classroomId = $classroom?->id ?? $schedule->classroom_id;

        $course = null;

        // a) Course specifically assigned to student classroom with same subject and teacher
        if ($classroomId) {
            $course = LmsCourse::where(function($q) use ($classroomId) {
                    $q->where('classroom_id', $classroomId)
                      ->orWhereHas('lmsClasses', fn($lq) => $lq->where('classroom_id', $classroomId));
                })
                ->where('subject_id', $schedule->subject_id)
                ->when($schedule->teacher_id, fn($q) => $q->where('teacher_id', $schedule->teacher_id))
                ->when($student->school_id, function($q) use ($student) {
                    $q->where(function($sq) use ($student) {
                        $sq->where('school_id', $student->school_id)
                           ->orWhereNull('school_id')
                           ->orWhere('school_id', 4);
                    });
                })
                ->where('is_active', true)
                ->first();
        }

        // b) Course specifically assigned to student classroom with same subject
        if (!$course && $classroomId) {
            $course = LmsCourse::where(function($q) use ($classroomId) {
                    $q->where('classroom_id', $classroomId)
                      ->orWhereHas('lmsClasses', fn($lq) => $lq->where('classroom_id', $classroomId));
                })
                ->where('subject_id', $schedule->subject_id)
                ->when($student->school_id, function($q) use ($student) {
                    $q->where(function($sq) use ($student) {
                        $sq->where('school_id', $student->school_id)
                           ->orWhereNull('school_id')
                           ->orWhere('school_id', 4);
                    });
                })
                ->where('is_active', true)
                ->first();
        }

        // c) Course in same school matching subject & teacher
        if (!$course) {
            $course = LmsCourse::where('subject_id', $schedule->subject_id)
                ->when($schedule->teacher_id, fn($q) => $q->where('teacher_id', $schedule->teacher_id))
                ->when($student->school_id, function($q) use ($student) {
                    $q->where(function($sq) use ($student) {
                        $sq->where('school_id', $student->school_id)
                           ->orWhereNull('school_id')
                           ->orWhere('school_id', 4);
                    });
                })
                ->where('is_active', true)
                ->first();
        }

        // d) Course in same school matching subject
        if (!$course) {
            $course = LmsCourse::where('subject_id', $schedule->subject_id)
                ->when($student->school_id, function($q) use ($student) {
                    $q->where(function($sq) use ($student) {
                        $sq->where('school_id', $student->school_id)
                           ->orWhereNull('school_id')
                           ->orWhere('school_id', 4);
                    });
                })
                ->where('is_active', true)
                ->first();
        }

        if ($course) {
            // Auto-enroll student & ensure classroom is linked to course
            if ($classroomId) {
                $lmsClass = \App\Models\LmsClass::firstOrCreate([
                    'course_id' => $course->id,
                    'classroom_id' => $classroomId,
                ], [
                    'school_id' => $course->school_id ?? $student->school_id,
                    'status' => 'active',
                ]);

                \App\Models\LmsEnrollment::firstOrCreate([
                    'lms_class_id' => $lmsClass->id,
                    'student_id' => $student->id,
                ], [
                    'status' => 'enrolled',
                    'enrolled_at' => now(),
                ]);
            }

            return redirect()->route('siswa.lms.show', $course->id);
        }

        $mapelName = $schedule->subject->subject_name ?? ($schedule->subject->name ?? 'ini');
        return redirect()->route('siswa.lms.index')->with('info', "Modul LMS untuk mata pelajaran {$mapelName} sedang dipersiapkan oleh guru pengampu.");
    }

    /**
     * Show course detail - materials, assignments, quizzes, announcements, discussions
     */
    public function show(LmsCourse $course)
    {
        if (request('switch_mode') === 'desktop') {
            session(['prefer_desktop' => true]);
            cookie()->queue('prefer_desktop', '1', 60 * 24 * 365);
            cookie()->queue(cookie()->forget('app_mode'));
        }

        $student = $this->getStudent();
        if (!$student) {
            return redirect()->route('siswa.dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        // Cek otorisasi sekolah
        if ($course->school_id && $student->school_id && $course->school_id != $student->school_id && $course->school_id != 4) {
            return redirect()->route('siswa.lms.index')->with('error', 'Anda tidak memiliki akses ke course sekolah lain.');
        }

        // Auto-sync enrollment jika siswa berada di rombel course ini
        app(\App\Services\LmsEnrollmentService::class)->syncStudentEnrollments($student);

        // Auto-record presensi PJJ bila siswa aktif membuka materi course
        \App\Services\PjjEmergencyService::autoRecordLmsAttendance($student, 'course_' . $course->id);

        if (!$this->isEnrolled($student, $course)) {
            abort(403, 'Anda tidak terdaftar di course ini.');
        }

        $course->load([
            'subject', 'teacher.user',
            'materials' => fn($q) => $q->where('is_published', true)->orderBy('order_number'),
            'modules' => fn($q) => $q->where('is_active', true)->orderBy('sequence')->with([
                'materials' => fn($mq) => $mq->where('is_published', true)->orderBy('order_number'),
                'games' => fn($gq) => $gq->where('is_published', true)->orderBy('created_at')
            ]),
            'assignments' => fn($q) => $q->where('is_published', true)->orderByDesc('deadline'),
            'quizzes' => fn($q) => $q->where('is_published', true)->orderByDesc('created_at'),
            'announcements' => fn($q) => $q->where('is_published', true)->with('author')->orderByDesc('is_pinned')->orderByDesc('published_at')->limit(10),
        ]);

        // Get student's submissions for this course's assignments
        $submissionMap = LmsSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $course->assignments->pluck('id'))
            ->get()
            ->keyBy('assignment_id');

        // Map student groups and group submissions for group assignments
        $studentGroupMap = [];
        foreach ($course->assignments as $assignment) {
            if ($assignment->isGroupAssignment()) {
                $group = $assignment->getStudentGroup($student->id);
                if ($group) {
                    $studentGroupMap[$assignment->id] = $group;
                    // Ambil submission kelompok jika ada
                    $groupSub = LmsSubmission::where('assignment_id', $assignment->id)
                        ->where('group_id', $group->id)
                        ->with('student.user')
                        ->first();
                    if ($groupSub) {
                        $submissionMap[$assignment->id] = $groupSub;
                    }
                }
            }
        }

        // Get student's quiz attempts
        $attemptMap = LmsQuizAttempt::where('student_id', $student->id)
            ->whereIn('quiz_id', $course->quizzes->pluck('id'))
            ->get()
            ->groupBy('quiz_id');

        // Get student's game attempts
        $gameAttemptMap = \App\Models\LmsGameAttempt::where('student_id', $student->id)
            ->whereIn('game_id', $course->modules->flatMap->games->pluck('id'))
            ->get()
            ->keyBy('game_id');

        // Get material progress
        $materialProgressMap = LmsMaterialProgress::where('student_id', $student->id)
            ->whereIn('material_id', $course->materials->pluck('id'))
            ->get()
            ->keyBy('material_id');

        // Completed material IDs for sequential lock checks
        $completedMaterialIds = LmsMaterialProgress::where('student_id', $student->id)
            ->where('status', 'completed')
            ->pluck('material_id')
            ->toArray();

        // Course overall progress (Materi + Tugas + Kuis = 100%)
        $progressBreakdown = app(\App\Services\LmsProgressService::class)->getDetailedCourseProgress($course, $student->id);
        $courseProgress = $progressBreakdown['overall'] ?? 0;

        // Discussion count
        $discussionCount = $course->discussions()->count();

        // Get student's reactions
        $reactionsMap = \App\Models\LmsMaterialReaction::where('student_id', $student->id)
            ->whereIn('material_id', $course->materials->pluck('id'))
            ->get()
            ->keyBy('material_id');

        // Ambil materi tanpa modul (unassigned materials)
        $unassignedMaterials = $course->materials()
            ->where(function($q) {
                $q->whereNull('module_id')
                  ->orWhereDoesntHave('module');
            })
            ->orderBy('order_number')
            ->get();

        $mySimProjects = \App\Models\SimProject::where('user_id', Auth::id())
            ->orderByDesc('updated_at')
            ->get(['id', 'title', 'board_type', 'share_token', 'updated_at']);

        $aiQuotaInfo = app(\App\Services\AiStudentAssistantService::class)->getUsageInfo($student->id);

        return view('siswa.lms.show', compact(
            'student', 'course', 'submissionMap', 'studentGroupMap', 'attemptMap', 'gameAttemptMap',
            'materialProgressMap', 'courseProgress', 'progressBreakdown', 'discussionCount',
            'reactionsMap', 'completedMaterialIds', 'unassignedMaterials', 'mySimProjects', 'aiQuotaInfo'
        ));
    }

    /**
     * Focus Reader Material Player View
     */
    public function playerMaterial(LmsMaterial $material)
    {
        $student = $this->getStudent();
        if (!$student) {
            abort(403, 'Data siswa tidak ditemukan.');
        }

        $course = $material->course;
        if (!$course || !$this->isEnrolled($student, $course)) {
            abort(403, 'Anda tidak terdaftar di course ini.');
        }

        // Lock check
        if ($this->isMaterialLocked($material, $student)) {
            return redirect()->route('siswa.lms.show', $course->id)
                ->with('error', 'Materi ini masih terkunci. Selesaikan materi sebelumnya terlebih dahulu.');
        }

        // Auto mark as in_progress if not set (with race condition safety)
        try {
            LmsMaterialProgress::firstOrCreate(
                ['student_id' => $student->id, 'material_id' => $material->id],
                ['status' => 'in_progress', 'first_viewed_at' => now(), 'created_at' => now()]
            );
        } catch (\Throwable $e) {
            // Already created concurrently by tracking ping
        }

        $note = \App\Models\LmsMaterialNote::where('student_id', $student->id)
            ->where('material_id', $material->id)
            ->first();

        // Load course modules and materials for sidebar navigation
        $course->load([
            'subject', 'teacher.user',
            'modules' => fn($q) => $q->where('is_active', true)->orderBy('sequence')->with([
                'materials' => fn($mq) => $mq->where('is_published', true)->orderBy('order_number')
            ])
        ]);

        $completedMaterialIds = LmsMaterialProgress::where('student_id', $student->id)
            ->where('status', 'completed')
            ->pluck('material_id')
            ->toArray();

        $aiQuotaInfo = app(\App\Services\AiStudentAssistantService::class)->getUsageInfo($student->id);

        return view('siswa.lms.material_player', compact('student', 'course', 'material', 'note', 'completedMaterialIds', 'aiQuotaInfo'));
    }

    /**
     * AJAX Save Student Note for Material
     */
    public function saveNote(Request $request, LmsMaterial $material)
    {
        $student = $this->getStudent();
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Siswa tidak ditemukan.'], 403);
        }

        $request->validate([
            'notes' => 'nullable|string',
        ]);

        $note = \App\Models\LmsMaterialNote::updateOrCreate(
            ['student_id' => $student->id, 'material_id' => $material->id],
            ['notes' => $request->input('notes')]
        );

        return response()->json(['success' => true, 'message' => 'Catatan berhasil disimpan.', 'data' => $note]);
    }

    /**
     * Check if material is locked for sequential learning
     */
    private function isMaterialLocked(LmsMaterial $material, Student $student): bool
    {
        $course = $material->course;
        $module = $material->module;

        $isSequential = ($course && $course->is_sequential) || ($module && $module->is_sequential) || $material->prerequisite_material_id;
        if (!$isSequential) {
            return false;
        }

        // Check prerequisite material
        if ($material->prerequisite_material_id) {
            $prereqCompleted = LmsMaterialProgress::where('student_id', $student->id)
                ->where('material_id', $material->prerequisite_material_id)
                ->where('status', 'completed')
                ->exists();
            if (!$prereqCompleted) {
                return true;
            }
        }

        // Check previous material in course order
        $previousMaterial = LmsMaterial::where('course_id', $material->course_id)
            ->where('is_published', true)
            ->where('id', '!=', $material->id)
            ->where('order_number', '<', $material->order_number)
            ->orderByDesc('order_number')
            ->first();

        if ($previousMaterial) {
            $prevCompleted = LmsMaterialProgress::where('student_id', $student->id)
                ->where('material_id', $previousMaterial->id)
                ->where('status', 'completed')
                ->exists();
            if (!$prevCompleted) {
                return true;
            }
        }

        return false;
    }

    /**
     * Track material view / completion
     */
    public function trackMaterial(Request $request, $materialId)
    {
        $student = $this->getStudent();
        if (!$student) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $material = LmsMaterial::find($materialId);
        if (!$material) {
            return response()->json(['error' => 'Material not found'], 404);
        }

        $course = $material->course;
        if (!$course || !$this->isEnrolled($student, $course)) {
            return response()->json(['error' => 'Not enrolled in this course'], 403);
        }

        $request->validate([
            'status' => 'required|in:viewed,in_progress,completed',
            'time_spent' => 'nullable|integer|min:0',
        ]);

        try {
            $progress = LmsMaterialProgress::firstOrCreate(
                ['material_id' => $materialId, 'student_id' => $student->id],
                [
                    // Jika langsung 'completed', buat sebagai in_progress dulu agar markCompleted() memberi poin sekali.
                    'status' => $request->status === 'completed' ? 'in_progress' : $request->status,
                    'first_viewed_at' => now(),
                    'progress_percent' => $request->status === 'in_progress' ? 50 : 10,
                ]
            );

            if ($request->status === 'completed') {
                $progress->markCompleted();
            } elseif ($progress->status === 'completed' || ($progress->status === 'in_progress' && $request->status === 'viewed')) {
                // Jangan menurunkan status (completed/in_progress) akibat request lama atau terlambat.
            } else {
                $progress->update([
                    'status' => $request->status,
                    'first_viewed_at' => $progress->first_viewed_at ?? now(),
                    'progress_percent' => $request->status === 'in_progress' ? 50 : 10,
                ]);
            }
        } catch (\Throwable $e) {
            $progress = LmsMaterialProgress::where('material_id', $materialId)
                ->where('student_id', $student->id)
                ->first();

            if ($progress) {
                if ($request->status === 'completed') {
                    $progress->markCompleted();
                } else {
                    $progress->update([
                        'status' => $request->status,
                        'progress_percent' => $request->status === 'in_progress' ? 50 : 10,
                    ]);
                }
            }
        }

        if ($request->time_spent) {
            // Batasi per request (maks 10 menit) agar waktu belajar tidak bisa digelembungkan.
            $progress->increment('time_spent_seconds', min((int) $request->time_spent, 600));
        }

        if ($request->expectsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
            return response()->json(['success' => true, 'progress' => $progress]);
        }

        // Standard web form submission redirect logic
        $currentMaterialId = (int) $material->id;
        $moduleId = $material->module_id;
        $courseId = $material->course_id;

        // 1. Find next material in current module
        $nextMaterial = null;
        if ($moduleId) {
            $nextMaterial = LmsMaterial::where('module_id', $moduleId)
                ->where('id', '>', $currentMaterialId)
                ->orderBy('order_number', 'asc')
                ->orderBy('id', 'asc')
                ->first();
        }

        // 2. If not found in current module, check next module's first material
        if (!$nextMaterial && $courseId) {
            $currentModuleSeq = $material->module->sequence ?? 0;
            $nextModule = LmsModule::where('course_id', $courseId)
                ->where(function($q) use ($moduleId, $currentModuleSeq) {
                    if ($currentModuleSeq > 0) {
                        $q->where('sequence', '>', $currentModuleSeq);
                    }
                    if ($moduleId) {
                        $q->orWhere('id', '>', $moduleId);
                    }
                })
                ->orderBy('sequence', 'asc')
                ->orderBy('id', 'asc')
                ->first();

            if ($nextModule) {
                $nextMaterial = $nextModule->materials()
                    ->orderBy('order_number', 'asc')
                    ->orderBy('id', 'asc')
                    ->first();
            }
        }

        // 3. Fallback: next material in course by ID
        if (!$nextMaterial && $courseId) {
            $nextMaterial = LmsMaterial::where('course_id', $courseId)
                ->where('id', '>', $currentMaterialId)
                ->orderBy('id', 'asc')
                ->first();
        }

        if ($nextMaterial) {
            return redirect()->route('siswa.lms.materials.player', $nextMaterial->id)
                ->with('success', 'Materi berhasil diselesaikan! Melanjutkan ke materi berikutnya (+50 EXP)');
        }

        return redirect()->route('siswa.lms.show', $courseId)
            ->with('success', 'Selamat! Anda telah menyelesaikan seluruh materi pada kelas ini! (+50 EXP)');
    }

    /**
     * Submit reaction to material
     */
    public function reactMaterial(Request $request, $materialId)
    {
        $student = $this->getStudent();
        if (!$student) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $material = LmsMaterial::find($materialId);
        if (!$material) {
            return response()->json(['error' => 'Material not found'], 404);
        }

        $request->validate([
            'reaction_type' => 'required|in:like,confused,insightful',
        ]);

        $reaction = \App\Models\LmsMaterialReaction::updateOrCreate(
            ['material_id' => $materialId, 'student_id' => $student->id],
            ['reaction_type' => $request->reaction_type]
        );

        return response()->json(['success' => true, 'reaction' => $reaction]);
    }

    /**
     * Submit assignment (with resubmission support)
     */
    public function submitAssignment(Request $request, LmsAssignment $assignment)
    {
        $student = $this->getStudent();
        $course = $assignment->course;
        if (!$student || !$this->isEnrolled($student, $course)) {
            abort(403);
        }

        // If this is a group assignment, verify student's group
        $group = null;
        if ($assignment->isGroupAssignment()) {
            $group = $assignment->getStudentGroup($student->id);

            if (!$group) {
                return redirect()->back()->with('error', 'Anda belum tergabung dalam kelompok untuk tugas ini. Hubungi guru Anda.');
            }

            if (!$group->isLeader($student->id)) {
                return redirect()->back()->with('error', 'Hanya ketua kelompok yang dapat mengumpulkan tugas kelompok ini.');
            }
        }

        // Check if resubmission
        $existing = ($assignment->isGroupAssignment() && $group)
            ? LmsSubmission::where('assignment_id', $assignment->id)->where('group_id', $group->id)->first()
            : LmsSubmission::where('assignment_id', $assignment->id)->where('student_id', $student->id)->first();

        if ($existing && $existing->status !== 'draft') {
            if (!$assignment->allow_resubmit) {
                return redirect()->back()->with('error', 'Tugas ini tidak mengizinkan pengumpulan ulang.');
            }
            if ($existing->attempt_number >= ($assignment->max_resubmissions + 1)) {
                return redirect()->back()->with('error', 'Batas pengumpulan ulang sudah tercapai.');
            }
        }

        $allowedExts = $assignment->allowedExtensions();
        $allowedLabel = $assignment->allowedFormatsLabel();

        // Foto kamera berformat JPG: hanya boleh jika gambar diizinkan untuk tugas ini
        if ($request->filled('camera_photos') && !in_array('jpg', $allowedExts)) {
            return redirect()->back()->with('error', 'Foto kamera tidak diizinkan untuk tugas ini. Format yang diterima: ' . $allowedLabel . '.')->withInput();
        }
        $uploadedPaths = [];
        $totalSize = 0;

        $getExt = function ($file) use ($allowedExts) {
            $ext = strtolower($file->getClientOriginalExtension());
            if (empty($ext)) {
                $mime = strtolower($file->getClientMimeType());
                if (str_contains($mime, 'pdf')) $ext = 'pdf';
                elseif (str_contains($mime, 'jpeg') || str_contains($mime, 'jpg')) $ext = 'jpg';
                elseif (str_contains($mime, 'png')) $ext = 'png';
                elseif (str_contains($mime, 'webp')) $ext = 'webp';
                elseif (str_contains($mime, 'word') || str_contains($mime, 'document')) $ext = 'docx';
                elseif (str_contains($mime, 'image')) $ext = 'jpg';
            }
            return $ext;
        };

        // 1. Process single 'file' if sent
        if ($request->hasFile('file')) {
            $f = $request->file('file');
            $ext = $getExt($f);
            if (empty($ext) || !in_array($ext, $allowedExts)) {
                return redirect()->back()->with('error', 'Gagal mengumpulkan tugas: Format berkas .' . ($ext ?: 'tidak diketahui') . ' tidak diizinkan untuk tugas ini. Format yang diterima: ' . $allowedLabel . '.')->withInput();
            }
            try {
                $path = $f->store('lms/submissions', 'public');
                $uploadedPaths[] = $path;
                $totalSize += $f->getSize();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('LMS assignment file upload failed: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Gagal mengunggah berkas jawaban. Pastikan ukuran file tidak melebihi 15MB dan jaringan Anda stabil.')->withInput();
            }
        }

        // 2. Process multiple 'files' array if sent
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $f) {
                if (!$f->isValid()) continue;
                $ext = $getExt($f);
                if (empty($ext) || !in_array($ext, $allowedExts)) {
                    return redirect()->back()->with('error', 'Gagal mengumpulkan tugas: Berkas (' . $f->getClientOriginalName() . ') berekstensi .' . ($ext ?: 'tidak diketahui') . ' tidak diizinkan. Format yang diterima: ' . $allowedLabel . '.')->withInput();
                }
                try {
                    $path = $f->store('lms/submissions', 'public');
                    $uploadedPaths[] = $path;
                    $totalSize += $f->getSize();
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('LMS assignment multi-file upload failed: ' . $e->getMessage());
                }
            }
        }

        // 3. Process 'camera_photos' array (Base64 data URLs)
        if ($request->filled('camera_photos') && is_array($request->input('camera_photos'))) {
            foreach ($request->input('camera_photos') as $idx => $base64Data) {
                if (empty($base64Data) || !str_contains($base64Data, ';base64,')) continue;
                try {
                    $parts = explode(';base64,', $base64Data);
                    $imageData = base64_decode($parts[1]);
                    $fileName = 'lms/submissions/cam_' . uniqid() . '_' . $idx . '.jpg';
                    \Illuminate\Support\Facades\Storage::disk('public')->put($fileName, $imageData);
                    $uploadedPaths[] = $fileName;
                    $totalSize += strlen($imageData);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('LMS camera photo save failed: ' . $e->getMessage());
                }
            }
        }

        $submissionText = trim((string) $request->input('submission_text', ''));
        if ($request->filled('simlab_project_id')) {
            $simProj = \App\Models\SimProject::where('id', $request->input('simlab_project_id'))
                ->where('user_id', Auth::id())
                ->first();
            if ($simProj) {
                $simUrl = route('simlab.editor', $simProj->share_token ?: $simProj->id);
                $simLine = "🔬 Proyek SimLab: {$simProj->title} ({$simProj->board_type}) — {$simUrl}";
                $submissionText = $submissionText !== '' ? ($submissionText . "\n\n" . $simLine) : $simLine;
            }
        }

        // Submission type enforcement
        $hasUploadedFile = count($uploadedPaths) > 0;
        $hasExistingFile = $existing && (!empty($existing->file_path) || !empty($existing->file_paths));
        $hasFile = $hasUploadedFile || $hasExistingFile;
        $hasText = $submissionText !== '';
        $aType = $assignment->assignment_type;

        if ($aType === 'file' && !$hasFile) {
            return redirect()->back()->with('error', 'Pengumpulan tugas ini wajib mengunggah berkas PDF atau foto lembar jawaban.');
        }

        if ($aType === 'text' && !$hasText) {
            return redirect()->back()->with('error', 'Pengumpulan tugas ini wajib mengisi teks jawaban. Silakan ketik jawaban Anda.');
        }

        if ($aType === 'link' && !$hasText) {
            return redirect()->back()->with('error', 'Pengumpulan tugas ini wajib memasukkan link URL/teks jawaban.');
        }

        if ($aType === 'file_text') {
            if (!$hasFile && !$hasText) {
                return redirect()->back()->with('error', 'Pengumpulan tugas ini wajib mengunggah berkas/foto dan mengisi teks jawaban.');
            }
            if (!$hasFile) {
                return redirect()->back()->with('error', 'Pengumpulan tugas ini wajib mengunggah berkas PDF atau foto lembar jawaban.');
            }
            if (!$hasText) {
                return redirect()->back()->with('error', 'Pengumpulan tugas ini wajib mengisi teks jawaban.');
            }
        }

        if (empty($aType) && !$hasFile && !$hasText) {
            return redirect()->back()->with('error', 'Silakan unggah berkas/foto atau ketik teks jawaban Anda sebelum mengirim.');
        }

        $finalPaths = $hasUploadedFile ? $uploadedPaths : ($existing ? $existing->file_list : []);
        $primaryPath = count($finalPaths) > 0 ? $finalPaths[0] : null;
        $primarySize = $hasUploadedFile ? $totalSize : ($existing ? $existing->file_size : null);

        $isLate = $assignment->deadline && now()->isAfter($assignment->deadline);
        $attemptNumber = $existing ? $existing->attempt_number + ($existing->status !== 'draft' ? 1 : 0) : 1;

        $lookup = ($assignment->isGroupAssignment() && $group)
            ? ['assignment_id' => $assignment->id, 'group_id' => $group->id]
            : ['assignment_id' => $assignment->id, 'student_id' => $student->id];

        $sub = LmsSubmission::updateOrCreate(
            $lookup,
            [
                'student_id' => $student->id,
                'group_id' => ($assignment->isGroupAssignment() && $group) ? $group->id : null,
                'submission_text' => $submissionText,
                'file_path' => $primaryPath,
                'file_paths' => $finalPaths,
                'file_size' => $primarySize,
                'status' => $isLate ? 'late' : 'submitted',
                'submitted_at' => now(),
                'score' => null, // Reset score on resubmit
                'feedback' => null,
                'graded_at' => null,
                'graded_by' => null,
                'attempt_number' => $attemptNumber,
            ]
        );

        // Reputation Points Gamification
        if ($student->user_id) {
            try {
                \App\Models\ReputationLog::log(
                    $student->user_id,
                    15,
                    'lms_assignment',
                    'Mengumpulkan Tugas LMS: ' . $assignment->title,
                    $sub
                );
            } catch (\Exception $e) {
                \Log::warning('LMS submission reputation log failed: ' . $e->getMessage());
            }
        }

        $msg = 'Tugas berhasil dikumpulkan';
        if ($attemptNumber > 1) $msg = 'Tugas berhasil dikumpulkan ulang (percobaan ke-' . $attemptNumber . ')';
        if ($isLate) $msg .= ' (terlambat)';

        return redirect()->route('siswa.lms.show', $course->id)
            ->with('success', $msg . '.');
    }

    /**
     * Start quiz attempt (with multi-attempt support)
     */
    public function startQuiz(LmsQuiz $quiz)
    {
        $student = $this->getStudent();
        $course = $quiz->course;
        if (!$student || !$this->isEnrolled($student, $course)) {
            abort(403);
        }

        if (!$quiz->isAvailable()) {
            return redirect()->route('siswa.lms.show', $course->id)
                ->with('error', 'Quiz ini belum tersedia.');
        }

        // Check if student can still attempt
        if (!$quiz->canAttempt($student->id)) {
            return redirect()->route('siswa.lms.show', $course->id)
                ->with('error', 'Anda sudah mencapai batas percobaan untuk quiz ini.');
        }

        // Get existing unfinished attempt or create new one
        $attempt = LmsQuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->whereNull('finished_at')
            ->first();

        if (!$attempt) {
            // Ambil seluruh ID butir soal yang tersedia di kuis (reorder() untuk menghapus default order_number)
            $allQuestionIds = $quiz->questions()->reorder()->pluck('id')->toArray();
            $selectedIds = $allQuestionIds;

            // Jika kuis menggunakan sampling acak (misal 20 butir dari 100 butir soal di bank kuis)
            if ($quiz->question_sample_count && $quiz->question_sample_count > 0 && $quiz->question_sample_count < count($allQuestionIds)) {
                shuffle($allQuestionIds);
                $selectedIds = array_slice($allQuestionIds, 0, $quiz->question_sample_count);
            } elseif ($quiz->shuffle_questions) {
                shuffle($allQuestionIds);
                $selectedIds = $allQuestionIds;
            }

            $attempt = LmsQuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $student->id,
                'question_ids' => $selectedIds,
                'started_at' => now(),
            ]);
        } elseif (empty($attempt->question_ids)) {
            // Resume pengerjaan kuis lama yang belum memiliki question_ids tersimpan
            $allQuestionIds = $quiz->questions()->reorder()->pluck('id')->toArray();
            $selectedIds = $allQuestionIds;

            if ($quiz->question_sample_count && $quiz->question_sample_count > 0 && $quiz->question_sample_count < count($allQuestionIds)) {
                shuffle($allQuestionIds);
                $selectedIds = array_slice($allQuestionIds, 0, $quiz->question_sample_count);
            } elseif ($quiz->shuffle_questions) {
                shuffle($allQuestionIds);
                $selectedIds = $allQuestionIds;
            }

            $attempt->update(['question_ids' => $selectedIds]);
        }

        // Ambil butir soal yang ditetapkan untuk percobaan kuis ini
        $questions = $attempt->getQuestions();

        // Hitung sisa durasi pengerjaan kuis berdasarkan started_at
        $elapsedSeconds = $attempt->started_at ? abs((int)now()->diffInSeconds($attempt->started_at)) : 0;
        $totalSeconds = $quiz->time_limit ? ($quiz->time_limit * 60) : null;
        $remainingSeconds = $totalSeconds !== null ? max(0, $totalSeconds - $elapsedSeconds) : null;

        // Get existing answers
        $answerMap = $attempt->answers()->get()->keyBy('question_id');

        $remainingAttempts = $quiz->getRemainingAttempts($student->id);

        return view('siswa.lms.quiz', compact('student', 'course', 'quiz', 'attempt', 'questions', 'answerMap', 'remainingAttempts', 'remainingSeconds'));
    }

    /**
     * Submit quiz answers
     */
    public function submitQuiz(Request $request, LmsQuizAttempt $attempt)
    {
        $student = $this->getStudent();
        if (!$student || $attempt->student_id !== $student->id) {
            abort(403);
        }

        // Klaim atomik: hanya satu request (klik ganda / dua tab) yang boleh memproses attempt ini.
        $claimed = LmsQuizAttempt::where('id', $attempt->id)
            ->whereNull('finished_at')
            ->update(['finished_at' => now()]);

        if ($claimed === 0) {
            return redirect()->route('siswa.lms.show', $attempt->quiz->course_id)
                ->with('error', 'Quiz sudah selesai dikerjakan.');
        }

        try {
            return $this->processQuizSubmission($request, $attempt, $student);
        } catch (\Throwable $e) {
            // Proses gagal: lepaskan klaim agar siswa bisa mengirim ulang jawabannya.
            LmsQuizAttempt::where('id', $attempt->id)->update(['finished_at' => null]);
            throw $e;
        }
    }

    private function processQuizSubmission(Request $request, LmsQuizAttempt $attempt, Student $student)
    {
        if ($attempt->finished_at) {
            return redirect()->route('siswa.lms.show', $attempt->quiz->course_id)
                ->with('error', 'Quiz sudah selesai dikerjakan.');
        }

        $quiz = $attempt->quiz;

        // Ambil butir soal yang persis sama dengan yang disajikan untuk attempt ini
        $questions = $attempt->getQuestions();

        $effectivePointsPerQuestion = $quiz->getEffectivePointsPerQuestion($questions->count());
        $isQuizLevelScoring = ($quiz->points_per_question !== null || $quiz->question_sample_count !== null);

        $totalScore = 0;
        $maxScore = $isQuizLevelScoring
            ? ($questions->count() * $effectivePointsPerQuestion)
            : $questions->sum('score');

        foreach ($questions as $question) {
            $answer = $request->input("answers.{$question->id}");
            $finalAnswer = $answer;

            $isCorrect = null;
            $questionScore = null;

            if ($question->isAutoGradable() && $question->correct_answer !== null && $question->correct_answer !== '') {
                $studentAnswer = trim($answer ?? '');
                $correctAnswer = trim($question->correct_answer);

                if ($studentAnswer === '') {
                    // Student left answer blank -> mark wrong with 0 score
                    $isCorrect = false;
                } elseif ($question->question_type === 'multiple_choice' && $question->options) {
                    $options = $question->options;
                    $firstOpt = $options[0] ?? null;
                    $isAssoc = is_array($firstOpt) && isset($firstOpt['key']);

                    if ($isAssoc) {
                        // Normalisasi correct_answer: jika berupa angka, ubah ke alfabet A/B/C/D
                        if (preg_match('/^\d+$/', $correctAnswer)) {
                            $alphabets = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
                            $correctAnswer = $alphabets[(int)$correctAnswer] ?? $correctAnswer;
                        }
                        // Normalisasi studentAnswer: jika berupa angka, ubah ke alfabet A/B/C/D
                        if (preg_match('/^\d+$/', $studentAnswer)) {
                            $alphabets = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
                            $studentAnswer = $alphabets[(int)$studentAnswer] ?? $studentAnswer;
                        }

                        // Associative format: compare key directly (A vs A)
                        $isCorrect = strtolower($studentAnswer) === strtolower($correctAnswer);
                    } else {
                        // Normalisasi correct_answer: jika alfabet A/B/C/D, ubah ke indeks angka
                        if (!preg_match('/^\d+$/', $correctAnswer)) {
                            $alphabetMap = ['a' => 0, 'b' => 1, 'c' => 2, 'd' => 3, 'e' => 4, 'f' => 5, 'g' => 6];
                            $lowerCorrect = strtolower($correctAnswer);
                            if (isset($alphabetMap[$lowerCorrect])) {
                                $correctAnswer = (string)$alphabetMap[$lowerCorrect];
                            }
                        }
                        // Normalisasi studentAnswer: jika alfabet A/B/C/D, ubah ke indeks angka
                        if (!preg_match('/^\d+$/', $studentAnswer)) {
                            $alphabetMap = ['a' => 0, 'b' => 1, 'c' => 2, 'd' => 3, 'e' => 4, 'f' => 5, 'g' => 6];
                            $lowerStudent = strtolower($studentAnswer);
                            if (isset($alphabetMap[$lowerStudent])) {
                                $studentAnswer = (string)$alphabetMap[$lowerStudent];
                            }
                        }

                        // Non-associative format: resolve index to actual option text for comparison
                        // This makes scoring shuffle-proof
                        $shuffledOptions = $quiz->shuffle_questions ? $question->getShuffledOptions($attempt->id) : $options;
                        $studentText = $shuffledOptions[(int)$studentAnswer] ?? null;
                        $correctText = $options[(int)$correctAnswer] ?? null;
                        $isCorrect = $studentText !== null && $correctText !== null
                            && strtolower(trim((string)$studentText)) === strtolower(trim((string)$correctText));

                        // Map student answer back to the original index for storage
                        if ($studentText !== null && $quiz->shuffle_questions) {
                            $origIdx = null;
                            foreach ($options as $k => $val) {
                                if (strtolower(trim((string)$val)) === strtolower(trim((string)$studentText))) {
                                    $origIdx = $k;
                                    break;
                                }
                            }
                            if ($origIdx !== null) {
                                $finalAnswer = (string)$origIdx;
                            }
                        }
                    }
                } elseif ($question->question_type === 'true_false') {
                    $studentVal = strtolower(trim((string)$studentAnswer));
                    $studentNormalized = in_array($studentVal, ['true', '1', 't', 'b', 'benar', 'yes', 'y']) ? 'true' : 'false';
                    $correctNormalized = method_exists($question, 'isTrueFalseBenar')
                        ? ($question->isTrueFalseBenar() ? 'true' : 'false')
                        : (in_array(strtolower(trim((string)$correctAnswer)), ['true', '1', 't', 'b', 'benar', 'yes', 'y', 'a']) ? 'true' : 'false');
                    $isCorrect = $studentNormalized === $correctNormalized;
                } else {
                    // short_answer or other text: case-insensitive & trimmed comparison
                    $isCorrect = strtolower(trim($studentAnswer)) === strtolower(trim($correctAnswer));
                }

                $pointVal = $isQuizLevelScoring ? $effectivePointsPerQuestion : $question->score;
                $questionScore = $isCorrect ? $pointVal : 0;
                $totalScore += $questionScore;
            }

            try {
                LmsQuizAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                    [
                        'answer' => $finalAnswer,
                        'is_correct' => $isCorrect,
                        'score' => $questionScore,
                    ]
                );
            } catch (\Illuminate\Database\QueryException $e) {
                // Question was deleted mid-attempt -> FK violation 1452. Skip gracefully.
                if ((int)($e->errorInfo[1] ?? 0) === 1452) {
                    \Log::warning("Quiz answer skipped: question {$question->id} was deleted during attempt {$attempt->id}");
                    continue;
                }
                throw $e;
            }
        }

        $scorePercentage = $maxScore > 0 ? ($totalScore / $maxScore) * 100 : 0;

        $attempt->update([
            'finished_at' => now(),
            'score' => $scorePercentage,
            'is_passed' => $scorePercentage >= $quiz->passing_score,
        ]);

        // Auto-sync quiz score to grades table
        try {
            $gradeService = app(\App\Services\GradeService::class);
            $gradeService->syncQuizAttemptToGrade($attempt);
        } catch (\Exception $e) {
            \Log::warning('LMS quiz sync failed: ' . $e->getMessage());
        }

        // Give EXP for completing Quiz (Gamification - Referensi ke $quiz agar re-attempt tidak menumpuk ganda)
        if ($student->user_id) {
            try {
                $expEarned = 10 + (int)(($scorePercentage / 100) * 40); // Max 50 Poin (Nilai 100%)
                \App\Models\ReputationLog::log(
                    $student->user_id,
                    $expEarned,
                    'lms_quiz',
                    'Menyelesaikan kuis: ' . $quiz->title . ' (' . number_format($scorePercentage, 1) . '%)',
                    $quiz
                );
            } catch (\Exception $e) {
                \Log::error('Gagal memberikan EXP Quiz: ' . $e->getMessage());
            }
        }

        $remaining = $quiz->getRemainingAttempts($student->id);
        $msg = "Quiz selesai! Skor: " . number_format($scorePercentage, 1) . "%";
        if ($remaining > 0) {
            $msg .= " (sisa {$remaining} percobaan)";
        }

        if ($quiz->show_result) {
            return redirect()->route('siswa.lms.quizzes.result', $attempt->id)
                ->with('success', $msg);
        }

        return redirect()->route('siswa.lms.show', [$quiz->course_id, 'tab' => 'quizzes'])
            ->with('success', $msg);
    }

    /**
     * Show quiz result
     */
    public function quizResult(LmsQuizAttempt $attempt)
    {
        $student = $this->getStudent();
        if (!$student || $attempt->student_id !== $student->id) {
            abort(403);
        }

        $quiz = $attempt->quiz;
        $course = $quiz->course;

        if (!$quiz->show_result) {
            return redirect()->route('siswa.lms.show', [$course->id, 'tab' => 'quizzes'])
                ->with('info', 'Hasil quiz tidak ditampilkan untuk quiz ini.');
        }

        $attempt->load(['answers.question']);
        $quiz->load('questions');

        return view('siswa.lms.quiz-result', compact('student', 'course', 'quiz', 'attempt'));
    }

    // ================================================================
    // DISCUSSIONS
    // ================================================================

    /**
     * Show discussions for a course
     */
    public function discussions(LmsCourse $course)
    {
        $student = $this->getStudent();
        if (!$student || !$this->isEnrolled($student, $course)) {
            abort(403);
        }

        $discussions = $course->discussions()
            ->with(['author', 'latestReply.author'])
            ->withCount('replies')
            ->orderByDesc('is_pinned')
            ->orderByDesc('last_reply_at')
            ->orderByDesc('created_at')
            ->paginate(15)->withQueryString();

        return view('siswa.lms.discussions.index', compact('student', 'course', 'discussions'));
    }

    /**
     * Create new discussion
     */
    public function storeDiscussion(Request $request, LmsCourse $course)
    {
        $student = $this->getStudent();
        if (!$student || !$this->isEnrolled($student, $course)) {
            abort(403);
        }

        $request->validate([
            'title' => 'required|string|max:300',
            'content' => 'required|string',
            'type' => 'required|in:discussion,question',
        ]);

        $course->discussions()->create([
            'user_id' => Auth::id(),
            'title' => $request->title,
            'content' => $request->content,
            'type' => $request->type,
        ]);

        return redirect()->route('siswa.lms.discussions.index', $course)
            ->with('success', 'Diskusi berhasil dibuat.');
    }

    /**
     * Show discussion detail
     */
    public function showDiscussion(LmsCourse $course, LmsDiscussion $discussion)
    {
        $student = $this->getStudent();
        if (!$student || !$this->isEnrolled($student, $course)) {
            abort(403);
        }

        $discussion->load([
            'author',
            'topLevelReplies' => fn($q) => $q->with(['author', 'children.author'])->orderBy('created_at'),
        ]);

        return view('siswa.lms.discussions.show', compact('student', 'course', 'discussion'));
    }

    /**
     * Edit discussion topic
     */
    public function editDiscussion(LmsCourse $course, LmsDiscussion $discussion)
    {
        $student = $this->getStudent();
        if (!$student || !$this->isEnrolled($student, $course) || $discussion->user_id !== Auth::id()) {
            abort(403);
        }

        return view('siswa.lms.discussions.edit', compact('student', 'course', 'discussion'));
    }

    /**
     * Update discussion topic
     */
    public function updateDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion)
    {
        $student = $this->getStudent();
        if (!$student || !$this->isEnrolled($student, $course) || $discussion->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'title' => 'required|string|max:300',
            'content' => 'required|string',
            'type' => 'required|in:discussion,question',
        ]);

        $discussion->update([
            'title' => $request->title,
            'content' => $request->content,
            'type' => $request->type,
        ]);

        return redirect()->route('siswa.lms.discussions.show', [$course->id, $discussion->id])
            ->with('success', 'Topik diskusi berhasil diperbarui.');
    }

    /**
     * Reply to discussion
     */
    public function replyDiscussion(Request $request, LmsCourse $course, LmsDiscussion $discussion)
    {
        $student = $this->getStudent();
        if (!$student || !$this->isEnrolled($student, $course)) {
            abort(403);
        }

        if ($discussion->is_locked) {
            return redirect()->back()->with('error', 'Diskusi ini sudah dikunci.');
        }

        $request->validate([
            'content' => 'required|string',
            'parent_id' => 'nullable|exists:lms_discussion_replies,id',
        ]);

        $discussion->replies()->create([
            'user_id' => Auth::id(),
            'parent_id' => $request->parent_id,
            'content' => $request->content,
        ]);

        $discussion->incrementRepliesCount();

        return redirect()->route('siswa.lms.discussions.show', [$course->id, $discussion->id])
            ->with('success', 'Balasan berhasil ditambahkan.');
    }

    // ================================================================
    // COURSE CATALOG & SELF-ENROLLMENT
    // ================================================================

    /**
     * Browse available courses (not yet enrolled)
     */
    public function catalog()
    {
        $student = $this->getStudent();
        if (!$student) {
            return redirect()->route('siswa.dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        // Get courses the student is already enrolled in
        $enrolledCourseIds = LmsEnrollment::where('student_id', $student->id)
            ->whereIn('status', ['enrolled', 'in_progress', 'completed'])
            ->with('lmsClass')
            ->get()
            ->pluck('lmsClass.course_id')
            ->filter()
            ->unique()
            ->toArray();

        // Get available published courses (same school, not enrolled)
        $courses = LmsCourse::where('school_id', $student->school_id)
            ->where(function ($q) {
                $q->where('is_published', true)
                  ->orWhere('status', 'active');
            })
            ->whereNotIn('id', $enrolledCourseIds)
            ->with(['subject', 'teacher.user', 'classroom'])
            ->withCount(['materials', 'assignments', 'quizzes'])
            ->orderByDesc('created_at')
            ->paginate(12)->withQueryString();

        return view('siswa.lms.catalog', compact('student', 'courses'));
    }

    /**
     * Self-enroll in a course
     */
    public function enroll(LmsCourse $course)
    {
        $student = $this->getStudent();
        if (!$student) {
            return redirect()->route('siswa.dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        // Check if already enrolled
        if ($this->isEnrolled($student, $course)) {
            return redirect()->route('siswa.lms.show', $course->id)
                ->with('info', 'Anda sudah terdaftar di course ini.');
        }

        // Check if course is published
        if (!$course->is_published && $course->status !== 'active') {
            return redirect()->route('siswa.lms.catalog')
                ->with('error', 'Course ini belum tersedia.');
        }

        // Find or create an LmsClass for the student's classroom
        $studentClassroom = $student->classrooms()
            ->wherePivot('status', 'aktif')
            ->orderByDesc('id')
            ->first();

        if (!$studentClassroom) {
            return redirect()->route('siswa.lms.catalog')
                ->with('error', 'Anda belum memiliki kelas aktif.');
        }

        $lmsClass = \App\Models\LmsClass::firstOrCreate([
            'course_id' => $course->id,
            'classroom_id' => $studentClassroom->id,
        ], [
            'school_id' => $student->school_id,
            'status' => 'active',
        ]);

        LmsEnrollment::firstOrCreate([
            'lms_class_id' => $lmsClass->id,
            'student_id' => $student->id,
        ], [
            'status' => 'enrolled',
            'enrolled_at' => now(),
        ]);

        return redirect()->route('siswa.lms.show', $course->id)
            ->with('success', 'Berhasil mendaftar di course ' . $course->name . '.');
    }

    private function isEnrolled(Student $student, LmsCourse $course): bool
    {
        if ($course->school_id && $student->school_id && $course->school_id != $student->school_id && $course->school_id != 4) {
            return false;
        }

        $enrolled = LmsEnrollment::whereHas('lmsClass', fn($q) => $q->where('course_id', $course->id))
            ->where('student_id', $student->id)
            ->whereIn('status', ['enrolled', 'in_progress'])
            ->exists();

        if ($enrolled) {
            return true;
        }

        // Cek apakah rombel siswa cocok dengan classroom yang ditargetkan course ini
        $studentClassroomIds = \App\Models\StudentClass::where('student_id', $student->id)
            ->where('status', 'aktif')
            ->pluck('classroom_id')
            ->toArray();
        if ($student->classroom_id) {
            $studentClassroomIds[] = $student->classroom_id;
        }

        $courseClassroomIds = $course->lmsClasses()->pluck('classroom_id')->toArray();
        if ($course->classroom_id) {
            $courseClassroomIds[] = $course->classroom_id;
        }

        if (!empty(array_intersect($studentClassroomIds, $courseClassroomIds))) {
            app(\App\Services\LmsEnrollmentService::class)->syncStudentEnrollments($student);
            return true;
        }

        // Cek apakah siswa memiliki jadwal pelajaran dengan mata pelajaran & guru/sekolah yang sama
        if (!empty($studentClassroomIds) && $course->subject_id) {
            $hasSchedule = \App\Models\Schedule::whereIn('classroom_id', $studentClassroomIds)
                ->where('subject_id', $course->subject_id)
                ->when($course->teacher_id, fn($q) => $q->where('teacher_id', $course->teacher_id))
                ->exists();

            if ($hasSchedule) {
                // Auto-link classroom to course and enroll student
                foreach ($studentClassroomIds as $cId) {
                    $lmsClass = \App\Models\LmsClass::firstOrCreate([
                        'course_id' => $course->id,
                        'classroom_id' => $cId,
                    ], [
                        'school_id' => $course->school_id ?? $student->school_id,
                        'status' => 'active',
                    ]);

                    \App\Models\LmsEnrollment::firstOrCreate([
                        'lms_class_id' => $lmsClass->id,
                        'student_id' => $student->id,
                    ], [
                        'status' => 'enrolled',
                        'enrolled_at' => now(),
                    ]);
                }
                return true;
            }
        }

        return false;
    }

    /**
     * Download material file (student must be enrolled in the course)
     */
    public function downloadMaterial(\App\Models\LmsMaterial $material)
    {
        $student = $this->getStudent();
        if (!$student) {
            abort(403, 'Data siswa tidak ditemukan.');
        }

        $course = $material->course;
        if (!$course || !$this->isEnrolled($student, $course)) {
            abort(403, 'Anda tidak terdaftar di course ini.');
        }

        if (!$material->fileExists()) {
            \Illuminate\Support\Facades\Log::warning("LMS Material file not found on disk: id={$material->id}, title={$material->title}, path=" . ($material->file_path ?? 'NULL'));
            return redirect()->back()->with('error', 'Berkas materi "' . $material->title . '" belum tersedia di penyimpanan server ini atau sedang disinkronkan. Silakan hubungi guru pengampu atau administrator.');
        }

        $cleanPath = ltrim(str_replace('storage/', '', $material->file_path), '/');
        $ext = pathinfo($cleanPath, PATHINFO_EXTENSION);
        $downloadName = str_replace(['/', '\\'], '-', $material->title) . ($ext ? '.' . $ext : '');

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->download($cleanPath, $downloadName);
        }

        return \Illuminate\Support\Facades\Storage::download($cleanPath, $downloadName);
    }

    /**
     * View material file inline (student must be enrolled in the course)
     */
    public function viewMaterial(\App\Models\LmsMaterial $material)
    {
        $student = $this->getStudent();
        if (!$student) {
            abort(403, 'Data siswa tidak ditemukan.');
        }

        $course = $material->course;
        if (!$course || !$this->isEnrolled($student, $course)) {
            abort(403, 'Anda tidak terdaftar di course ini.');
        }

        if (!$material->fileExists()) {
            \Illuminate\Support\Facades\Log::warning("LMS Material file not found on disk (iframe view): id={$material->id}, title={$material->title}, path=" . ($material->file_path ?? 'NULL'));
            
            $escapedTitle = htmlspecialchars($material->title, ENT_QUOTES, 'UTF-8');
            $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berkas Belum Tersedia - {$escapedTitle}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #f8fafc; color: #334155; margin: 0; padding: 20px; display: flex; align-items: center; justify-content: center; min-height: 75vh; }
        .card { background: #ffffff; border: 2px dashed #cbd5e1; border-radius: 20px; padding: 36px 24px; text-align: center; max-width: 460px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .icon { font-size: 44px; margin-bottom: 12px; }
        h3 { margin: 0 0 8px 0; color: #0f172a; font-size: 17px; font-weight: 800; }
        p { margin: 0; font-size: 13px; line-height: 1.5; color: #64748b; }
        .badge { display: inline-block; margin-top: 14px; padding: 6px 14px; background: #fef3c7; color: #92400e; border-radius: 9999px; font-size: 11px; font-weight: 700; border: 1px solid #fde68a; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">📁</div>
        <h3>Berkas Lampiran Belum Tersedia</h3>
        <p>Berkas untuk materi <strong>"{$escapedTitle}"</strong> belum tersedia di direktori penyimpanan server ini atau sedang dalam proses sinkronisasi.</p>
        <div class="badge">Silakan hubungi guru mata pelajaran untuk mengunggah ulang berkas ini</div>
    </div>
</body>
</html>
HTML;
            return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
        }

        $cleanPath = ltrim(str_replace('storage/', '', $material->file_path), '/');
        $path = \Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)
            ? \Illuminate\Support\Facades\Storage::disk('public')->path($cleanPath)
            : \Illuminate\Support\Facades\Storage::path($cleanPath);

        $mimeType = \Illuminate\Support\Facades\File::mimeType($path) ?: 'application/pdf';

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline'
        ]);
    }

    /**
     * Join the active video conference meeting for this course
     * Sekaligus mencatat kehadiran siswa
     */
    public function joinMeeting(LmsCourse $course)
    {
        $student = $this->getStudent();
        if (!$student || !$this->isEnrolled($student, $course)) {
            abort(403, 'Anda tidak terdaftar di course ini.');
        }

        if (!$course->meeting_active) {
            return redirect()->route('siswa.lms.show', $course->id)
                ->with('error', 'Sesi PembdaTEMU untuk kelas ini sedang tidak aktif.');
        }

        // Catat kehadiran siswa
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
                // Siswa masuk kembali setelah sempat keluar / reconnect
                $attendance->update(['left_at' => null]);
            }
        }

        $course->loadMissing(['school', 'subject', 'teacher.user', 'classroom']);
        $roomName    = 'PembdaHub_Course_' . $course->id . '_' . md5($course->code . config('app.key'));
        $displayName = $student->full_name;

        // Generate Agora token untuk siswa (subscriber role — hanya menerima video/audio)
        $agoraChannel = \App\Services\AgoraTokenService::generateChannelName($course->id);
        $agoraUid     = auth()->id();
        $agoraToken   = \App\Services\AgoraTokenService::buildToken($agoraChannel, $agoraUid, \App\Services\AgoraTokenService::ROLE_SUBSCRIBER);
        $agoraAppId   = config('services.agora.app_id');

        return view('siswa.lms.meeting', compact('student', 'course', 'roomName', 'displayName', 'agoraToken', 'agoraAppId', 'agoraChannel', 'agoraUid'));
    }

    /**
     * AJAX: Siswa meninggalkan meeting — catat left_at dan durasi, berikan poin reputasi
     */
    public function leaveAttendance(Request $request, LmsCourse $course)
    {
        $student = $this->getStudent();
        if (!$student) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $sessionId = cache()->get('lms_meeting_session_' . $course->id);
        $pointsAwarded = 0;
        if ($sessionId) {
            $attendance = LmsMeetingAttendance::where('session_id', $sessionId)
                ->where('student_id', $student->id)
                ->whereNull('left_at')
                ->first();

            if ($attendance) {
                $attendance->recordLeave();

                // Gamifikasi: Jika siswa hadir aktif minimal 5 menit (300 detik)
                $studentUserId = $student->user_id ?? auth()->id();
                if ($attendance->duration_seconds >= 300 && $studentUserId) {
                    ReputationLog::log(
                        $studentUserId,
                        25,
                        'lms_meeting_attendance',
                        "Kehadiran KBM Live PembdaTEMU: {$course->course_name} ({$attendance->duration_label})",
                        $attendance
                    );
                    $pointsAwarded = 25;
                    session()->flash('success', "Kehadiran di PembdaTEMU berhasil dicatat ({$attendance->duration_label}). 🎉 Selamat! Anda meraih +25 Poin Reputasi!");
                } else {
                    session()->flash('success', "Kehadiran di PembdaTEMU berhasil dicatat ({$attendance->duration_label}).");
                }
            }
        }

        return response()->json([
            'success' => true,
            'points_awarded' => $pointsAwarded,
        ]);
    }

    /**
     * AJAX: Realtime Sync Meeting Siswa (Angkat Tangan, Suasana Hati / Mood, Chat Publik & Direct Message)
     */
    public function meetingSync(Request $request, LmsCourse $course)
    {
        $student = $this->getStudent();
        if (!$student || !$this->isEnrolled($student, $course)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $userId = auth()->id();
        $studentName = $student->full_name ?? ($student->user->name ?? 'Siswa');

        $action = $request->input('action');
        $extra = [];

        if ($request->has('raise_hand')) {
            $extra['raise_hand'] = $request->boolean('raise_hand');
        }
        if ($request->filled('mood')) {
            $extra['mood'] = (string)$request->input('mood');
        }

        // Heartbeat siswa
        \App\Services\LmsMeetingSyncService::syncUser(
            $course->id,
            $userId,
            $studentName,
            'siswa',
            $student->id,
            $extra
        );

        // Handle Chat dari siswa
        if ($action === 'send_chat') {
            $text = (string)$request->input('text', '');
            $recipientId = $request->input('recipient_id', 'all');
            $recipientName = (string)$request->input('recipient_name', 'Semua Orang');

            \App\Services\LmsMeetingSyncService::sendChat(
                $course->id,
                $userId,
                $studentName,
                'siswa',
                $recipientId,
                $recipientName,
                $text
            );
        }

        // Handle Vote Polling dari siswa
        if ($action === 'vote_poll') {
            $optionIndex = (int)$request->input('option_index', 0);
            \App\Services\LmsMeetingSyncService::votePoll($course->id, $userId, $optionIndex);
        }

        // Handle Pengajuan Pertanyaan Q&A dari siswa
        if ($action === 'ask_question') {
            $text = (string)$request->input('text', '');
            if ($text !== '') {
                \App\Services\LmsMeetingSyncService::askQuestion($course->id, $userId, $studentName, 'siswa', $text);
            }
        } elseif ($action === 'upvote_qa') {
            $questionId = (string)$request->input('question_id', '');
            if ($questionId !== '') {
                \App\Services\LmsMeetingSyncService::upvoteQuestion($course->id, $questionId, $userId);
            }
        }

        // Handle Jawaban Kuis Kahoot-style dari siswa (Fase 4)
        if ($action === 'submit_quiz_answer') {
            $answerIndex = (int)$request->input('answer_index', 0);
            \App\Services\LmsMeetingSyncService::submitQuizAnswer($course->id, $userId, $studentName, $answerIndex);
        }

        $state = \App\Services\LmsMeetingSyncService::getState($course->id, $userId);
        $state['is_active'] = (bool)($course->meeting_active && cache()->has('lms_meeting_session_' . $course->id));

        return response()->json($state);
    }

    /**
     * AJAX: Status kelas live untuk siswa (polling tiap 30 detik)
     * Returns array of course IDs yang meeting_active = true dan siswa enrolled
     */
    public function liveStatus()
    {
        $student = $this->getStudent();
        if (!$student) {
            return response()->json(['live' => []]);
        }

        // Cache 15 detik — query ringan tapi dipanggil tiap 30 detik per siswa
        $cacheKey = 'lms_live_status_' . $student->id;
        $live = cache()->remember($cacheKey, 15, function () use ($student) {
            return LmsEnrollment::whereHas('lmsClass', function ($q) use ($student) {
                    $q->whereHas('course', fn($cq) => $cq->where('meeting_active', true));
                })
                ->where('student_id', $student->id)
                ->whereIn('status', ['enrolled', 'in_progress'])
                ->with('lmsClass.course')
                ->get()
                ->pluck('lmsClass.course')
                ->filter()
                ->map(fn($c) => [
                    'id'          => $c->id,
                    'name'        => $c->name,
                    'join_url'    => route('siswa.lms.meeting.join', $c->id),
                    'started_at'  => $c->meeting_started_at?->diffForHumans(),
                ])
                ->values()
                ->toArray();
        });

        return response()->json(['live' => $live]);
    }

    /**
     * AI Assistant untuk Materi Pelajaran — Fase 2 LMS
     *
     * Actions:
     *   summarize  → Buat ringkasan singkat konten materi (poin-poin kunci)
     *   explain    → Jelaskan ulang dengan bahasa sederhana + analogi
     *   practice   → Buat 5 soal latihan dari konten materi
     *
     * Cache: 60 menit per {material_id}_{student_id}_{action}
     * Kuota: menggunakan AiStudentAssistantService (quota per hari)
     */
    public function aiAssistMaterial(\App\Models\LmsMaterial $material, Request $request)
    {
        $student = $this->getStudent();
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $action = $request->input('action'); // summarize | explain | practice
        if (!in_array($action, ['summarize', 'explain', 'practice'])) {
            return response()->json(['success' => false, 'message' => 'Aksi tidak valid.'], 422);
        }

        // Susun konten materi untuk dikirim ke AI
        $courseNameStr = $material->course->course_name ?? $material->course->name ?? 'Mata Pelajaran';
        $materialTitle = $material->title ?? 'Materi';

        // Ambil teks konten (untuk materi artikel/teks)
        $rawContent = '';
        if (!empty($material->content)) {
            // Strip HTML tags, jaga teks bersih
            $rawContent = strip_tags($material->content);
            $rawContent = preg_replace('/\s+/', ' ', $rawContent);
            $rawContent = mb_substr(trim($rawContent), 0, 4000); // maks 4000 karakter
        }

        $contextParts = ["Judul Materi: {$materialTitle}", "Mata Pelajaran / Course: {$courseNameStr}"];
        if (!empty($material->description)) {
            $contextParts[] = "Deskripsi: " . mb_substr(strip_tags($material->description), 0, 500);
        }
        if (!empty($rawContent)) {
            $contextParts[] = "Konten Materi:\n{$rawContent}";
        } else {
            $materialTypeLabel = match($material->material_type) {
                'video'  => 'video pembelajaran',
                'pdf'    => 'dokumen PDF',
                default  => 'berkas lampiran',
            };
            $contextParts[] = "Catatan: Materi ini berupa {$materialTypeLabel} (tidak ada teks yang bisa dianalisis langsung). Gunakan judul dan deskripsi di atas sebagai dasar.";
        }
        $materialContext = implode("\n", $contextParts);

        // Buat prompt berdasarkan action
        $prompts = [
            'summarize' => "Berdasarkan materi berikut, buatkan RINGKASAN MATERI yang padat dan jelas dengan format:\n"
                . "1. 🎯 **Tujuan Pembelajaran** (1-2 kalimat)\n"
                . "2. 📌 **Poin-Poin Utama** (5-8 poin bullet, singkat dan to the point)\n"
                . "3. 💡 **Kata Kunci Penting** (5-8 istilah/konsep kunci)\n"
                . "4. 🔑 **Kesimpulan Singkat** (2-3 kalimat)\n\n"
                . "MATERI:\n{$materialContext}",

            'explain'   => "Berdasarkan materi berikut, berikan PENJELASAN ULANG yang mudah dipahami siswa SMP/SMA/SMK dengan:\n"
                . "1. 🧠 **Inti Materi** — jelaskan konsep utama dengan bahasa sederhana\n"
                . "2. 🎨 **Analogi / Contoh Nyata** — bandingkan dengan kehidupan sehari-hari agar mudah diingat\n"
                . "3. 📐 **Rumus / Poin Teknis** — jika ada rumus, tulis dengan format KaTeX ($...$)\n"
                . "4. ❓ **Hal yang Sering Membingungkan** — 2-3 misconception umum dan koreksinya\n\n"
                . "MATERI:\n{$materialContext}",

            'practice'  => "Berdasarkan materi berikut, buatkan 5 SOAL LATIHAN MANDIRI dengan format:\n"
                . "Untuk setiap soal:\n"
                . "- Nomor dan pertanyaan yang jelas\n"
                . "- 4 pilihan jawaban (A, B, C, D) untuk soal pilihan ganda\n"
                . "- Di akhir semua soal, tampilkan bagian **📋 KUNCI JAWABAN** lengkap dengan penjelasan singkat\n\n"
                . "Variasikan tingkat kesulitan: 2 soal mudah, 2 soal sedang, 1 soal menantang.\n\n"
                . "MATERI:\n{$materialContext}",
        ];

        $prompt = $prompts[$action];

        // Panggil AI via AiStudentAssistantService (dengan kuota harian)
        $aiService = app(\App\Services\AiStudentAssistantService::class);
        $usage = $aiService->getUsageInfo($student->id);

        // Cache key: berbeda per materi + siswa + aksi
        $cacheKey = "lms_ai_assist_{$material->id}_{$student->id}_{$action}";

        // Cek cache dulu (hemat kuota AI)
        $cached = cache()->get($cacheKey);
        if ($cached) {
            return response()->json([
                'success'         => true,
                'result'          => $cached,
                'from_cache'      => true,
                'action'          => $action,
                'remaining_quota' => $usage['remaining'],
                'quota_limit'     => $usage['limit'],
            ]);
        }

        // Cek kuota dulu
        if ($usage['is_exceeded']) {
            return response()->json([
                'success'         => false,
                'message'         => "Kuota harian Pembda AI ({$usage['limit']} permintaan/hari) telah habis. Kuota akan terisi ulang besok.",
                'is_quota_error'  => true,
                'remaining_quota' => 0,
                'quota_limit'     => $usage['limit'],
            ]);
        }

        // Panggil Gemini langsung dengan system prompt khusus materi
        try {
            $gemini = app(\App\Services\GeminiService::class);
            $messages = [
                [
                    'role'    => 'system',
                    'content' => "Anda adalah Asisten Belajar AI untuk materi LMS PembdaHUB Perguruan PEMBDA Nias. "
                        . "Tugas Anda adalah membantu siswa memahami materi pelajaran secara mendalam. "
                        . "Gunakan Bahasa Indonesia yang baku namun ramah, format Markdown yang rapi, "
                        . "dan KaTeX ($...$ atau $$...$$) untuk rumus matematika/sains jika diperlukan. "
                        . "Jawaban harus fokus, terstruktur, dan sesuai tingkat pemahaman siswa SMP/SMA/SMK.",
                ],
                [
                    'role'    => 'user',
                    'content' => $prompt,
                ],
            ];

            $result = $gemini->generateChat($messages);

            if (empty(trim((string) $result))) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI tidak menghasilkan respons. Silakan coba lagi.',
                ]);
            }

            // Simpan ke cache 60 menit
            cache()->put($cacheKey, $result, 3600);

            // Increment kuota harian
            $aiService->incrementUsage($student->id);

            return response()->json([
                'success'          => true,
                'result'           => $result,
                'from_cache'       => false,
                'action'           => $action,
                'remaining_quota'  => max(0, $usage['remaining'] - 1),
                'quota_limit'      => $usage['limit'],
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('LMS AI Assist error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kendala menghubungi Pembda AI. Silakan coba lagi nanti.',
            ], 500);
        }
    }

    /**
     * Mark a game as finished by the student and award EXP points.
     * Points are proportional for scored game types (quiz, true_false, word_guess).
     * Points are full for completion-based types (flashcard, match, spin_wheel).
     *
     * The EXP earned is PERMANENT — it is NOT removed if the game is later deleted,
     * because lms_game_attempts records belong to the student's learning history.
     */
    public function finishGame(\App\Models\LmsGame $game, \Illuminate\Http\Request $request)
    {
        $student = $this->getStudent();
        if (!$student) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Check if already completed — prevent duplicate EXP farming
        $attempt = \App\Models\LmsGameAttempt::where('student_id', $student->id)
            ->where('game_id', $game->id)
            ->where('status', 'completed')
            ->first();

        if ($attempt) {
            // Already completed — return previously earned score, no new points
            return response()->json([
                'success'       => true,
                'reward_points' => $attempt->score,
                'already_done'  => true,
                'message'       => 'Kamu sudah pernah menyelesaikan game ini sebelumnya.',
            ]);
        }

        // --- Calculate score ---
        $rewardPoints = $game->reward_points;
        $total        = max(0, min((int) $request->input('total', 0), 500));
        $correct      = max(0, min((int) $request->input('correct', 0), $total));
        // Bonus combo dari klien tidak dipercaya penuh: dibatasi maksimal 50% dari poin dasar.
        $comboBonus   = max(0, min((int) $request->input('combo_bonus', 0), (int) floor($rewardPoints * 0.5)));
        $gameType     = $game->game_type;

        $scoredTypes = ['quiz', 'true_false', 'word_guess', 'scramble', 'sequence'];

        if (in_array($gameType, $scoredTypes) && $total > 0) {
            // Proportional: min 10% of reward for completing, max 100%
            $ratio       = max(0.1, $correct / $total);
            $earnedScore = (int) round($rewardPoints * $ratio) + $comboBonus;
        } else {
            // Completion-based: full points (flashcard, match, spin_wheel)
            $earnedScore = $rewardPoints + $comboBonus;
        }

        // Kunci per siswa+game agar request ganda tidak membuat attempt/poin ganda.
        $lock = \Illuminate\Support\Facades\Cache::lock("lms_game_finish:{$student->id}:{$game->id}", 10);
        if (!$lock->get()) {
            return response()->json(['success' => true, 'already_done' => true, 'reward_points' => 0, 'message' => 'Sedang diproses.']);
        }

        try {
            $exists = \App\Models\LmsGameAttempt::where('student_id', $student->id)
                ->where('game_id', $game->id)
                ->where('status', 'completed')
                ->exists();

            if ($exists) {
                return response()->json(['success' => true, 'already_done' => true, 'reward_points' => 0]);
            }

            \App\Models\LmsGameAttempt::create([
                'student_id' => $student->id,
                'game_id'    => $game->id,
                'score'      => $earnedScore,
                'status'     => 'completed',
            ]);
        } finally {
            $lock->release();
        }

        return response()->json([
            'success'       => true,
            'reward_points' => $earnedScore,
            'correct'       => $correct,
            'total'         => $total,
            'already_done'  => false,
        ]);
    }
}
