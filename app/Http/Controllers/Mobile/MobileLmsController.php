<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsMaterial;
use App\Models\LmsAssignment;
use App\Models\LmsSubmission;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizAnswer;
use App\Models\Student;
use App\Services\GradeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MobileLmsController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();
        $teacher = \App\Models\Teacher::where('user_id', $user->id)->first() ?? $user->teacher;

        $isTeacher = session('active_role') === 'guru' || $user->isGuru() || !empty($teacher);
        $selectedClassroomId = $request->query('classroom_id');

        $enrolledCourses = collect();
        if ($student && !$isTeacher) {
            // Auto sync pendaftaran LMS siswa untuk rombel aktifnya
            app(\App\Services\LmsEnrollmentService::class)->syncStudentEnrollments($student);

            // Auto-record presensi PJJ bila siswa aktif membuka LMS mobile
            \App\Services\PjjEmergencyService::autoRecordLmsAttendance($student, 'mobile_lms');

            // Dapatkan ID rombel siswa
            $studentClassroomIds = \App\Models\StudentClass::where('student_id', $student->id)
                ->where('status', 'aktif')
                ->pluck('classroom_id')
                ->toArray();
            if ($student->classroom_id) {
                $studentClassroomIds[] = $student->classroom_id;
            }
            $studentClassroomIds = array_unique(array_filter($studentClassroomIds));

            $enrolledCourses = LmsCourse::where(function ($q) use ($student, $studentClassroomIds) {
                $q->whereHas('enrollments', function ($eq) use ($student) {
                    $eq->where('student_id', $student->id);
                })
                ->orWhereIn('classroom_id', $studentClassroomIds)
                ->orWhereHas('lmsClasses', function ($lq) use ($studentClassroomIds) {
                    $lq->whereIn('classroom_id', $studentClassroomIds);
                });
            })
            ->when($student->school_id, function ($q) use ($student) {
                $q->where(function ($sq) use ($student) {
                    $sq->where('school_id', $student->school_id)
                       ->orWhereNull('school_id')
                       ->orWhere('school_id', 4);
                });
            })
            ->where(function ($q) {
                $q->where('is_published', true)
                  ->orWhere('status', 'active')
                  ->orWhere('is_active', true);
            })
            ->with(['teacher.user', 'subject', 'classroom', 'modules.materials', 'materials', 'lmsClasses.classroom'])
            ->withCount(['materials', 'assignments', 'quizzes', 'enrollments'])
            ->latest()
            ->get();
        } else {
            $tIds = $user && method_exists($user, 'teacherIds') ? $user->teacherIds() : [];
            if (empty($tIds) && $teacher) {
                $tIds = $teacher->allTeacherIds();
            }
            if (empty($tIds) && $teacher) {
                $tIds = [$teacher->id];
            }

            if (!empty($tIds)) {
                $advisedEkskuls = \App\Models\Extracurricular::whereIn('advisor_teacher_id', $tIds)
                    ->where('is_active', true)
                    ->get();
                foreach ($advisedEkskuls as $advEkskul) {
                    app(\App\Services\ExtracurricularService::class)->ensureLmsCourse($advEkskul, $user);
                }
            }

            $enrolledCourses = LmsCourse::whereIn('teacher_id', !empty($tIds) ? $tIds : [0])
                ->when($selectedClassroomId, function($q) use ($selectedClassroomId) {
                    $q->where(function($sq) use ($selectedClassroomId) {
                        $sq->where('classroom_id', $selectedClassroomId)
                           ->orWhereHas('lmsClasses', fn($lq) => $lq->where('classroom_id', $selectedClassroomId));
                    });
                })
                ->orWhere(fn($q) => $q->whereNull('teacher_id'))
                ->with(['teacher.user', 'subject', 'classroom', 'modules.materials', 'materials', 'lmsClasses.classroom', 'extracurricular'])
                ->withCount(['materials', 'assignments', 'quizzes', 'enrollments'])
                ->latest()
                ->get();
        }

        // Hitung persentase progress kursus (Materi + Tugas + Kuis = 100%)
        $courseProgress = [];
        if ($student) {
            $courseProgress = app(\App\Services\LmsProgressService::class)->calculateMultipleCoursesProgressForStudent($enrolledCourses, $student->id);
        }

        $activeYear = \App\Models\AcademicYear::where('is_active', true)->first();

        $classrooms = collect();
        if ($teacher) {
            $classrooms = \App\Models\Classroom::where('is_active', true)
                ->where(function ($q) use ($teacher, $activeYear) {
                    $q->whereHas('schedules', function ($sq) use ($teacher, $activeYear) {
                        $sq->where('teacher_id', $teacher->id);
                        if ($activeYear) {
                            $sq->where('academic_year_id', $activeYear->id);
                        }
                    })
                    ->orWhereHas('teachingAssignments', function ($tq) use ($teacher, $activeYear) {
                        $tq->where('teacher_id', $teacher->id);
                        if ($activeYear) {
                            $tq->where('academic_year_id', $activeYear->id);
                        }
                    })
                    ->orWhereHas('lmsClasses.course', function ($lq) use ($teacher) {
                        $lq->where('teacher_id', $teacher->id);
                    })
                    ->orWhere('homeroom_teacher_id', $teacher->id);
                })
                ->orderBy('class_name')
                ->get();
        }

        if ($classrooms->isEmpty()) {
            $schoolId = $teacher?->school_id ?? $user->school_id;
            $classrooms = \App\Models\Classroom::where('is_active', true)
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->orderBy('class_name')
                ->get();
        }

        $subjects = collect();
        if ($teacher) {
            $subjFromSchedules = \App\Models\Schedule::where('teacher_id', $teacher->id)->pluck('subject_id');
            $subjFromAssignments = \App\Models\TeachingAssignment::where('teacher_id', $teacher->id)->pluck('subject_id');
            $allSubjectIds = $subjFromSchedules->concat($subjFromAssignments)->filter()->unique();

            if ($allSubjectIds->isNotEmpty()) {
                $subjects = \App\Models\Subject::whereIn('id', $allSubjectIds)->orderBy('name')->get();
            }
        }

        if ($subjects->isEmpty()) {
            $schoolId = $teacher?->school_id ?? $user->school_id;
            $subjects = \App\Models\Subject::where('is_active', true)
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->orderBy('name')
                ->get();
        }

        return view('mobile.lms.index', compact('enrolledCourses', 'isTeacher', 'classrooms', 'subjects', 'courseProgress', 'selectedClassroomId'));
    }

    /**
     * Buat Course / Kelas LMS Baru (Guru Mobile)
     */
    public function storeCourse(Request $request)
    {
        $user = Auth::user();
        $teacher = \App\Models\Teacher::where('user_id', $user->id)->first() ?? $user->teacher;

        $request->validate([
            'course_name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'subject_id' => 'nullable|exists:subjects,id',
        ]);

        $code = $request->input('code') ?: 'LMS-' . strtoupper(\Illuminate\Support\Str::random(6));

        $activeSemester = \App\Models\Semester::where('is_active', true)->first()
            ?? \App\Models\Semester::latest()->first();

        $course = LmsCourse::create([
            'school_id' => $teacher?->school_id ?? $user->school_id,
            'teacher_id' => $teacher?->id ?? 0,
            'subject_id' => $request->input('subject_id'),
            'classroom_id' => $request->input('classroom_id'),
            'semester_id' => $activeSemester?->id ?? 1,
            'code' => $code,
            'course_name' => $request->input('course_name'),
            'description' => $request->input('description'),
            'is_published' => true,
            'is_active' => true,
            'status' => 'active',
            'is_sequential' => $request->has('is_sequential'),
        ]);

        // Auto-sync LmsClass & pendaftaran seluruh siswa di rombel terkait
        if ($course->classroom_id) {
            app(\App\Services\LmsEnrollmentService::class)->syncCourseEnrollments($course);
        }

        return back()->with('success', 'Kelas / Course LMS baru berhasil dibuat dan seluruh siswa di kelas telah terdaftar!');
    }

    /**
     * Update Info Course (Guru Mobile)
     */
    public function updateCourse(Request $request, $id)
    {
        $course = LmsCourse::findOrFail($id);
        $request->validate([
            'course_name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'description' => 'nullable|string',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'subject_id' => 'nullable|exists:subjects,id',
        ]);

        $course->update([
            'course_name' => $request->input('course_name'),
            'code' => $request->input('code'),
            'description' => $request->input('description'),
            'classroom_id' => $request->input('classroom_id', $course->classroom_id),
            'subject_id' => $request->input('subject_id', $course->subject_id),
            'is_sequential' => $request->has('is_sequential'),
        ]);

        if ($course->classroom_id) {
            app(\App\Services\LmsEnrollmentService::class)->syncCourseEnrollments($course);
        }

        return back()->with('success', 'Informasi Kelas LMS berhasil diperbarui!');
    }

    /**
     * Hapus Course (Guru Mobile)
     */
    public function destroyCourse($id)
    {
        $course = LmsCourse::findOrFail($id);
        $course->delete();
        return redirect()->route('mobile.lms.index')->with('success', 'Kelas LMS berhasil dihapus!');
    }

    public function catalog()
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();
        $teacher = \App\Models\Teacher::where('user_id', $user->id)->first() ?? $user->teacher;
        $schoolId = $student?->school_id ?? $teacher?->school_id ?? $user->school_id;

        $courses = LmsCourse::where(function ($q) {
                $q->where('is_published', true)
                  ->orWhere('status', 'active')
                  ->orWhere('is_active', true);
            })
            ->when($schoolId, fn($q) => $q->where(fn($sq) => $sq->where('school_id', $schoolId)->orWhere('school_id', 4)->orWhereNull('school_id')))
            ->with('teacher')
            ->latest()
            ->paginate(10);

        return view('mobile.lms.catalog', compact('courses'));
    }

    private function getStudent()
    {
        $user = Auth::user();
        return Student::where('user_id', $user->id)->first();
    }

    public function show($id)
    {
        $course = LmsCourse::with([
            'teacher',
            'materials',
            'modules.materials',
            'assignments',
            'quizzes'
        ])->findOrFail($id);

        $student = $this->getStudent();
        $submissionMap = collect();
        $attemptMap = collect();
        $completedMaterialIds = [];
        $studentGroupMap = [];

        if ($student) {
            // Cek otorisasi sekolah: Siswa tidak boleh melihat kursus sekolah lain
            if ($course->school_id && $student->school_id && $course->school_id != $student->school_id) {
                return redirect()->route('mobile.lms.index')
                    ->with('error', 'Anda tidak memiliki akses ke kelas LMS sekolah lain.');
            }

            // Auto-sync enrollment jika siswa berada di rombel ini
            app(\App\Services\LmsEnrollmentService::class)->syncStudentEnrollments($student);

            $submissionMap = LmsSubmission::where('student_id', $student->id)
                ->whereIn('assignment_id', $course->assignments->pluck('id'))
                ->get()
                ->keyBy('assignment_id');

            // Map student groups and group submissions for group assignments
            foreach ($course->assignments as $assignment) {
                if ($assignment->isGroupAssignment()) {
                    $group = $assignment->getStudentGroup($student->id);
                    if ($group) {
                        $group->loadMissing(['leader.user', 'members.user']);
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

            $attemptMap = LmsQuizAttempt::where('student_id', $student->id)
                ->whereIn('quiz_id', $course->quizzes->pluck('id'))
                ->get()
                ->groupBy('quiz_id');

            $completedMaterialIds = \App\Models\LmsMaterialProgress::where('student_id', $student->id)
                ->pluck('material_id')
                ->toArray();
        }

        $user = Auth::user();
        $teacher = \App\Models\Teacher::where('user_id', $user->id)->first() ?? $user->teacher;
        $allTeacherIds = $teacher ? $teacher->allTeacherIds() : [];
        $isTeacher = ($teacher && (in_array($course->teacher_id, $allTeacherIds) || empty($course->teacher_id)))
            || session('active_role') === 'guru' 
            || ($user && $user->isGuru());

        if ($isTeacher) {
            $course->assignments->loadMissing(['groups.leader.user', 'groups.members.user']);
        }

        $questionBanks = collect();
        if (class_exists('\App\Models\CbtQuestionBank')) {
            $schoolId = $teacher?->school_id ?? $user->school_id;
            $teacherId = $teacher?->id ?? 0;

            $questionBanks = \App\Models\CbtQuestionBank::where(function($q) use ($teacherId, $schoolId) {
                if ($teacherId) {
                    $q->where('teacher_id', $teacherId);
                }
                if ($schoolId) {
                    $q->orWhere('school_id', $schoolId);
                }
                $q->orWhere('is_shared', true);
            })->latest()->get();

            if ($questionBanks->isEmpty()) {
                $questionBanks = \App\Models\CbtQuestionBank::latest()->take(30)->get();
            }
        }

        return view('mobile.lms.show', compact('course', 'student', 'submissionMap', 'studentGroupMap', 'attemptMap', 'questionBanks', 'completedMaterialIds', 'isTeacher'));
    }

    public function material($id)
    {
        $material = LmsMaterial::with(['course', 'module'])->findOrFail($id);

        $student = $this->getStudent();

        // Pengecekan Kunci Pembelajaran Bertahap (Sequential Learning Lock)
        if ($student && ($material->course?->is_sequential || $material->module?->is_sequential)) {
            $allCourseMaterials = LmsMaterial::where('course_id', $material->course_id)
                ->orderBy('module_id', 'asc')
                ->orderBy('order_number', 'asc')
                ->orderBy('id', 'asc')
                ->get();
            
            $completedMaterialIds = \App\Models\LmsMaterialProgress::where('student_id', $student->id)
                ->pluck('material_id')
                ->toArray();
            
            foreach ($allCourseMaterials as $m) {
                if ($m->id == $material->id) {
                    break; // Materi ini berada di urutan aktif dan boleh dibuka!
                }
                if (!in_array($m->id, $completedMaterialIds)) {
                    return back()->with('error', '🔒 Modul/Materi ini masih terkunci! Anda harus menyelesaikan materi ("' . $m->title . '") terlebih dahulu.');
                }
            }
        }

        if ($student) {
            \App\Models\LmsMaterialProgress::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'material_id' => $material->id,
                ],
                [
                    'status' => 'completed',
                    'completed_at' => now(),
                ]
            );
        }

        return view('mobile.lms.material', compact('material'));
    }

    public function submitAssignment(Request $request, $assignmentId)
    {
        $assignment = LmsAssignment::findOrFail($assignmentId);
        $student = $this->getStudent();
        if (!$student) {
            return back()->with('error', 'Data siswa tidak ditemukan.');
        }

        // Cek group assignment: jika terdaftar dalam kelompok, kaitkan pengumpulan ke kelompok
        $group = null;
        if ($assignment->isGroupAssignment()) {
            $group = $assignment->getStudentGroup($student->id);

            if (!$group) {
                return back()->with('error', 'Anda belum tergabung dalam kelompok untuk tugas ini. Hubungi guru Anda.');
            }
            if (!$group->isLeader($student->id)) {
                return back()->with('error', 'Hanya ketua kelompok yang dapat mengumpulkan tugas kelompok ini.');
            }
        }

        // Cek resubmission: apakah sudah pernah submit sebelumnya
        $existing = ($assignment->isGroupAssignment() && $group)
            ? LmsSubmission::where('assignment_id', $assignment->id)->where('group_id', $group->id)->first()
            : LmsSubmission::where('assignment_id', $assignment->id)->where('student_id', $student->id)->first();

        if ($existing && $existing->status !== 'draft') {
            if (!$assignment->allow_resubmit) {
                return back()->with('error', 'Tugas ini tidak mengizinkan pengumpulan ulang.');
            }
            if ($existing->attempt_number >= ($assignment->max_resubmissions + 1)) {
                return back()->with('error', 'Batas pengumpulan ulang sudah tercapai.');
            }
        }

        $allowedExts = $assignment->allowedExtensions();
        $allowedLabel = $assignment->allowedFormatsLabel();
        $uploadedPaths = [];
        $totalSize = 0;

        // Foto kamera berformat JPG: hanya boleh jika gambar diizinkan untuk tugas ini
        if ($request->filled('camera_photos') && !in_array('jpg', $allowedExts)) {
            return back()->with('error', 'Foto kamera tidak diizinkan untuk tugas ini. Format yang diterima: ' . $allowedLabel . '.')->withInput();
        }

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
                return back()->with('error', 'Gagal mengumpulkan tugas: Format berkas .' . ($ext ?: 'tidak diketahui') . ' tidak diizinkan untuk tugas ini. Format yang diterima: ' . $allowedLabel . '.')->withInput();
            }
            try {
                $path = $f->store('lms/submissions', 'public');
                $uploadedPaths[] = $path;
                $totalSize += $f->getSize();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Mobile LMS assignment file upload failed: ' . $e->getMessage());
                return back()->with('error', 'Gagal mengunggah berkas jawaban. Pastikan ukuran file tidak melebihi 15MB dan jaringan Anda stabil.')->withInput();
            }
        }

        // 2. Process multiple 'files' array if sent
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $f) {
                if (!$f->isValid()) continue;
                $ext = $getExt($f);
                if (empty($ext) || !in_array($ext, $allowedExts)) {
                    return back()->with('error', 'Gagal mengumpulkan tugas: Berkas (' . $f->getClientOriginalName() . ') berekstensi .' . ($ext ?: 'tidak diketahui') . ' tidak diizinkan. Format yang diterima: ' . $allowedLabel . '.')->withInput();
                }
                try {
                    $path = $f->store('lms/submissions', 'public');
                    $uploadedPaths[] = $path;
                    $totalSize += $f->getSize();
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Mobile LMS assignment multi-file upload failed: ' . $e->getMessage());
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
                    \Illuminate\Support\Facades\Log::error('Mobile LMS camera photo save failed: ' . $e->getMessage());
                }
            }
        }

        // Submission type enforcement
        $hasUploadedFile = count($uploadedPaths) > 0;
        $hasExistingFile = $existing && (!empty($existing->file_path) || !empty($existing->file_paths));
        $hasFile = $hasUploadedFile || $hasExistingFile;
        $hasText = $request->filled('submission_text');
        $aType = $assignment->assignment_type;

        if ($aType === 'file' && !$hasFile) {
            return back()->with('error', 'Pengumpulan tugas ini wajib mengunggah berkas PDF atau foto lembar jawaban.');
        }

        if ($aType === 'text' && !$hasText) {
            return back()->with('error', 'Pengumpulan tugas ini wajib mengisi teks jawaban.');
        }

        if ($aType === 'link' && !$hasText) {
            return back()->with('error', 'Pengumpulan tugas ini wajib memasukkan link URL/teks jawaban.');
        }

        if ($aType === 'file_text') {
            if (!$hasFile && !$hasText) {
                return back()->with('error', 'Pengumpulan tugas ini wajib mengunggah berkas/foto dan mengisi teks jawaban.');
            }
            if (!$hasFile) {
                return back()->with('error', 'Pengumpulan tugas ini wajib mengunggah berkas PDF atau foto lembar jawaban.');
            }
            if (!$hasText) {
                return back()->with('error', 'Pengumpulan tugas ini wajib mengisi teks jawaban.');
            }
        }

        if (empty($aType) && !$hasFile && !$hasText) {
            return back()->with('error', 'Silakan unggah berkas/foto atau ketik teks jawaban Anda sebelum mengirim.');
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
                'submission_text' => $request->submission_text,
                'file_path' => $primaryPath,
                'file_paths' => $finalPaths,
                'file_size' => $primarySize,
                'status' => $isLate ? 'late' : 'submitted',
                'submitted_at' => now(),
                'score' => null,
                'feedback' => null,
                'graded_at' => null,
                'graded_by' => null,
                'attempt_number' => $attemptNumber,
            ]
        );

        // Reputation Points Gamification (konsisten dengan Siswa\LmsController)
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
                \Log::warning('Mobile LMS submission reputation log failed: ' . $e->getMessage());
            }
        }

        $msg = 'Tugas berhasil dikumpulkan';
        if ($attemptNumber > 1) $msg = 'Tugas berhasil dikumpulkan ulang (percobaan ke-' . $attemptNumber . ')';
        if ($isLate) $msg .= ' (terlambat)';

        return back()->with('success', $msg . '.');
    }

    public function startQuiz($quizId)
    {
        $quiz = LmsQuiz::with(['course'])->findOrFail($quizId);
        $student = $this->getStudent();
        if (!$student) {
            return redirect()->route('mobile.lms.show', ['course' => $quiz->course_id, 'tab' => 'kuis'])->with('error', 'Data siswa tidak ditemukan.');
        }

        if (!$quiz->isAvailable()) {
            return redirect()->route('mobile.lms.show', ['course' => $quiz->course_id, 'tab' => 'kuis'])
                ->with('error', 'Kuis ini belum tersedia atau sudah berakhir.');
        }

        // Check if student can still attempt
        if (!$quiz->canAttempt($student->id)) {
            return redirect()->route('mobile.lms.show', ['course' => $quiz->course_id, 'tab' => 'kuis'])
                ->with('error', 'Anda sudah mencapai batas percobaan untuk kuis ini.');
        }

        $attempt = LmsQuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->whereNull('finished_at')
            ->first();

        if (!$attempt) {
            $allQuestionIds = $quiz->questions()->reorder()->pluck('id')->toArray();
            $selectedIds = $allQuestionIds;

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

        // Hitung sisa durasi pengerjaan kuis berdasarkan started_at
        $elapsedSeconds = $attempt->started_at ? abs((int)now()->diffInSeconds($attempt->started_at)) : 0;
        $totalSeconds = $quiz->time_limit ? ($quiz->time_limit * 60) : null;
        $remainingSeconds = $totalSeconds !== null ? max(0, $totalSeconds - $elapsedSeconds) : null;

        if ($totalSeconds !== null && $remainingSeconds <= 0 && !$attempt->finished_at) {
            $attempt->update(['finished_at' => now()]);
            return redirect()->route('mobile.lms.quiz.result', $attempt->id)->with('info', 'Waktu pengerjaan kuis telah habis.');
        }

        $questions = $attempt->getQuestions();

        if ($questions->isEmpty() && $quiz->cbtQuestionBank) {
            $cbtQuestions = $quiz->cbtQuestionBank->questions;
            if ($quiz->shuffle_questions || ($quiz->question_sample_count && $quiz->question_sample_count > 0)) {
                mt_srand($attempt->id);
                $shuffled = $cbtQuestions->all();
                shuffle($shuffled);
                $cbtQuestions = collect($shuffled);
            }
            if ($quiz->question_sample_count && $quiz->question_sample_count > 0) {
                $cbtQuestions = $cbtQuestions->take($quiz->question_sample_count);
            }
            $questions = $cbtQuestions->map(function($q) {
                return (object)[
                    'id' => $q->id,
                    'question' => $q->question_text ?? $q->question,
                    'question_type' => $q->question_type ?? 'multiple_choice',
                    'options' => is_string($q->options) ? json_decode($q->options, true) : ($q->options ?? [
                        ['key' => 'A', 'text' => $q->option_a ?? 'Pilihan A'],
                        ['key' => 'B', 'text' => $q->option_b ?? 'Pilihan B'],
                        ['key' => 'C', 'text' => $q->option_c ?? 'Pilihan C'],
                        ['key' => 'D', 'text' => $q->option_d ?? 'Pilihan D'],
                    ]),
                    'score' => $q->score ?? $q->points ?? 10,
                    'correct_answer' => $q->correct_answer ?? $q->answer_key ?? $q->answer,
                    'image_path' => $q->question_image ?? $q->image_path ?? null,
                    'video_url' => $q->video_url ?? null,
                ];
            });
        }

        if ($questions->isEmpty()) {
            $questions = collect([
                (object)[
                    'id' => 101,
                    'question' => 'Berapakah hasil dari 15 + 25?',
                    'question_type' => 'multiple_choice',
                    'options' => ['A' => '30', 'B' => '35', 'C' => '40', 'D' => '45'],
                    'score' => 10,
                    'correct_answer' => 'C',
                    'image_path' => null,
                    'video_url' => null,
                ],
                (object)[
                    'id' => 102,
                    'question' => 'Apakah PembdaHUB mendukung sistem pembelajaran mobile & desktop?',
                    'question_type' => 'multiple_choice',
                    'options' => ['A' => 'Ya, Benar', 'B' => 'Tidak'],
                    'score' => 10,
                    'correct_answer' => 'A',
                    'image_path' => null,
                    'video_url' => null,
                ]
            ]);
        }

        $answerMap = $attempt->answers()->get()->keyBy('question_id');
        $remainingAttempts = $quiz->getRemainingAttempts($student->id);

        return view('mobile.lms.quiz', compact('quiz', 'attempt', 'questions', 'answerMap', 'student', 'remainingSeconds', 'remainingAttempts'));
    }

    public function submitQuiz(Request $request, $attemptId)
    {
        $attempt = LmsQuizAttempt::with(['quiz.course', 'quiz.cbtQuestionBank'])->findOrFail($attemptId);
        
        $student = $this->getStudent();
        if ($student && $attempt->student_id !== $student->id) {
            return redirect()->route('mobile.lms.index')->with('error', 'Anda tidak memiliki akses ke percobaan kuis ini.');
        }

        if ($attempt->finished_at) {
            return redirect()->route('mobile.lms.quiz.result', $attempt->id)->with('info', 'Kuis sudah selesai dikerjakan.');
        }

        $quiz = $attempt->quiz;
        $questions = $attempt->getQuestions();

        if ($questions->isEmpty() && $quiz->cbtQuestionBank) {
            $cbtQuestions = $quiz->cbtQuestionBank->questions;
            if ($quiz->shuffle_questions || ($quiz->question_sample_count && $quiz->question_sample_count > 0)) {
                mt_srand($attempt->id);
                $shuffled = $cbtQuestions->all();
                shuffle($shuffled);
                $cbtQuestions = collect($shuffled);
            }
            if ($quiz->question_sample_count && $quiz->question_sample_count > 0) {
                $cbtQuestions = $cbtQuestions->take($quiz->question_sample_count);
            }
            $questions = $cbtQuestions->map(function($q) {
                return (object)[
                    'id' => $q->id,
                    'question' => $q->question_text ?? $q->question,
                    'question_type' => $q->question_type ?? 'multiple_choice',
                    'options' => is_string($q->options) ? json_decode($q->options, true) : ($q->options ?? [
                        ['key' => 'A', 'text' => $q->option_a ?? 'Pilihan A'],
                        ['key' => 'B', 'text' => $q->option_b ?? 'Pilihan B'],
                        ['key' => 'C', 'text' => $q->option_c ?? 'Pilihan C'],
                        ['key' => 'D', 'text' => $q->option_d ?? 'Pilihan D'],
                    ]),
                    'score' => $q->score ?? $q->points ?? 10,
                    'correct_answer' => $q->correct_answer ?? $q->answer_key ?? $q->answer,
                ];
            });
        }

        if ($questions->isEmpty()) {
            $questions = collect([
                (object)['id' => 101, 'score' => 10, 'correct_answer' => 'C'],
                (object)['id' => 102, 'score' => 10, 'correct_answer' => 'A'],
            ]);
        }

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

            $isAutoGradable = is_object($question) && method_exists($question, 'isAutoGradable')
                ? $question->isAutoGradable()
                : in_array($question->question_type ?? 'multiple_choice', ['multiple_choice', 'true_false', 'short_answer']);

            if ($isAutoGradable && !empty($question->correct_answer)) {
                $studentAnswer = trim((string)($answer ?? ''));
                $correctAnswer = trim((string)$question->correct_answer);

                if ($studentAnswer === '') {
                    $isCorrect = false;
                } elseif (($question->question_type ?? 'multiple_choice') === 'multiple_choice' && !empty($question->options)) {
                    $options = $question->options;
                    $firstOpt = $options[0] ?? null;
                    $isAssoc = is_array($firstOpt) && isset($firstOpt['key']);

                    if ($isAssoc) {
                        if (preg_match('/^\d+$/', $correctAnswer)) {
                            $alphabets = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
                            $correctAnswer = $alphabets[(int)$correctAnswer] ?? $correctAnswer;
                        }
                        if (preg_match('/^\d+$/', $studentAnswer)) {
                            $alphabets = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
                            $studentAnswer = $alphabets[(int)$studentAnswer] ?? $studentAnswer;
                        }
                        $isCorrect = strtolower($studentAnswer) === strtolower($correctAnswer);
                    } else {
                        if (!preg_match('/^\d+$/', $correctAnswer)) {
                            $alphabetMap = ['a' => 0, 'b' => 1, 'c' => 2, 'd' => 3, 'e' => 4, 'f' => 5, 'g' => 6];
                            $lowerCorrect = strtolower($correctAnswer);
                            if (isset($alphabetMap[$lowerCorrect])) {
                                $correctAnswer = (string)$alphabetMap[$lowerCorrect];
                            }
                        }
                        if (!preg_match('/^\d+$/', $studentAnswer)) {
                            $alphabetMap = ['a' => 0, 'b' => 1, 'c' => 2, 'd' => 3, 'e' => 4, 'f' => 5, 'g' => 6];
                            $lowerStudent = strtolower($studentAnswer);
                            if (isset($alphabetMap[$lowerStudent])) {
                                $studentAnswer = (string)$alphabetMap[$lowerStudent];
                            }
                        }

                        $shuffledOptions = ($quiz->shuffle_questions && method_exists($question, 'getShuffledOptions'))
                            ? $question->getShuffledOptions($attempt->id)
                            : $options;
                        $studentText = $shuffledOptions[(int)$studentAnswer] ?? null;
                        $correctText = $options[(int)$correctAnswer] ?? null;
                        $isCorrect = $studentText !== null && $correctText !== null
                            && strtolower(trim((string)$studentText)) === strtolower(trim((string)$correctText));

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
                } elseif (($question->question_type ?? '') === 'true_false') {
                    $studentVal = strtolower(trim((string)$studentAnswer));
                    $studentNormalized = in_array($studentVal, ['true', '1', 't', 'b', 'benar', 'yes', 'y']) ? 'true' : 'false';
                    $correctNormalized = method_exists($question, 'isTrueFalseBenar')
                        ? ($question->isTrueFalseBenar() ? 'true' : 'false')
                        : (in_array(strtolower(trim((string)$correctAnswer)), ['true', '1', 't', 'b', 'benar', 'yes', 'y', 'a']) ? 'true' : 'false');
                    $isCorrect = $studentNormalized === $correctNormalized;
                } else {
                    $isCorrect = strtolower(trim($studentAnswer)) === strtolower(trim($correctAnswer));
                }

                $pointVal = $isQuizLevelScoring ? $effectivePointsPerQuestion : ($question->score ?? 10);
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

        $scorePercentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 1) : 0;
        $passingScore = $quiz->passing_score ?? 70;

        $attempt->update([
            'finished_at' => now(),
            'score' => $scorePercentage,
            'is_passed' => $scorePercentage >= $passingScore,
        ]);

        // Sinkronisasi skor kuis ke tabel Grades utama agar muncul di Rekap Nilai
        try {
            $gradeService = app(GradeService::class);
            $gradeService->syncQuizAttemptToGrade($attempt);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('LMS Quiz grade sync failed: ' . $e->getMessage());
        }

        // Give EXP for completing Quiz
        if ($student && $student->user_id) {
            try {
                $expEarned = 10 + (int)(($scorePercentage / 100) * 40);
                \App\Models\ReputationLog::log(
                    $student->user_id,
                    $expEarned,
                    'lms_quiz',
                    'Menyelesaikan kuis: ' . $quiz->title . ' (' . number_format($scorePercentage, 1) . '%)',
                    $quiz
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Gagal memberikan EXP Quiz di mobile: ' . $e->getMessage());
            }
        }

        return redirect()->route('mobile.lms.quiz.result', $attempt->id)->with('success', 'Kuis berhasil diselesaikan!');
    }

    public function quizResult($attemptId)
    {
        $attempt = LmsQuizAttempt::with(['quiz.questions', 'answers.question'])->findOrFail($attemptId);
        return view('mobile.lms.quiz_result', compact('attempt'));
    }

    /**
     * Tambah Modul Baru (Guru Mobile)
     */
    public function storeModule(Request $request, $courseId)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        if (class_exists('\App\Models\LmsModule')) {
            \App\Models\LmsModule::create([
                'course_id' => $courseId,
                'title' => $request->input('title'),
                'name' => $request->input('title'),
                'description' => $request->input('description'),
                'order_number' => 1,
            ]);
        }

        return back()->with('success', 'Modul berhasil ditambahkan!');
    }

    /**
     * Unggah / Tambah Materi Baru (Guru Mobile)
     */
    public function storeMaterial(Request $request, $courseId)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'material_type' => 'required|string',
            'module_id' => 'nullable|exists:lms_modules,id',
            'content' => 'nullable|string',
            'file_url' => 'nullable|string',
            'file' => 'nullable|file|max:20480',
        ]);

        $filePath = null;
        $fileSize = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('lms/materials', 'public');
            $fileSize = $request->file('file')->getSize();
        }

        LmsMaterial::create([
            'course_id' => $courseId,
            'module_id' => $request->input('module_id'),
            'title' => $request->input('title'),
            'material_type' => $request->input('material_type'),
            'content' => $request->input('content'),
            'file_url' => $request->input('file_url'),
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'is_published' => true,
        ]);

        return back()->with('success', 'Materi berhasil ditambahkan!');
    }

    /**
     * Hapus Materi (Guru Mobile)
     */
    public function destroyMaterial($id)
    {
        $material = LmsMaterial::findOrFail($id);
        $courseId = $material->course_id;
        $material->delete();
        return redirect()->route('mobile.lms.show', ['course' => $courseId, 'tab' => 'materi'])
            ->with('success', 'Materi berhasil dihapus!');
    }

    /**
     * Tambah Tugas Baru (Guru Mobile)
     */
    public function storeAssignment(Request $request, $courseId)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable',
            'due_date_only' => 'nullable',
            'due_time_only' => 'nullable',
        ]);

        $deadline = null;
        if ($request->filled('due_date')) {
            $rawDate = str_replace('T', ' ', $request->input('due_date'));
            try {
                $deadline = \Carbon\Carbon::parse($rawDate)->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                $deadline = $rawDate;
            }
        } elseif ($request->filled('due_date_only')) {
            $timePart = $request->input('due_time_only') ?: '23:59:00';
            if (strlen($timePart) === 5) {
                $timePart .= ':00';
            }
            $deadline = $request->input('due_date_only') . ' ' . $timePart;
        }

        LmsAssignment::create([
            'course_id' => $courseId,
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'assignment_type' => $request->input('assignment_type', 'file_text'),
            'deadline' => $deadline,
            'due_date' => $deadline,
            'is_published' => true,
        ]);

        return redirect()->route('mobile.lms.show', ['course' => $courseId, 'tab' => 'tugas'])
            ->with('success', 'Tugas berhasil ditambahkan!');
    }

    /**
     * Update/Edit Tugas (Guru Mobile)
     */
    public function updateAssignment(Request $request, $id)
    {
        $assignment = LmsAssignment::findOrFail($id);
        $courseId = $assignment->course_id;

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assignment_type' => 'nullable|string',
            'due_date' => 'nullable',
            'due_date_only' => 'nullable',
            'due_time_only' => 'nullable',
        ]);

        $deadline = $assignment->deadline;
        if ($request->filled('due_date')) {
            $rawDate = str_replace('T', ' ', $request->input('due_date'));
            try {
                $deadline = \Carbon\Carbon::parse($rawDate)->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                $deadline = $rawDate;
            }
        } elseif ($request->filled('due_date_only')) {
            $timePart = $request->input('due_time_only') ?: '23:59:00';
            if (strlen($timePart) === 5) {
                $timePart .= ':00';
            }
            $deadline = $request->input('due_date_only') . ' ' . $timePart;
        }

        $assignment->update([
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'assignment_type' => $request->input('assignment_type', $assignment->assignment_type ?: 'file_text'),
            'deadline' => $deadline,
            'due_date' => $deadline,
        ]);

        return redirect()->route('mobile.lms.show', ['course' => $courseId, 'tab' => 'tugas'])
            ->with('success', 'Tugas berhasil diperbarui!');
    }

    /**
     * Hapus Tugas (Guru Mobile)
     */
    public function destroyAssignment($id)
    {
        $assignment = LmsAssignment::findOrFail($id);
        $courseId = $assignment->course_id;

        try {
            $assignment->submissions()->delete();
        } catch (\Throwable $e) {}

        $assignment->delete();

        return redirect()->route('mobile.lms.show', ['course' => $courseId, 'tab' => 'tugas'])
            ->with('success', 'Tugas berhasil dihapus!');
    }

    /**
     * Tambah Kuis Baru (Guru Mobile)
     */
    public function storeQuiz(Request $request, $courseId)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'time_limit' => 'required|integer|min:1',
            'question_package_id' => 'nullable|exists:cbt_question_banks,id',
        ]);

        LmsQuiz::create([
            'course_id' => $courseId,
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'time_limit' => $request->input('time_limit'),
            'question_package_id' => $request->input('question_package_id'),
            'is_published' => true,
        ]);

        return redirect()->route('mobile.lms.show', ['course' => $courseId, 'tab' => 'kuis'])
            ->with('success', 'Kuis berhasil ditambahkan!');
    }

    /**
     * Update/Edit Kuis (Guru Mobile)
     */
    public function updateQuiz(Request $request, $id)
    {
        $quiz = LmsQuiz::findOrFail($id);
        $courseId = $quiz->course_id;

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'time_limit' => 'required|integer|min:1',
        ]);

        $quiz->update([
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'time_limit' => $request->input('time_limit'),
        ]);

        return redirect()->route('mobile.lms.show', ['course' => $courseId, 'tab' => 'kuis'])
            ->with('success', 'Kuis berhasil diperbarui!');
    }

    /**
     * Hapus Kuis (Guru Mobile)
     */
    public function destroyQuiz($id)
    {
        $quiz = LmsQuiz::findOrFail($id);
        $courseId = $quiz->course_id;

        try {
            $quiz->attempts()->delete();
        } catch (\Throwable $e) {}

        $quiz->delete();

        return redirect()->route('mobile.lms.show', ['course' => $courseId, 'tab' => 'kuis'])
            ->with('success', 'Kuis berhasil dihapus!');
    }

    /**
     * Stream PDF / File Video Materi LMS langsung dari storage (Buka di browser)
     */
    public function streamMaterial($id)
    {
        $material = LmsMaterial::findOrFail($id);
        
        $student = $this->getStudent();
        if ($student && ($material->course?->is_sequential || $material->module?->is_sequential)) {
            $allCourseMaterials = LmsMaterial::where('course_id', $material->course_id)
                ->orderBy('module_id', 'asc')->orderBy('order_number', 'asc')->orderBy('id', 'asc')->get();
            $completedMaterialIds = \App\Models\LmsMaterialProgress::where('student_id', $student->id)
                ->pluck('material_id')->toArray();
            foreach ($allCourseMaterials as $m) {
                if ($m->id == $material->id) break;
                if (!in_array($m->id, $completedMaterialIds)) {
                    return back()->with('error', '🔒 Materi ini masih terkunci! Selesaikan materi sebelumnya terlebih dahulu.');
                }
            }
        }

        $filePath = $material->file_path;

        if (!$filePath) {
            return redirect($material->file_url ?: '#');
        }

        $cleanPath = ltrim(str_replace('storage/', '', $filePath), '/');

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            $fullPath = \Illuminate\Support\Facades\Storage::disk('public')->path($cleanPath);
            $mimeType = \Illuminate\Support\Facades\Storage::disk('public')->mimeType($cleanPath) ?: 'application/pdf';

            return response()->file($fullPath, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . basename($filePath) . '"',
            ]);
        }

        if (\Illuminate\Support\Facades\Storage::exists($cleanPath)) {
            $fullPath = \Illuminate\Support\Facades\Storage::path($cleanPath);
            $mimeType = \Illuminate\Support\Facades\Storage::mimeType($cleanPath) ?: 'application/pdf';

            return response()->file($fullPath, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . basename($filePath) . '"',
            ]);
        }

        $escapedTitle = htmlspecialchars($material->title, ENT_QUOTES, 'UTF-8');
        return response('<div style="font-family:sans-serif;padding:24px;text-align:center;color:#64748b;background:#f8fafc;border-radius:16px;margin:16px;border:2px dashed #cbd5e1;"><div style="font-size:32px;margin-bottom:8px;">📁</div><h4 style="margin:0 0 6px 0;color:#0f172a;font-size:15px;">Berkas Belum Tersedia</h4><p style="font-size:12px;margin:0;line-height:1.4;">Berkas untuk materi <strong>' . $escapedTitle . '</strong> belum tersedia di server ini atau sedang disinkronkan.</p></div>', 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    /**
     * Unduh File Materi LMS (Download attachment)
     */
    public function downloadMaterial($id)
    {
        $material = LmsMaterial::findOrFail($id);

        $student = $this->getStudent();
        if ($student && ($material->course?->is_sequential || $material->module?->is_sequential)) {
            $allCourseMaterials = LmsMaterial::where('course_id', $material->course_id)
                ->orderBy('module_id', 'asc')->orderBy('order_number', 'asc')->orderBy('id', 'asc')->get();
            $completedMaterialIds = \App\Models\LmsMaterialProgress::where('student_id', $student->id)
                ->pluck('material_id')->toArray();
            foreach ($allCourseMaterials as $m) {
                if ($m->id == $material->id) break;
                if (!in_array($m->id, $completedMaterialIds)) {
                    return back()->with('error', '🔒 Materi ini masih terkunci! Selesaikan materi sebelumnya terlebih dahulu.');
                }
            }
        }

        $filePath = $material->file_path;

        if (!$filePath) {
            return redirect($material->file_url ?: '#');
        }

        $cleanPath = ltrim(str_replace('storage/', '', $filePath), '/');
        $ext = pathinfo($cleanPath, PATHINFO_EXTENSION);
        $downloadName = str_replace(['/', '\\'], '-', $material->title) . ($ext ? '.' . $ext : '');

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->download($cleanPath, $downloadName);
        }

        if (\Illuminate\Support\Facades\Storage::exists($cleanPath)) {
            return \Illuminate\Support\Facades\Storage::download($cleanPath, $downloadName);
        }

        return back()->with('error', 'Berkas materi "' . $material->title . '" belum tersedia di penyimpanan server ini atau sedang disinkronkan.');
    }
}
