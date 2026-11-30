<?php

namespace App\Services;

use App\Models\FinalProject;
use App\Models\LmsCertificate;
use App\Models\PklGrade;
use App\Models\PklLog;
use App\Models\PklPlacement;
use App\Models\SimProject;
use App\Models\Student;
use App\Models\StudentAchievement;
use Illuminate\Support\Facades\Schema;

class SkillPassportService
{
    /**
     * Generate deterministic HMAC verification token for a student's public passport.
     */
    public function generateToken(Student $student): string
    {
        $payload = "pembdahub-passport:{$student->id}:{$student->nis}";
        return substr(hash_hmac('sha256', $payload, (string) config('app.key')), 0, 20);
    }

    /**
     * Verify public passport token using constant-time comparison.
     */
    public function verifyToken(Student $student, string $token): bool
    {
        $expected = $this->generateToken($student);
        return hash_equals($expected, $token);
    }

    /**
     * Build public verification URL and QR image URL for the student's Skill Passport.
     */
    public function getVerificationUrls(Student $student): array
    {
        $token = $this->generateToken($student);
        $publicUrl = route('public.passport.verify', [
            'student' => $student->id,
            'token'   => $token,
        ]);
        $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=6&data=' . urlencode($publicUrl);

        return [
            'token'        => $token,
            'public_url'   => $publicUrl,
            'qr_image_url' => $qrImageUrl,
        ];
    }

    /**
     * Aggregate all verified academic, vocational, and extracurricular portfolio data for a student.
     */
    public function getPassportData(Student $student): array
    {
        $student->loadMissing(['school', 'major', 'classroom', 'currentClassroom']);

        $regularClassroom = $student->currentClassroom
            ->first(fn($cls) => !$cls->is_combined && $cls->class_type !== 'gabungan')
            ?? $student->currentClassroom->first();

        $classroomName = $regularClassroom->class_name
            ?? $student->classroom->class_name
            ?? '-';

        // 1. LMS Certificates
        $certificates = collect();
        if (Schema::hasTable('lms_certificates')) {
            $certificates = LmsCertificate::where('student_id', $student->id)
                ->with('course.subject')
                ->orderByDesc('issued_at')
                ->get();
        }

        // 2. Final Projects (Project Akhir SMK / Penelitian Ilmiah SMA)
        $finalProjects = collect();
        if (Schema::hasTable('final_projects')) {
            $memberProjectIds = Schema::hasTable('final_project_members')
                ? \App\Models\FinalProjectMember::where('student_id', $student->id)->pluck('final_project_id')
                : collect();

            $finalProjects = FinalProject::where('student_id', $student->id)
                ->when($memberProjectIds->isNotEmpty(), fn($q) => $q->orWhereIn('id', $memberProjectIds))
                ->orderByDesc('updated_at')
                ->get();
        }

        // 3. PKL DUDI Placements & Approved Logs
        $pklPlacements = collect();
        if (Schema::hasTable('pkl_placements')) {
            $pklPlacements = PklPlacement::where('student_id', $student->id)
                ->with('dudi')
                ->orderByDesc('start_date')
                ->get()
                ->map(function ($placement) use ($student) {
                    $approvedLogsCount = Schema::hasTable('pkl_logs')
                        ? PklLog::where('student_id', $student->id)
                            ->where('pkl_placement_id', $placement->id)
                            ->where('status', 'approved')
                            ->count()
                        : 0;

                    $grade = Schema::hasTable('pkl_grades')
                        ? PklGrade::where('student_id', $student->id)->latest('id')->first()
                        : null;

                    $placement->approved_logs_count = $approvedLogsCount;
                    $placement->grade_record = $grade;
                    return $placement;
                });
        }

        // 4. Verified Student Achievements
        $achievements = collect();
        if (Schema::hasTable('student_achievements')) {
            $achievements = StudentAchievement::where('student_id', $student->id)
                ->whereIn('status', ['verified', 'approved'])
                ->orderByDesc('achievement_date')
                ->get();
        }

        // 5. Extracurricular Activities
        $extracurriculars = collect();
        if (Schema::hasTable('student_extracurricular_members')) {
            $extracurriculars = $student->extracurricularMembers()
                ->with('extracurricular')
                ->orderByDesc('created_at')
                ->get();
        }

        // 6. Simulator Lab Projects
        $simProjects = collect();
        if ($student->user_id && Schema::hasTable('sim_projects')) {
            $simProjects = SimProject::where('user_id', $student->user_id)
                ->orderByDesc('updated_at')
                ->take(8)
                ->get(['id', 'title', 'board_type', 'share_token', 'updated_at']);
        }

        // Skill Tags derived from major, courses, extracurriculars, and simulator projects
        $skillTags = collect();
        if ($student->major?->name) {
            $skillTags->push($student->major->name);
        }
        foreach ($certificates as $cert) {
            $subjectName = $cert->course?->subject?->name ?? $cert->course?->course_name;
            if ($subjectName) {
                $skillTags->push($subjectName);
            }
        }
        foreach ($extracurriculars as $ex) {
            if ($ex->extracurricular?->name) {
                $skillTags->push($ex->extracurricular->name);
            }
        }
        foreach ($simProjects as $sim) {
            if ($sim->board_type) {
                $skillTags->push(strtoupper($sim->board_type) . ' IoT/Elektronika');
            }
        }
        $skillTags = $skillTags->filter()->unique()->values()->take(12);

        $urls = $this->getVerificationUrls($student);

        return [
            'student'          => $student,
            'classroom_name'   => $classroomName,
            'certificates'     => $certificates,
            'final_projects'   => $finalProjects,
            'pkl_placements'   => $pklPlacements,
            'achievements'     => $achievements,
            'extracurriculars' => $extracurriculars,
            'sim_projects'     => $simProjects,
            'skill_tags'       => $skillTags,
            'verification'     => $urls,
            'summary'          => [
                'certificates_count' => $certificates->count(),
                'achievements_count' => $achievements->count(),
                'projects_count'     => $finalProjects->count() + $simProjects->count(),
                'pkl_count'          => $pklPlacements->count(),
            ],
        ];
    }
}
