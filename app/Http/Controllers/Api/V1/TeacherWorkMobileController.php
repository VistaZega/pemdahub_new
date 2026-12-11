<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\FinalProject;
use App\Models\FinalProjectLog;
use App\Models\LmsAssignment;
use App\Models\LmsCourse;
use App\Models\LmsMeetingAttendance;
use App\Models\LmsMeetingSession;
use App\Models\LmsSubmission;
use App\Models\Notification;
use App\Models\PklLog;
use App\Models\PklPlacement;
use App\Models\ReputationLog;
use App\Models\Teacher;
use App\Services\AgoraTokenService;
use App\Services\GradeService;
use App\Services\LmsMeetingSyncService;
use App\Services\VocationalMajorFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class TeacherWorkMobileController extends Controller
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
            $emp = \App\Models\Employee::where('user_id', $user->id)->first();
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
            $virtual = new Teacher([
                'school_id'    => $emp?->school_id ?? $user->school_id,
                'employee_id'  => $emp?->id,
                'user_id'      => $user->id,
                'teacher_code' => $emp?->employee_code ?? ('YYS-' . $user->id),
                'full_name'    => (string) ($emp?->full_name ?: $user->name),
                'is_active'    => true,
            ]);
            if ($user->school) {
                $virtual->setRelation('school', $user->school);
            }
            return $virtual;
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
        return $teacher ? [(int) $teacher->id] : [];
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
        $tIds = $this->teacherIdsFor($request, $teacher);
        return in_array((int) $course->teacher_id, $tIds, true);
    }

    private function resolvePublicFileUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return asset('storage/' . ltrim($path, '/'));
    }

    /**
     * GET /api/v1/teacher/lms/courses
     */
    public function courses(Request $request): JsonResponse
    {
        \App\Services\LmsMeetingCleanupService::cleanupIfNeeded();
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $tIds = $this->teacherIdsFor($request, $teacher);
        $user = $request->user();
        $isExecutive = $user && ($user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan());
        $courses = LmsCourse::with(['subject', 'lmsClasses.classroom'])
            ->when(
                !empty($tIds),
                fn ($q) => $q->whereIn('teacher_id', $tIds),
                fn ($q) => $isExecutive
                    ? $q->whereHas('school', fn ($sq) => $sq->where('type', '!=', 'YAYASAN')->where('is_active', true))->take(40)
                    : $q->whereRaw('1 = 0')
            )
            ->orderByDesc('meeting_active')
            ->orderByDesc('id')
            ->get();

        $list = $courses->map(function (LmsCourse $c) {
            $classNames = $c->lmsClasses->map(fn ($lc) => $lc->classroom?->class_name ?? $lc->classroom?->name)->filter()->unique()->values()->all();
            $pendingCount = LmsSubmission::whereIn('status', ['submitted', 'late'])
                ->whereHas('assignment', fn ($q) => $q->where('course_id', $c->id))
                ->count();

            return [
                'id'                   => (int) $c->id,
                'course_name'          => (string) ($c->course_name ?: $c->name ?: $c->subject?->name ?? 'Course LMS'),
                'subject_name'         => (string) ($c->subject?->name ?? ''),
                'class_labels'         => implode(', ', $classNames),
                'meeting_active'       => (bool) $c->meeting_active,
                'meeting_scheduled_at' => $c->meeting_scheduled_at ? $c->meeting_scheduled_at->format('d M H:i') : null,
                'pending_submissions'  => $pendingCount,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data'    => $list,
        ]);
    }

    /**
     * Build Agora publisher payload for Teacher Host
     */
    private function buildHostMeetingPayload(Request $request, Teacher $teacher, LmsCourse $course): array
    {
        $course->loadMissing(['subject', 'teacher.user']);
        $userId = (int) $request->user()->id;
        $teacherName = (string) ($teacher->full_name ?: $request->user()->name ?: 'Guru');
        $channel = AgoraTokenService::generateChannelName($course->id);
        $token = AgoraTokenService::buildToken($channel, $userId, AgoraTokenService::ROLE_PUBLISHER);
        $appId = (string) config('services.agora.app_id', '');

        LmsMeetingSyncService::syncUser($course->id, $userId, $teacherName, 'guru', null, [
            'mood'       => 'semangat',
            'raise_hand' => false,
        ]);
        $state = LmsMeetingSyncService::getState($course->id, $userId);

        return [
            'course_id'       => (int) $course->id,
            'course_title'    => (string) ($course->course_name ?: $course->name ?: $course->subject?->name ?? 'PembdaTEMU'),
            'teacher_name'    => $teacherName,
            'teacher_user_id' => $userId,
            'agora_app_id'    => $appId,
            'agora_channel'   => $channel,
            'agora_token'     => $token,
            'agora_uid'       => $userId,
            'student_name'    => $teacherName . ' (Host)',
            'state'           => $state,
        ];
    }

    /**
     * POST /api/v1/teacher/lms/courses/{course}/meeting/start
     */
    public function startMeeting(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Tidak memiliki akses ke kelas ini.'], 403);
        }

        $updateData = [
            'meeting_active'     => true,
            'meeting_started_at' => now(),
        ];
        if (Schema::hasColumn('lms_courses', 'meeting_scheduled_at')) {
            $updateData['meeting_scheduled_at'] = null;
            $updateData['meeting_schedule_note'] = null;
        }
        $course->update($updateData);

        $session = LmsMeetingSession::create([
            'course_id'  => $course->id,
            'started_by' => $request->user()->id,
            'started_at' => now(),
        ]);
        cache()->put('lms_meeting_session_' . $course->id, $session->id, now()->addHours(8));

        try {
            $enrollments = \App\Models\LmsEnrollment::whereHas('lmsClass', fn ($q) => $q->where('course_id', $course->id))
                ->whereIn('status', ['enrolled', 'in_progress'])
                ->with('student')
                ->get();
            foreach ($enrollments as $en) {
                $stu = $en->student;
                if ($stu && $stu->user_id) {
                    cache()->forget("lms_live_status_{$stu->id}");
                    Notification::create([
                        'user_id'       => $stu->user_id,
                        'title'         => '🔴 PembdaTEMU Dimulai!',
                        'message'       => 'Guru membuka sesi live PembdaTEMU untuk ' . ($course->course_name ?: $course->name),
                        'type'          => 'info',
                        'related_model' => 'LmsCourse',
                        'related_id'    => $course->id,
                        'is_read'       => false,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Teacher startMeeting notify error: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Sesi PembdaTEMU LIVE berhasil dimulai.',
            'data'    => $this->buildHostMeetingPayload($request, $teacher, $course),
        ]);
    }

    /**
     * POST /api/v1/teacher/lms/courses/{course}/meeting/join
     */
    public function joinMeeting(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Tidak memiliki akses ke kelas ini.'], 403);
        }

        if (!$course->meeting_active) {
            return $this->startMeeting($request, $course);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->buildHostMeetingPayload($request, $teacher, $course),
        ]);
    }

    /**
     * POST /api/v1/teacher/lms/courses/{course}/meeting/stop
     */
    public function stopMeeting(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Tidak memiliki akses ke kelas ini.'], 403);
        }

        $totalAttendees = 0;
        $durationMinutes = 0;
        $pointsAwarded = 0;

        $sessionId = cache()->get('lms_meeting_session_' . $course->id);
        if ($sessionId) {
            $session = LmsMeetingSession::find($sessionId);
            if ($session && $session->isActive()) {
                LmsMeetingAttendance::where('session_id', $sessionId)
                    ->whereNull('left_at')
                    ->each(fn ($att) => $att->recordLeave());

                $totalAttendees = LmsMeetingAttendance::where('session_id', $sessionId)->count();
                $session->update([
                    'ended_at'        => now(),
                    'total_attendees' => $totalAttendees,
                ]);

                $durationSec = $session->started_at ? max(0, now()->timestamp - $session->started_at->timestamp) : 0;
                $durationMinutes = intdiv($durationSec, 60);
                if ($durationSec >= 300 && $totalAttendees >= 1) {
                    try {
                        ReputationLog::log(
                            $request->user()->id,
                            50,
                            'lms_meeting_host',
                            'Menyelenggarakan KBM Live PembdaTEMU: ' . ($course->course_name ?: $course->name),
                            $session
                        );
                        $pointsAwarded = 50;
                    } catch (\Throwable $e) {
                        Log::warning('Teacher stopMeeting rep log error: ' . $e->getMessage());
                    }
                }
            }
            cache()->forget('lms_meeting_session_' . $course->id);
        }

        $course->update(['meeting_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Sesi PembdaTEMU telah diakhiri.',
            'data'    => [
                'total_attendees'  => $totalAttendees,
                'duration_minutes' => $durationMinutes,
                'points_awarded'   => $pointsAwarded,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/lms/courses/{course}/meeting/sync
     */
    public function syncMeeting(Request $request, LmsCourse $course): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $userId = (int) $request->user()->id;
        $teacherName = (string) ($teacher->full_name ?: $request->user()->name ?: 'Guru');

        LmsMeetingSyncService::syncUser($course->id, $userId, $teacherName, 'guru', null, [
            'mood'       => 'semangat',
            'raise_hand' => false,
        ]);

        if ($request->input('action') === 'send_chat' && filled($request->input('text'))) {
            LmsMeetingSyncService::sendChat(
                $course->id,
                $userId,
                $teacherName,
                'guru',
                'all',
                'Semua Orang',
                (string) $request->input('text')
            );
        }

        return response()->json([
            'success' => true,
            'data'    => LmsMeetingSyncService::getState($course->id, $userId),
        ]);
    }

    /**
     * GET /api/v1/teacher/lms/assignments
     */
    public function assignments(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $tIds = $this->teacherIdsFor($request, $teacher);
        $user = $request->user();
        $isExecutive = $user && ($user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan());
        $assignments = LmsAssignment::with(['course.subject'])
            ->when(
                !empty($tIds),
                fn ($q) => $q->whereHas('course', fn ($cq) => $cq->whereIn('teacher_id', $tIds)),
                fn ($q) => $isExecutive
                    ? $q->whereHas('course.school', fn ($sq) => $sq->where('type', '!=', 'YAYASAN')->where('is_active', true))
                    : $q->whereRaw('1 = 0')
            )
            ->withCount([
                'submissions as total_submissions',
                'submissions as ungraded_count' => fn ($q) => $q->whereIn('status', ['submitted', 'late']),
                'submissions as graded_count' => fn ($q) => $q->where('status', 'graded'),
            ])
            ->latest()
            ->take(40)
            ->get()
            ->map(fn (LmsAssignment $a) => [
                'id'                => (int) $a->id,
                'title'             => (string) $a->title,
                'course_name'       => (string) ($a->course?->course_name ?: $a->course?->name ?: ''),
                'subject_name'      => (string) ($a->course?->subject?->name ?? ''),
                'due_date'          => $a->deadline ? $a->deadline->format('d M Y H:i') : null,
                'max_score'         => (float) ($a->max_score ?? 100),
                'total_submissions' => (int) $a->total_submissions,
                'ungraded_count'    => (int) $a->ungraded_count,
                'graded_count'      => (int) $a->graded_count,
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data'    => $assignments,
        ]);
    }

    /**
     * GET /api/v1/teacher/lms/assignments/{assignment}/submissions
     */
    public function assignmentSubmissions(Request $request, LmsAssignment $assignment): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $assignment->loadMissing(['course.subject', 'course.lmsClasses.classroom']);
        if (!$teacher || !$assignment->course || !$this->ownsCourse($request, $teacher, $assignment->course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $submissions = LmsSubmission::with(['student.classroom', 'student.studentClasses.classroom'])
            ->where('assignment_id', $assignment->id)
            ->latest('submitted_at')
            ->get();

        // Filter siswa lintas jurusan untuk mapel kejuruan SMK di kelas gabungan
        $vocKeywords = VocationalMajorFilterService::getSubjectMajorKeywords(
            $assignment->course->subject?->name,
            $assignment->course->subject?->code,
            $assignment->course->course_name ?: $assignment->course->name
        );

        $list = [];
        foreach ($submissions as $sub) {
            $stu = $sub->student;
            if ($stu && !empty($vocKeywords)) {
                $cls = $stu->classroom;
                if (!VocationalMajorFilterService::isStudentMatchingVocationalSubject($stu, $vocKeywords, $cls)) {
                    continue;
                }
            }

            $files = [];
            if (!empty($sub->file_path)) {
                $files[] = [
                    'name' => basename((string) $sub->file_path),
                    'url'  => $this->resolvePublicFileUrl($sub->file_path),
                ];
            }
            if (is_array($sub->file_paths)) {
                foreach ($sub->file_paths as $fp) {
                    if (is_string($fp) && $fp !== '') {
                        $files[] = ['name' => basename($fp), 'url' => $this->resolvePublicFileUrl($fp)];
                    }
                }
            }

            $list[] = [
                'id'              => (int) $sub->id,
                'student_name'    => (string) ($stu?->full_name ?? 'Siswa'),
                'classroom_name'  => (string) ($stu?->classroom?->class_name ?? $stu?->classroom?->name ?? ''),
                'submission_text' => (string) ($sub->submission_text ?? ''),
                'files'           => $files,
                'status'          => (string) $sub->status,
                'score'           => $sub->score !== null ? (float) $sub->score : null,
                'feedback'        => $sub->feedback,
                'submitted_at'    => $sub->submitted_at ? $sub->submitted_at->format('d M Y H:i') : null,
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'assignment' => [
                    'id'          => (int) $assignment->id,
                    'title'       => (string) $assignment->title,
                    'course_name' => (string) ($assignment->course?->course_name ?: $assignment->course?->name ?: ''),
                    'max_score'   => (float) ($assignment->max_score ?? 100),
                ],
                'submissions' => $list,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/lms/submissions/{submission}/grade
     */
    public function gradeSubmission(Request $request, LmsSubmission $submission): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $submission->loadMissing('assignment.course');
        $course = $submission->assignment?->course;

        if (!$teacher || !$course || !$this->ownsCourse($request, $teacher, $course)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'score'    => 'required|numeric|min:0|max:100',
            'feedback' => 'nullable|string|max:1000',
        ]);

        $submission->update([
            'score'     => (float) $validated['score'],
            'feedback'  => $validated['feedback'] ?? null,
            'status'    => 'graded',
            'graded_at' => now(),
            'graded_by' => $request->user()->id,
        ]);

        try {
            app(GradeService::class)->syncSubmissionToGrade($submission);
        } catch (\Throwable $e) {
            Log::warning('Teacher mobile gradeSubmission sync error: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Nilai tugas berhasil disimpan.',
            'data'    => [
                'id'       => (int) $submission->id,
                'score'    => (float) $submission->score,
                'feedback' => $submission->feedback,
                'status'   => $submission->status,
            ],
        ]);
    }

    /**
     * GET /api/v1/teacher/mentoring
     */
    public function mentoringOverview(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Guru.'], 403);
        }

        $tIds = $this->teacherIdsFor($request, $teacher);
        $activeYear = AcademicYear::where('is_active', true)->first();

        $pklList = [];
        if (Schema::hasTable('pkl_placements')) {
            $placements = PklPlacement::with(['student.classroom', 'dudi'])
                ->withCount([
                    'logs as total_logs_count',
                    'logs as pending_logs_count' => fn ($q) => $q->where('status', 'pending'),
                ])
                ->whereIn('teacher_id', $tIds)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->orderByDesc('pending_logs_count')
                ->orderByDesc('id')
                ->get();

            $pklList = $placements->map(fn (PklPlacement $p) => [
                'id'                 => (int) $p->id,
                'student_name'       => (string) ($p->student?->full_name ?? 'Siswa'),
                'classroom_name'     => (string) ($p->student?->classroom?->class_name ?? $p->student?->classroom?->name ?? ''),
                'dudi_name'          => (string) ($p->dudi?->name ?? $p->company_name ?? 'Mitra DUDI'),
                'total_logs_count'   => (int) $p->total_logs_count,
                'pending_logs_count' => (int) $p->pending_logs_count,
            ])->values()->all();
        }

        $fpList = [];
        if (Schema::hasTable('final_projects')) {
            $projects = FinalProject::with(['student.classroom', 'student.school'])
                ->withCount([
                    'logs as total_logs_count',
                    'logs as pending_logs_count' => fn ($q) => $q->where('status', 'pending'),
                ])
                ->where(function ($q) use ($tIds) {
                    $q->whereIn('advisor_id', $tIds)->orWhereIn('examiner_id', $tIds);
                })
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->orderByDesc('pending_logs_count')
                ->latest()
                ->get();

            $fpList = $projects->map(fn (FinalProject $fp) => [
                'id'                 => (int) $fp->id,
                'title'              => (string) $fp->title,
                'student_name'       => (string) ($fp->student?->full_name ?? 'Siswa'),
                'classroom_name'     => (string) ($fp->student?->classroom?->class_name ?? $fp->student?->classroom?->name ?? ''),
                'current_stage'      => (string) ($fp->current_stage ?? 'proposal'),
                'status'             => (string) ($fp->status ?? 'active'),
                'total_logs_count'   => (int) $fp->total_logs_count,
                'pending_logs_count' => (int) $fp->pending_logs_count,
                'is_advisor'         => in_array((int) $fp->advisor_id, $tIds, true),
            ])->values()->all();
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'pkl_placements' => $pklList,
                'final_projects' => $fpList,
            ],
        ]);
    }

    /**
     * GET /api/v1/teacher/pkl/{placement}
     */
    public function pklDetail(Request $request, PklPlacement $placement): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $tIds = $this->teacherIdsFor($request, $teacher);
        if (!$teacher || !in_array((int) $placement->teacher_id, $tIds, true)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $placement->load(['student.classroom', 'dudi', 'logs' => fn ($q) => $q->orderByDesc('log_date')]);

        return response()->json([
            'success' => true,
            'data'    => [
                'id'             => (int) $placement->id,
                'student_name'   => (string) ($placement->student?->full_name ?? 'Siswa'),
                'classroom_name' => (string) ($placement->student?->classroom?->class_name ?? $placement->student?->classroom?->name ?? ''),
                'dudi_name'      => (string) ($placement->dudi?->name ?? $placement->company_name ?? 'Mitra DUDI'),
                'logs'           => $placement->logs->map(fn (PklLog $l) => [
                    'id'           => (int) $l->id,
                    'log_date'     => $l->log_date ? $l->log_date->format('d M Y') : '',
                    'activity'     => (string) $l->activity,
                    'status'       => (string) $l->status,
                    'mentor_notes' => $l->mentor_notes,
                    'photo_url'    => $l->photo_url,
                ])->values()->all(),
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/pkl/{placement}/logs/{log}/review
     */
    public function reviewPklLog(Request $request, PklPlacement $placement, PklLog $log): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $tIds = $this->teacherIdsFor($request, $teacher);
        if (!$teacher || !in_array((int) $placement->teacher_id, $tIds, true) || (int) $log->pkl_placement_id !== (int) $placement->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'action'       => 'required|in:approved,rejected',
            'mentor_notes' => 'nullable|string|max:1000',
        ]);

        if ($validated['action'] === 'rejected' && trim((string) ($validated['mentor_notes'] ?? '')) === '') {
            return response()->json(['success' => false, 'message' => 'Catatan revisi wajib diisi saat menolak jurnal.'], 422);
        }

        $placement->loadMissing('student');
        if ($validated['action'] === 'approved') {
            $log->update([
                'status'       => 'approved',
                'mentor_notes' => $validated['mentor_notes'] ?? null,
                'approved_at'  => now(),
            ]);
            if ($placement->student && $placement->student->user_id) {
                try {
                    ReputationLog::log(
                        $placement->student->user_id,
                        10,
                        'pkl_log_approved',
                        'Logbook PKL disetujui Pembimbing',
                        $log
                    );
                } catch (\Throwable $e) {
                    Log::warning('Teacher approve PKL rep error: ' . $e->getMessage());
                }
            }
        } else {
            $log->update([
                'status'       => 'rejected',
                'mentor_notes' => $validated['mentor_notes'],
                'approved_at'  => null,
            ]);
            if ($placement->student && $placement->student->user_id) {
                try {
                    Notification::create([
                        'user_id'       => $placement->student->user_id,
                        'title'         => '⚠️ Jurnal PKL Perlu Direvisi',
                        'message'       => 'Catatan pembimbing: ' . $validated['mentor_notes'],
                        'type'          => 'warning',
                        'related_model' => 'PklLog',
                        'related_id'    => $log->id,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Teacher reject PKL notif error: ' . $e->getMessage());
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => $validated['action'] === 'approved' ? 'Logbook PKL berhasil disetujui (ACC).' : 'Catatan revisi berhasil dikirim.',
        ]);
    }

    /**
     * GET /api/v1/teacher/final-projects/{project}
     */
    public function finalProjectDetail(Request $request, FinalProject $project): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $tIds = $this->teacherIdsFor($request, $teacher);
        if (!$teacher || (!in_array((int) $project->advisor_id, $tIds, true) && !in_array((int) $project->examiner_id, $tIds, true))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $project->load(['student.classroom', 'logs' => fn ($q) => $q->orderByDesc('log_date')]);

        return response()->json([
            'success' => true,
            'data'    => [
                'id'             => (int) $project->id,
                'title'          => (string) $project->title,
                'student_name'   => (string) ($project->student?->full_name ?? 'Siswa'),
                'classroom_name' => (string) ($project->student?->classroom?->class_name ?? $project->student?->classroom?->name ?? ''),
                'current_stage'  => (string) ($project->current_stage ?? 'proposal'),
                'status'         => (string) ($project->status ?? 'active'),
                'is_advisor'     => in_array((int) $project->advisor_id, $tIds, true),
                'logs'           => $project->logs->map(fn (FinalProjectLog $l) => [
                    'id'               => (int) $l->id,
                    'log_date'         => $l->log_date ? $l->log_date->format('d M Y') : '',
                    'stage'            => (string) ($l->stage ?? ''),
                    'activity'         => (string) $l->activity,
                    'status'           => (string) $l->status,
                    'advisor_feedback' => $l->advisor_feedback,
                    'file_url'         => $this->resolvePublicFileUrl($l->documentation_file),
                ])->values()->all(),
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/final-projects/{project}/logs/{log}/review
     */
    public function reviewFinalProjectLog(Request $request, FinalProject $project, FinalProjectLog $log): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        $tIds = $this->teacherIdsFor($request, $teacher);
        if (!$teacher || !in_array((int) $project->advisor_id, $tIds, true) || (int) $log->final_project_id !== (int) $project->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'status'           => 'required|in:approved,rejected',
            'advisor_feedback' => 'required|string|max:1000',
        ]);

        $log->update([
            'status'           => $validated['status'],
            'advisor_feedback' => $validated['advisor_feedback'],
        ]);

        if ($validated['status'] === 'approved') {
            $stages = FinalProject::getStages();
            $curStage = $project->current_stage;
            if (isset($stages[$curStage]['next']) && $stages[$curStage]['next'] !== null) {
                $project->update(['current_stage' => $stages[$curStage]['next']]);
            }
            try {
                ReputationLog::log(
                    $request->user()->id,
                    15,
                    'final_project_mentoring',
                    'Membimbing jurnal Tugas Akhir: ' . $project->title,
                    $project
                );
            } catch (\Throwable $e) {
                Log::warning('Teacher FP rep error: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Review bimbingan Tugas Akhir berhasil disimpan.',
        ]);
    }
}
