<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\SpaceController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\StudentMobileController;
use App\Http\Controllers\Api\V1\StudentLmsMobileController;
use App\Http\Controllers\Api\V1\StudentAiMobileController;
use App\Http\Controllers\Api\V1\StudentAcademicMobileController;
use App\Http\Controllers\Api\V1\StudentCbtMobileController;
use App\Http\Controllers\Api\V1\StudentPklMobileController;
use App\Http\Controllers\Api\V1\StudentUtilityMobileController;
use App\Http\Controllers\Api\V1\StudentCounselingMobileController;
use App\Http\Controllers\Api\V1\StudentFinalProjectMobileController;
use App\Http\Controllers\Api\V1\StudentGrowthMobileController;
use App\Http\Controllers\Api\V1\StudentPortfolioMobileController;
use App\Http\Controllers\Api\V1\StudentExtrasMobileController;
use App\Http\Controllers\Api\V1\StudentSimLabMobileController;
use App\Http\Controllers\Api\V1\TeacherAcademicManageMobileController;
use App\Http\Controllers\Api\V1\TeacherCbtManageMobileController;
use App\Http\Controllers\Api\V1\TeacherFinalExtrasMobileController;
use App\Http\Controllers\Api\V1\TeacherHomeroomAdvisorMobileController;
use App\Http\Controllers\Api\V1\TeacherLmsAdvancedMobileController;
use App\Http\Controllers\Api\V1\TeacherLmsManageMobileController;
use App\Http\Controllers\Api\V1\TeacherMobileController;
use App\Http\Controllers\Api\V1\TeacherProductivityMobileController;
use App\Http\Controllers\Api\V1\TeacherWorkMobileController;
use App\Http\Controllers\Api\V1\ParentMobileController;
use App\Http\Controllers\Api\V1\ExecutiveMobileController;
use App\Http\Controllers\Api\V1\CircleMobileController;

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected routes (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Space - Groups/Squads
    Route::get('/space/groups', [SpaceController::class, 'groups']);
    Route::get('/space/groups/{group}', [SpaceController::class, 'showGroup']);
    Route::post('/space/groups/{group}/threads', [SpaceController::class, 'storeGroupThread']);

    // Space - Wall Publik
    Route::get('/space/threads', [SpaceController::class, 'threads']);
    Route::post('/space/threads', [SpaceController::class, 'storeThread']);
    Route::get('/space/threads/{thread}', [SpaceController::class, 'showThread']);
    Route::put('/space/threads/{thread}', [SpaceController::class, 'updateThread']);
    Route::delete('/space/threads/{thread}', [SpaceController::class, 'destroyThread']);

    // Space - Interactions
    Route::post('/space/threads/{thread}/replies', [SpaceController::class, 'storeReply']);
    Route::delete('/space/replies/{reply}', [SpaceController::class, 'destroyReply']);
    Route::post('/space/threads/{thread}/like', [SpaceController::class, 'toggleLike']);
    Route::post('/space/threads/{thread}/reactions', [SpaceController::class, 'toggleReaction']);
    Route::post('/space/replies/{reply}/reactions', [SpaceController::class, 'toggleReplyReaction']);
    Route::post('/space/polls/{poll}/vote', [SpaceController::class, 'votePoll']);

    // Notifications
    Route::post('/notifications/device-token', [NotificationController::class, 'registerToken']);
    Route::post('/notifications/device-token/unregister', [NotificationController::class, 'unregisterToken']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);

    // Student Mobile App (Fase 1 & Fase 2 LMS)
    Route::prefix('student')->group(function () {
        Route::get('/dashboard', [StudentMobileController::class, 'dashboard']);
        Route::get('/schedule', [StudentMobileController::class, 'schedule']);
        Route::get('/attendance', [StudentMobileController::class, 'attendance']);
        Route::get('/announcements', [StudentMobileController::class, 'announcements']);

        // LMS Materi, Tugas & Kuis
        Route::get('/lms/courses', [StudentLmsMobileController::class, 'courses']);
        Route::get('/lms/courses/{course}', [StudentLmsMobileController::class, 'showCourse']);
        Route::post('/lms/materials/{material}/complete', [StudentLmsMobileController::class, 'completeMaterial']);
        Route::post('/lms/assignments/{assignment}/submit', [StudentLmsMobileController::class, 'submitAssignment']);
        Route::post('/lms/quizzes/{quiz}/start', [StudentLmsMobileController::class, 'startQuiz']);
        Route::post('/lms/quizzes/attempts/{attempt}/submit', [StudentLmsMobileController::class, 'submitQuiz']);
        Route::post('/lms/courses/{course}/meeting/join', [StudentLmsMobileController::class, 'joinMeeting']);
        Route::post('/lms/courses/{course}/meeting/leave', [StudentLmsMobileController::class, 'leaveMeeting']);
        Route::post('/lms/courses/{course}/meeting/sync', [StudentLmsMobileController::class, 'syncMeeting']);
        Route::get('/lms/courses/{course}/discussions', [StudentLmsMobileController::class, 'discussions']);
        Route::post('/lms/courses/{course}/discussions', [StudentLmsMobileController::class, 'storeDiscussion']);
        Route::get('/lms/courses/{course}/discussions/{discussion}', [StudentLmsMobileController::class, 'showDiscussion']);
        Route::put('/lms/courses/{course}/discussions/{discussion}', [StudentLmsMobileController::class, 'updateDiscussion']);
        Route::post('/lms/courses/{course}/discussions/{discussion}/reply', [StudentLmsMobileController::class, 'replyDiscussion']);

        // Pembda AI Tutor (Fase 3)
        Route::get('/ai/overview', [StudentAiMobileController::class, 'overview']);
        Route::post('/ai/conversations', [StudentAiMobileController::class, 'newConversation']);
        Route::post('/ai/send', [StudentAiMobileController::class, 'sendMessage']);

        // Nilai, Rapor & Riwayat CBT (Fase 4) + Pemutar Ujian CBT Native
        Route::get('/grades', [StudentAcademicMobileController::class, 'grades']);
        Route::get('/cbt/history', [StudentAcademicMobileController::class, 'cbtHistory']);
        Route::get('/cbt/exams/{exam}', [StudentCbtMobileController::class, 'show']);
        Route::post('/cbt/exams/{exam}/start', [StudentCbtMobileController::class, 'start']);
        Route::post('/cbt/sessions/{session}/save-answer', [StudentCbtMobileController::class, 'saveAnswer']);
        Route::post('/cbt/sessions/{session}/tab-switch', [StudentCbtMobileController::class, 'tabSwitch']);
        Route::get('/cbt/sessions/{session}/heartbeat', [StudentCbtMobileController::class, 'heartbeat']);
        Route::post('/cbt/sessions/{session}/submit', [StudentCbtMobileController::class, 'submit']);
        Route::get('/cbt/sessions/{session}/review', [StudentCbtMobileController::class, 'review']);

        // Absensi GPS & PKL (SMK)
        Route::post('/attendance/gps-scan', [AttendanceController::class, 'handleGpsScan']);
        Route::get('/pkl', [StudentPklMobileController::class, 'overview']);
        Route::post('/pkl/log', [StudentPklMobileController::class, 'storeLog']);

        // Tagihan SPP & Kalender Pendidikan
        Route::get('/billing', [StudentUtilityMobileController::class, 'billing']);
        Route::get('/calendar', [StudentUtilityMobileController::class, 'calendar']);

        // Konseling BK & Prestasi Siswa
        Route::get('/counseling', [StudentCounselingMobileController::class, 'overview']);
        Route::post('/achievements', [StudentCounselingMobileController::class, 'storeAchievement']);

        // Tugas Akhir (Penelitian SMA & Project SMK)
        Route::get('/final-project', [StudentFinalProjectMobileController::class, 'overview']);
        Route::post('/final-project/propose', [StudentFinalProjectMobileController::class, 'propose']);
        Route::post('/final-project/revise', [StudentFinalProjectMobileController::class, 'revise']);
        Route::post('/final-project/log', [StudentFinalProjectMobileController::class, 'storeLog']);
        Route::get('/final-project/archive', [StudentFinalProjectMobileController::class, 'archive']);

        // Ekstrakurikuler & Sertifikat LMS
        Route::get('/extracurriculars', [StudentGrowthMobileController::class, 'extracurriculars']);
        Route::post('/extracurriculars/{extracurricular}/claim', [StudentGrowthMobileController::class, 'claimExtracurricular']);
        Route::get('/lms/certificates', [StudentGrowthMobileController::class, 'certificates']);
        Route::post('/lms/courses/{course}/claim-certificate', [StudentGrowthMobileController::class, 'claimCertificate']);

        // DNA Akademik 360° & Digital Skill Passport
        Route::get('/dna', [StudentPortfolioMobileController::class, 'dnaOverview']);
        Route::post('/dna/diagnostic', [StudentPortfolioMobileController::class, 'saveDiagnostic']);
        Route::post('/dna/generate-ai', [StudentPortfolioMobileController::class, 'generateDnaAi']);
        Route::get('/skill-passport', [StudentPortfolioMobileController::class, 'skillPassport']);

        // Paket Pelengkap: Surat Edaran, Hall of Fame, Survei, OSIS & Pengaturan Akun
        Route::get('/letters', [StudentExtrasMobileController::class, 'letters']);
        Route::get('/letters/{id}', [StudentExtrasMobileController::class, 'showLetter']);
        Route::get('/leaderboard', [StudentExtrasMobileController::class, 'leaderboard']);
        Route::get('/surveys', [StudentExtrasMobileController::class, 'surveys']);
        Route::get('/surveys/{survey}', [StudentExtrasMobileController::class, 'showSurvey']);
        Route::post('/surveys/{survey}/submit', [StudentExtrasMobileController::class, 'submitSurvey']);
        Route::get('/osis', [StudentExtrasMobileController::class, 'osisOverview']);
        Route::post('/osis/vote', [StudentExtrasMobileController::class, 'osisVote']);
        Route::get('/account', [StudentExtrasMobileController::class, 'accountInfo']);
        Route::post('/account/update', [StudentExtrasMobileController::class, 'updateAccount']);

        // Simulator LAB (Visual Lab Boards & 70+ Virtual Labs)
        Route::get('/simlab', [StudentSimLabMobileController::class, 'index']);
        Route::get('/simlab/{slug}', [StudentSimLabMobileController::class, 'show']);
        Route::post('/simlab/{lab}/complete-challenge', [StudentSimLabMobileController::class, 'completeChallenge']);
    });

    // Teacher Mobile App (Mode Guru)
    Route::prefix('teacher')->group(function () {
        Route::get('/dashboard', [TeacherMobileController::class, 'dashboard']);
        Route::get('/schedules', [TeacherMobileController::class, 'schedules']);
        Route::get('/attendance/self', [TeacherMobileController::class, 'selfAttendance']);
        Route::post('/attendance/gps-scan', [TeacherMobileController::class, 'gpsScan']);
        Route::get('/kbm-attendance', [TeacherMobileController::class, 'kbmAttendanceIndex']);
        Route::post('/kbm-attendance', [TeacherMobileController::class, 'kbmAttendanceStore']);

        // LMS, PembdaTEMU Host & Penilaian Tugas + Kelola Course/Materi/Tugas/Quiz
        Route::get('/lms/form-options', [TeacherLmsManageMobileController::class, 'formOptions']);
        Route::get('/lms/courses', [TeacherWorkMobileController::class, 'courses']);
        Route::post('/lms/courses', [TeacherLmsManageMobileController::class, 'storeCourse']);
        Route::get('/lms/courses/{course}/manage', [TeacherLmsManageMobileController::class, 'showCourse']);
        Route::put('/lms/courses/{course}', [TeacherLmsAdvancedMobileController::class, 'updateCourse']);
        Route::get('/lms/courses/{course}/monitoring', [TeacherLmsAdvancedMobileController::class, 'courseMonitoring']);
        Route::post('/lms/courses/{course}/monitoring/notify', [TeacherLmsAdvancedMobileController::class, 'sendMonitoringAction']);
        Route::get('/lms/share-options', [TeacherLmsAdvancedMobileController::class, 'shareOptions']);
        Route::post('/lms/courses/{course}/share', [TeacherLmsAdvancedMobileController::class, 'shareCourse']);
        Route::get('/lms/courses/{course}/discussions', [TeacherLmsAdvancedMobileController::class, 'discussions']);
        Route::post('/lms/courses/{course}/discussions', [TeacherLmsAdvancedMobileController::class, 'storeDiscussion']);
        Route::get('/lms/courses/{course}/discussions/{discussion}', [TeacherLmsAdvancedMobileController::class, 'showDiscussion']);
        Route::post('/lms/courses/{course}/discussions/{discussion}/reply', [TeacherLmsAdvancedMobileController::class, 'replyDiscussion']);
        Route::post('/lms/courses/{course}/discussions/{discussion}/toggle-pin', [TeacherLmsAdvancedMobileController::class, 'togglePinDiscussion']);
        Route::post('/lms/courses/{course}/discussions/{discussion}/toggle-lock', [TeacherLmsAdvancedMobileController::class, 'toggleLockDiscussion']);
        Route::post('/lms/courses/{course}/discussions/{discussion}/replies/{reply}/best-answer', [TeacherLmsAdvancedMobileController::class, 'markBestAnswer']);
        Route::delete('/lms/courses/{course}/discussions/{discussion}', [TeacherLmsAdvancedMobileController::class, 'destroyDiscussion']);
        Route::post('/lms/courses/{course}/modules', [TeacherLmsManageMobileController::class, 'storeModule']);
        Route::delete('/lms/modules/{module}', [TeacherLmsManageMobileController::class, 'destroyModule']);
        Route::post('/lms/courses/{course}/materials', [TeacherLmsManageMobileController::class, 'storeMaterial']);
        Route::put('/lms/materials/{material}', [TeacherLmsAdvancedMobileController::class, 'updateMaterial']);
        Route::delete('/lms/materials/{material}', [TeacherLmsManageMobileController::class, 'destroyMaterial']);
        Route::post('/lms/courses/{course}/assignments', [TeacherLmsManageMobileController::class, 'storeAssignment']);
        Route::put('/lms/assignments/{assignment}', [TeacherLmsAdvancedMobileController::class, 'updateAssignment']);
        Route::delete('/lms/assignments/{assignment}', [TeacherLmsManageMobileController::class, 'destroyAssignment']);
        Route::post('/lms/courses/{course}/quizzes', [TeacherLmsManageMobileController::class, 'storeQuiz']);
        Route::get('/lms/quizzes/{quiz}', [TeacherLmsManageMobileController::class, 'showQuiz']);
        Route::post('/lms/quizzes/{quiz}/toggle-publish', [TeacherLmsManageMobileController::class, 'toggleQuizPublish']);
        Route::post('/lms/quizzes/{quiz}/questions', [TeacherLmsManageMobileController::class, 'storeQuizQuestion']);
        Route::delete('/lms/quiz-questions/{question}', [TeacherLmsManageMobileController::class, 'destroyQuizQuestion']);
        Route::post('/lms/courses/{course}/meeting/start', [TeacherWorkMobileController::class, 'startMeeting']);
        Route::post('/lms/courses/{course}/meeting/schedule', [TeacherLmsManageMobileController::class, 'scheduleMeeting']);
        Route::post('/lms/courses/{course}/meeting/join', [TeacherWorkMobileController::class, 'joinMeeting']);
        Route::post('/lms/courses/{course}/meeting/stop', [TeacherWorkMobileController::class, 'stopMeeting']);
        Route::post('/lms/courses/{course}/meeting/sync', [TeacherWorkMobileController::class, 'syncMeeting']);
        Route::get('/lms/assignments', [TeacherWorkMobileController::class, 'assignments']);
        Route::get('/lms/assignments/{assignment}/submissions', [TeacherWorkMobileController::class, 'assignmentSubmissions']);
        Route::post('/lms/submissions/{submission}/grade', [TeacherWorkMobileController::class, 'gradeSubmission']);

        // Bimbingan PKL (SMK) & Tugas Akhir (SMA/SMK)
        Route::get('/mentoring', [TeacherWorkMobileController::class, 'mentoringOverview']);
        Route::get('/pkl/{placement}', [TeacherWorkMobileController::class, 'pklDetail']);
        Route::post('/pkl/{placement}/logs/{log}/review', [TeacherWorkMobileController::class, 'reviewPklLog']);
        Route::get('/final-projects/{project}', [TeacherWorkMobileController::class, 'finalProjectDetail']);
        Route::post('/final-projects/{project}/logs/{log}/review', [TeacherWorkMobileController::class, 'reviewFinalProjectLog']);

        // CBT Guru, Input Nilai & Catatan Perkembangan/BK
        Route::get('/cbt/exams', [TeacherAcademicManageMobileController::class, 'cbtIndex']);
        Route::post('/cbt/exams', [TeacherAcademicManageMobileController::class, 'cbtStore']);
        Route::get('/cbt/exams/{exam}', [TeacherAcademicManageMobileController::class, 'cbtShow']);
        Route::post('/cbt/exams/{exam}/questions', [TeacherAcademicManageMobileController::class, 'cbtStoreQuestion']);
        Route::delete('/cbt/exams/{exam}/questions/{question}', [TeacherAcademicManageMobileController::class, 'cbtDestroyQuestion']);
        Route::post('/cbt/exams/{exam}/toggle-status', [TeacherAcademicManageMobileController::class, 'cbtToggleStatus']);
        Route::post('/cbt/exams/{exam}/batch-start', [TeacherCbtManageMobileController::class, 'examBatchStart']);
        Route::post('/cbt/exams/{exam}/import-bank', [TeacherCbtManageMobileController::class, 'importBankToExam']);
        Route::get('/cbt/exams/{exam}/results', [TeacherCbtManageMobileController::class, 'examResults']);
        Route::post('/cbt/exams/{exam}/sync-grades', [TeacherCbtManageMobileController::class, 'syncGrades']);
        Route::post('/cbt/answers/{answer}/grade', [TeacherCbtManageMobileController::class, 'gradeEssayStore']);
        Route::get('/cbt/banks', [TeacherCbtManageMobileController::class, 'bankIndex']);
        Route::post('/cbt/banks', [TeacherCbtManageMobileController::class, 'bankStore']);
        Route::get('/cbt/banks/{bank}', [TeacherCbtManageMobileController::class, 'bankShow']);
        Route::post('/cbt/banks/{bank}/questions', [TeacherCbtManageMobileController::class, 'bankStoreQuestion']);
        Route::post('/cbt/banks/{bank}/ai-generate', [TeacherCbtManageMobileController::class, 'aiGenerateQuestions']);
        Route::post('/cbt/banks/{bank}/assign-to-lms', [TeacherCbtManageMobileController::class, 'assignBankToLms']);
        Route::delete('/cbt/questions/{question}', [TeacherCbtManageMobileController::class, 'questionDestroy']);
        Route::get('/grades/form', [TeacherAcademicManageMobileController::class, 'gradesForm']);
        Route::post('/grades/store', [TeacherAcademicManageMobileController::class, 'gradesStore']);
        Route::get('/counseling', [TeacherAcademicManageMobileController::class, 'counselingIndex']);
        Route::post('/counseling', [TeacherAcademicManageMobileController::class, 'counselingStore']);

        // Wali Kelas (Rapor, Dispensasi CBT, Monitoring LMS, Tagihan Siswa)
        Route::get('/homeroom/report-cards', [TeacherHomeroomAdvisorMobileController::class, 'reportCards']);
        Route::post('/homeroom/report-cards/generate', [TeacherHomeroomAdvisorMobileController::class, 'generateReportCards']);
        Route::get('/homeroom/report-cards/{reportCard}', [TeacherHomeroomAdvisorMobileController::class, 'showReportCard']);
        Route::put('/homeroom/report-cards/{reportCard}', [TeacherHomeroomAdvisorMobileController::class, 'updateReportCardNotes']);
        Route::post('/homeroom/report-cards/{reportCard}/finalize', [TeacherHomeroomAdvisorMobileController::class, 'finalizeReportCard']);
        Route::post('/homeroom/report-cards/{reportCard}/publish', [TeacherHomeroomAdvisorMobileController::class, 'publishReportCard']);

        Route::get('/homeroom/cbt-dispensations', [TeacherHomeroomAdvisorMobileController::class, 'cbtDispensations']);
        Route::post('/homeroom/cbt-dispensations/exams/{exam}/students/{student}/grant', [TeacherHomeroomAdvisorMobileController::class, 'grantCbtDispensation']);
        Route::post('/homeroom/cbt-dispensations/exams/{exam}/students/{student}/revoke', [TeacherHomeroomAdvisorMobileController::class, 'revokeCbtDispensation']);

        Route::get('/homeroom/lms', [TeacherHomeroomAdvisorMobileController::class, 'homeroomLms']);
        Route::post('/homeroom/lms/motivate', [TeacherHomeroomAdvisorMobileController::class, 'sendHomeroomMotivation']);

        Route::get('/homeroom/billings', [TeacherHomeroomAdvisorMobileController::class, 'studentBillings']);

        // Pembina Ekstrakurikuler
        Route::get('/extracurriculars', [TeacherHomeroomAdvisorMobileController::class, 'extracurriculars']);
        Route::get('/extracurriculars/{extracurricular}', [TeacherHomeroomAdvisorMobileController::class, 'showExtracurricular']);
        Route::post('/extracurriculars/members/{member}/approve', [TeacherHomeroomAdvisorMobileController::class, 'approveExtracurricularMember']);
        Route::delete('/extracurriculars/members/{member}', [TeacherHomeroomAdvisorMobileController::class, 'removeExtracurricularMember']);
        Route::post('/extracurriculars/{extracurricular}/activities', [TeacherHomeroomAdvisorMobileController::class, 'addExtracurricularActivity']);
        Route::post('/extracurriculars/members/{member}/grade', [TeacherHomeroomAdvisorMobileController::class, 'gradeExtracurricularMember']);

        // Fase 4: Tugas Akhir Siap Sidang & Nilai Penguji, Monitoring Kunjungan DUDI PKL, & Rapor Mapel Tambahan
        Route::post('/final-projects/{project}/ready', [TeacherFinalExtrasMobileController::class, 'markReadyForExam']);
        Route::get('/final-projects/exams', [TeacherFinalExtrasMobileController::class, 'examProjectsIndex']);
        Route::post('/final-projects/{project}/grade', [TeacherFinalExtrasMobileController::class, 'gradeProject']);

        Route::get('/pkl-monitorings', [TeacherFinalExtrasMobileController::class, 'pklMonitoringsIndex']);
        Route::get('/pkl-monitorings/{dudi}', [TeacherFinalExtrasMobileController::class, 'pklMonitoringShow']);
        Route::post('/pkl-monitorings/{dudi}', [TeacherFinalExtrasMobileController::class, 'pklMonitoringStore']);

        Route::get('/homeroom/additional-reports', [TeacherFinalExtrasMobileController::class, 'additionalReportIndex']);
        Route::post('/homeroom/additional-reports/subjects', [TeacherFinalExtrasMobileController::class, 'additionalReportStoreSubject']);
        Route::get('/homeroom/additional-reports/{period}/subjects/{subject}/scores', [TeacherFinalExtrasMobileController::class, 'additionalReportScores']);
        Route::post('/homeroom/additional-reports/{period}/subjects/{subject}/scores', [TeacherFinalExtrasMobileController::class, 'additionalReportSaveScores']);
        Route::post('/homeroom/additional-reports/{period}/finalize', [TeacherFinalExtrasMobileController::class, 'additionalReportFinalize']);
        Route::post('/homeroom/additional-reports/{period}/reopen', [TeacherFinalExtrasMobileController::class, 'additionalReportReopen']);

        // Fase 5: Cuti Pegawai Mandiri, Prestasi Siswa, DNA 360° Guru, & AI RPP Generator
        Route::get('/leaves', [TeacherProductivityMobileController::class, 'leavesIndex']);
        Route::post('/leaves', [TeacherProductivityMobileController::class, 'leavesStore']);
        Route::get('/achievements', [TeacherProductivityMobileController::class, 'achievementsIndex']);
        Route::post('/achievements/{achievement}/justify', [TeacherProductivityMobileController::class, 'justifyAchievement']);
        Route::get('/dna', [TeacherProductivityMobileController::class, 'dnaIndex']);
        Route::get('/dna/{student}', [TeacherProductivityMobileController::class, 'dnaShow']);
        Route::post('/dna/{student}/generate-ai', [TeacherProductivityMobileController::class, 'dnaGenerateAi']);
        Route::post('/ai/lesson-plan', [TeacherProductivityMobileController::class, 'generateLessonPlan']);
    });

    // Parent Mobile App (Mode Orang Tua / Wali)
    Route::prefix('parent')->group(function () {
        Route::get('/dashboard', [ParentMobileController::class, 'dashboard']);
        Route::get('/children/{studentId}/academics', [ParentMobileController::class, 'academics']);
        Route::get('/children/{studentId}/attendance-schedule', [ParentMobileController::class, 'attendanceSchedule']);
        Route::get('/children/{studentId}/billing', [ParentMobileController::class, 'billing']);
        Route::get('/children/{studentId}/development', [ParentMobileController::class, 'development']);
    });

    // Executive Mobile App (Mode Ketua Yayasan & Super Admin)
    Route::prefix('executive')->group(function () {
        Route::get('/overview', [ExecutiveMobileController::class, 'overview']);
    });

    // PembdaCIRCLE Mobile (Portal Sosial & Talenta)
    Route::prefix('circle')->group(function () {
        Route::get('/feed', [CircleMobileController::class, 'feed']);
        Route::get('/communities', [CircleMobileController::class, 'communities']);
        Route::post('/communities/{community}/join', [CircleMobileController::class, 'joinCommunity']);
        Route::post('/communities/{community}/leave', [CircleMobileController::class, 'leaveCommunity']);
        Route::post('/posts', [CircleMobileController::class, 'storePost']);
        Route::post('/posts/{post}/delete', [CircleMobileController::class, 'destroyPost']);
        Route::delete('/posts/{post}', [CircleMobileController::class, 'destroyPost']);
        Route::post('/posts/{post}/react', [CircleMobileController::class, 'toggleReaction']);
        Route::get('/posts/{post}/comments', [CircleMobileController::class, 'comments']);
        Route::post('/posts/{post}/comments', [CircleMobileController::class, 'storeComment']);
        Route::post('/polls/{poll}/vote', [CircleMobileController::class, 'votePoll']);
        Route::post('/posts/{post}/battle-vote', [CircleMobileController::class, 'voteBattle']);
        Route::post('/posts/{post}/riddle-guess', [CircleMobileController::class, 'guessRiddle']);
        Route::post('/posts/{post}/pin', [CircleMobileController::class, 'togglePinPost']);
        Route::post('/posts/{post}/ai-insight', [CircleMobileController::class, 'aiInsight']);
        Route::post('/posts/{post}/ai-quiz-claim', [CircleMobileController::class, 'claimAiQuiz']);
        Route::post('/posts/{post}/ai-reply', [CircleMobileController::class, 'aiSmartReply']);
        Route::post('/ai-compose', [CircleMobileController::class, 'aiCompose']);
        Route::get('/profile/{userId?}', [CircleMobileController::class, 'profile'])->whereNumber('userId');
        Route::post('/profile/update', [CircleMobileController::class, 'updateProfile']);
        Route::post('/endorse', [CircleMobileController::class, 'storeEndorsement']);
        Route::post('/guestbook', [CircleMobileController::class, 'storeGuestbook']);
        Route::post('/guestbook/{entry}/delete', [CircleMobileController::class, 'destroyGuestbook']);
        Route::get('/leaderboard', [CircleMobileController::class, 'leaderboard']);
        Route::get('/messages/inbox', [CircleMobileController::class, 'inbox']);
        Route::get('/messages/conversation/{userId}', [CircleMobileController::class, 'conversation'])->whereNumber('userId');
        Route::post('/messages/send', [CircleMobileController::class, 'sendMessage']);
        Route::post('/messages/ai-assist', [CircleMobileController::class, 'aiChatAssist']);
        Route::get('/messages/search-users', [CircleMobileController::class, 'searchUsers']);
    });
});
