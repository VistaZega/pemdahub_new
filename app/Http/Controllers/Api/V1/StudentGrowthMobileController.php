<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMember;
use App\Models\LmsCertificate;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsMaterialProgress;
use App\Models\Student;
use App\Services\ExtracurricularService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentGrowthMobileController extends Controller
{
    public function __construct(
        protected ExtracurricularService $ekskulService
    ) {
    }

    /**
     * Daftar keanggotaan ekskul siswa & katalog ekskul sekolah/yayasan.
     */
    public function extracurriculars(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $myMemberships = ExtracurricularMember::with([
            'extracurricular.school',
            'extracurricular.advisor',
            'extracurricular.activities' => fn ($q) => $q->take(3),
        ])
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get();

        foreach ($myMemberships as $membership) {
            if ($membership->extracurricular?->lms_course_id) {
                try {
                    $this->ekskulService->syncMemberExtraGrade($membership);
                    $membership->refresh();
                } catch (\Throwable $e) {
                    // Tetap lanjutkan jika sinkronisasi nilai sementara terkendala
                }
            }
        }

        $joinedIds = $myMemberships->pluck('extracurricular_id')->map(fn ($id) => (int) $id)->toArray();

        $availableEkskuls = Extracurricular::with(['school', 'advisor'])
            ->withCount(['activeMembers', 'activities'])
            ->where(function ($q) use ($student) {
                $q->where('school_id', $student->school_id)
                    ->orWhere('scope', 'yayasan')
                    ->orWhereNull('school_id');
            })
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN scope = 'yayasan' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'my_memberships' => $myMemberships->map(function (ExtracurricularMember $m) {
                    $ek = $m->extracurricular;
                    $advisorName = $ek?->advisor?->full_name ?? $ek?->advisor_name ?? '-';
                    return [
                        'id' => (int) $m->id,
                        'extracurricular_id' => (int) $m->extracurricular_id,
                        'name' => (string) ($ek?->name ?? 'Ekstrakurikuler'),
                        'category' => (string) ($ek?->category_label ?? $ek?->category ?? 'Umum'),
                        'scope' => (string) ($ek?->isFoundationLevel() ? 'yayasan' : 'school'),
                        'role' => (string) ($m->role ?? 'anggota'),
                        'section' => $m->section,
                        'status' => (string) ($m->status ?? 'approved'),
                        'joined_date' => $m->joined_date?->format('d M Y'),
                        'advisor_name' => (string) $advisorName,
                        'schedule_day_time' => $ek?->schedule_day_time,
                        'location' => $ek?->location,
                        'lms_course_id' => $ek?->lms_course_id ? (int) $ek->lms_course_id : null,
                        'final_score' => $m->final_score !== null ? (float) $m->final_score : null,
                        'predicate' => $m->predicate,
                        'grade_description' => $m->grade_description,
                        'certificate_code' => $m->certificate_code,
                        'can_claim_certificate' => $m->final_score !== null && (float) $m->final_score >= 60,
                        'recent_activities' => ($ek?->activities ?? collect())->map(fn ($act) => [
                            'title' => (string) ($act->title ?? $act->description ?? 'Kegiatan Ekskul'),
                            'activity_date' => $act->activity_date ? \Carbon\Carbon::parse($act->activity_date)->format('d M Y') : '-',
                        ])->values(),
                    ];
                })->values(),
                'available_ekskuls' => $availableEkskuls->map(function (Extracurricular $ek) use ($joinedIds) {
                    $sections = [];
                    foreach (($ek->section_list ?? []) as $k => $v) {
                        $sections[] = is_string($k) ? $k : (string) $v;
                    }
                    $advisorName = $ek->advisor?->full_name ?? $ek->advisor_name ?? '-';
                    return [
                        'id' => (int) $ek->id,
                        'name' => (string) $ek->name,
                        'category' => (string) $ek->category_label,
                        'scope' => $ek->isFoundationLevel() ? 'yayasan' : 'school',
                        'school_name' => (string) ($ek->isFoundationLevel() ? 'Tingkat Yayasan' : ($ek->school?->name ?? 'Unit Sekolah')),
                        'description' => $ek->description,
                        'schedule_day_time' => $ek->schedule_day_time,
                        'location' => $ek->location,
                        'advisor_name' => (string) $advisorName,
                        'available_sections' => array_values(array_unique(array_filter($sections))),
                        'active_members_count' => (int) ($ek->active_members_count ?? 0),
                        'activities_count' => (int) ($ek->activities_count ?? 0),
                        'is_joined' => in_array((int) $ek->id, $joinedIds, true),
                    ];
                })->values(),
            ],
        ]);
    }

    /**
     * Klaim / gabung anggota ekstrakurikuler.
     */
    public function claimExtracurricular(Request $request, Extracurricular $extracurricular): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        if (!$extracurricular->isFoundationLevel() && (int) $extracurricular->school_id !== (int) $student->school_id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda hanya dapat mendaftar ekstrakurikuler di unit sekolah Anda atau tingkat Yayasan.',
            ], 403);
        }

        $section = $request->input('section');
        $notes = $request->input('notes');
        $this->ekskulService->claimMembership($student, $extracurricular, 'anggota', $notes, $section);

        $sectionMsg = $section ? " (Section: {$section})" : '';

        return response()->json([
            'success' => true,
            'message' => "Selamat! Anda resmi terdaftar sebagai anggota {$extracurricular->name}{$sectionMsg} (+15 Poin Reputasi).",
        ], 201);
    }

    /**
     * Daftar sertifikat LMS siswa + kursus 100% yang siap diklaim.
     */
    public function certificates(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $certificates = LmsCertificate::where('student_id', $student->id)
            ->with(['course.subject', 'course.teacher.user'])
            ->latest('issued_at')
            ->get();

        $issuedCourseIds = $certificates->pluck('course_id')->map(fn ($id) => (int) $id)->toArray();

        $enrollments = LmsEnrollment::where('student_id', $student->id)
            ->whereIn('status', ['enrolled', 'in_progress', 'completed'])
            ->with(['lmsClass.course.subject'])
            ->get();

        $claimableCourses = [];
        $seenCourses = [];
        foreach ($enrollments as $enr) {
            $course = $enr->lmsClass?->course;
            if (!$course || isset($seenCourses[$course->id])) {
                continue;
            }
            $seenCourses[$course->id] = true;
            if (in_array((int) $course->id, $issuedCourseIds, true)) {
                continue;
            }
            $progress = (float) LmsMaterialProgress::getProgressForCourse($course->id, $student->id);
            if ($progress >= 100) {
                $claimableCourses[] = [
                    'course_id' => (int) $course->id,
                    'course_name' => (string) ($course->course_name ?: $course->name ?: 'Kursus LMS'),
                    'subject_name' => (string) ($course->subject?->name ?? 'Mata Pelajaran'),
                    'progress' => $progress,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'certificates' => $certificates->map(function (LmsCertificate $c) {
                    $teacher = $c->course?->teacher?->full_name ?? $c->course?->teacher?->user?->name ?? '-';
                    return [
                        'id' => (int) $c->id,
                        'certificate_code' => (string) $c->certificate_code,
                        'title' => (string) $c->title,
                        'course_id' => (int) $c->course_id,
                        'course_name' => (string) ($c->course?->course_name ?: $c->course?->name ?: '-'),
                        'subject_name' => (string) ($c->course?->subject?->name ?? 'LMS'),
                        'teacher_name' => (string) $teacher,
                        'final_progress' => (float) ($c->final_progress ?? 100),
                        'final_score' => $c->final_score !== null ? (float) $c->final_score : null,
                        'completed_at' => $c->completed_at?->format('d M Y'),
                        'issued_at' => $c->issued_at?->format('d M Y'),
                    ];
                })->values(),
                'claimable_courses' => array_values($claimableCourses),
            ],
        ]);
    }

    /**
     * Klaim sertifikat penyelesaian kursus LMS (progress >= 100%).
     */
    public function claimCertificate(Request $request, LmsCourse $course): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $progress = (float) LmsMaterialProgress::getProgressForCourse($course->id, $student->id);
        if ($progress < 100) {
            return response()->json([
                'success' => false,
                'message' => 'Progress belajar Anda belum 100%. Selesaikan seluruh materi terlebih dahulu.',
            ], 422);
        }

        $cert = LmsCertificate::issueForStudent($student, $course);
        if (!$cert) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menerbitkan sertifikat. Silakan coba lagi.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Selamat! Sertifikat penyelesaian kursus berhasil diterbitkan!',
        ], 201);
    }

    private function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        return Student::with(['school', 'classroom', 'major', 'user'])
            ->where('user_id', $user->id)
            ->first();
    }

    private function studentNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Data profil siswa tidak ditemukan.',
        ], 404);
    }
}
