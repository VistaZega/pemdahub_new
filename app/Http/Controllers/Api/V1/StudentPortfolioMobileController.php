<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentDiagnosticAssessment;
use App\Services\SkillPassportService;
use App\Services\StudentDnaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class StudentPortfolioMobileController extends Controller
{
    private const DIMENSION_LABELS = [
        'logic' => 'Logika & Analitik',
        'creative' => 'Kreativitas & Inovasi',
        'communication' => 'Komunikasi & Bahasa',
        'technical' => 'Teknis & Terapan',
        'social' => 'Sosial & Kepemimpinan',
        'discipline' => 'Disiplin & Ketekunan',
    ];

    public function __construct(
        protected StudentDnaService $dnaService,
        protected SkillPassportService $passportService
    ) {
    }

    /**
     * Profil DNA Akademik 360° siswa.
     */
    public function dnaOverview(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $analysis = $this->dnaService->analyze($student);
        $scores = $analysis['scores'] ?? [];
        $sources = $analysis['dimension_sources'] ?? [];

        $dimensions = [];
        foreach (self::DIMENSION_LABELS as $key => $label) {
            $srcRaw = $sources[$key] ?? '';
            $srcText = is_array($srcRaw)
                ? implode(' • ', array_filter(array_map('strval', $srcRaw)))
                : (string) $srcRaw;

            $dimensions[] = [
                'key' => $key,
                'label' => $label,
                'score' => (float) ($scores[$key] ?? 0),
                'source' => $srcText,
            ];
        }

        $aiSections = [];
        $rawAi = $analysis['ai_report'] ?? null;
        if (is_array($rawAi)) {
            $titleMap = [
                'executive_summary' => 'Ringkasan Profil Siswa',
                'strengths_narrative' => 'Kekuatan Utama',
                'growth_areas' => 'Ruang Penguatan',
                'career_alignment' => 'Keselarasan Karier & Cita-cita',
                'study_plan' => 'Rencana Belajar Personal',
                'parent_guidance' => 'Saran Pendampingan',
            ];
            foreach ($rawAi as $k => $v) {
                if (empty($v)) {
                    continue;
                }
                $content = is_array($v)
                    ? implode("\n• ", array_filter(array_map(fn ($item) => is_scalar($item) ? (string) $item : '', $v)))
                    : (string) $v;
                if (is_array($v) && $content !== '') {
                    $content = "• {$content}";
                }
                if (trim($content) !== '') {
                    $aiSections[] = [
                        'title' => $titleMap[$k] ?? ucwords(str_replace('_', ' ', (string) $k)),
                        'content' => trim($content),
                    ];
                }
            }
        }

        $collegeRecs = collect($analysis['college_recommendations'] ?? [])->map(function ($item) {
            if (is_array($item)) {
                return [
                    'major' => (string) ($item['major'] ?? ''),
                    'cluster' => (string) ($item['cluster'] ?? ''),
                    'readiness' => (string) ($item['readiness'] ?? ''),
                ];
            }
            return ['major' => (string) $item, 'cluster' => '', 'readiness' => ''];
        })->filter(fn ($i) => $i['major'] !== '')->values();

        $diag = $analysis['diagnostic'] ?? null;

        return response()->json([
            'success' => true,
            'data' => [
                'school_type' => (string) ($analysis['school_type'] ?? 'SMA'),
                'vocational_major_label' => $analysis['vocational_major']['label'] ?? null,
                'confidence_score' => (int) ($analysis['confidence_score'] ?? 0),
                'confidence_label' => (string) ($analysis['confidence_label'] ?? ''),
                'archetype' => [
                    'title' => (string) ($analysis['archetype']['title'] ?? '-'),
                    'tagline' => (string) ($analysis['archetype']['tagline'] ?? ''),
                    'description' => (string) ($analysis['archetype']['description'] ?? ''),
                ],
                'dimensions' => $dimensions,
                'metrics' => $analysis['metrics'] ?? [],
                'career_recommendations' => array_values(array_filter(array_map('strval', $analysis['career_recommendations'] ?? []))),
                'college_recommendations' => $collegeRecs,
                'learning_strategy' => (string) ($analysis['learning_strategy'] ?? ''),
                'ai_sections' => $aiSections,
                'ai_meta' => [
                    'generated_at' => $analysis['ai_meta']['generated_at'] ?? null,
                    'is_stale' => (bool) ($analysis['ai_meta']['is_stale'] ?? true),
                    'provider_configured' => (bool) ($analysis['ai_meta']['provider_configured'] ?? false),
                ],
                'diagnostic' => $diag ? [
                    'work_style_preference' => (string) $diag->work_style_preference,
                    'favorite_subject_cluster' => (string) $diag->favorite_subject_cluster,
                    'career_aspiration' => (string) $diag->career_aspiration,
                    'logic_self_score' => (int) $diag->logic_self_score,
                    'creative_self_score' => (int) $diag->creative_self_score,
                    'communication_self_score' => (int) $diag->communication_self_score,
                    'technical_self_score' => (int) $diag->technical_self_score,
                    'social_self_score' => (int) $diag->social_self_score,
                    'discipline_self_score' => (int) $diag->discipline_self_score,
                ] : null,
            ],
        ]);
    }

    /**
     * Simpan asesmen diagnostik minat & cita-cita siswa.
     */
    public function saveDiagnostic(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $validated = $request->validate([
            'work_style_preference' => 'required|string|max:100',
            'favorite_subject_cluster' => 'required|string|max:100',
            'career_aspiration' => 'required|string|max:255',
            'interests' => 'nullable|array',
            'logic_self_score' => 'required|integer|min:50|max:100',
            'creative_self_score' => 'required|integer|min:50|max:100',
            'communication_self_score' => 'required|integer|min:50|max:100',
            'technical_self_score' => 'required|integer|min:50|max:100',
            'social_self_score' => 'required|integer|min:50|max:100',
            'discipline_self_score' => 'required|integer|min:50|max:100',
        ]);

        StudentDiagnosticAssessment::updateOrCreate(
            ['student_id' => $student->id],
            $validated
        );

        Cache::forget("student_dna_ai_{$student->id}");

        return response()->json([
            'success' => true,
            'message' => 'Pemetaan minat dan cita-cita berhasil diperbarui. Profil DNA Anda telah diselaraskan ulang.',
        ]);
    }

    /**
     * Bangkitkan / perbarui analisis AI personal untuk DNA Akademik siswa.
     */
    public function generateDnaAi(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $res = $this->dnaService->generateAiAnalysis($student, true);

        return response()->json([
            'success' => (bool) ($res['success'] ?? false),
            'message' => (string) ($res['message'] ?? (($res['success'] ?? false)
                ? 'Analisis AI DNA Akademik berhasil diperbarui.'
                : 'Gagal menghasilkan analisis AI.')),
        ], ($res['success'] ?? false) ? 200 : 422);
    }

    /**
     * Digital Skill Passport & Portofolio QR Terverifikasi siswa.
     */
    public function skillPassport(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $p = $this->passportService->getPassportData($student);
        $photoPath = $student->photo ?: $student->user?->photo;
        $avatarUrl = $photoPath
            ? (str_starts_with($photoPath, 'http') ? $photoPath : asset('storage/' . $photoPath))
            : null;

        return response()->json([
            'success' => true,
            'data' => [
                'student_name' => (string) $student->full_name,
                'nis' => (string) ($student->nis ?? '-'),
                'school_name' => (string) ($student->school?->name ?? 'Perguruan Pembda'),
                'classroom_name' => (string) ($p['classroom_name'] ?? '-'),
                'major_name' => (string) ($student->major?->name ?? ''),
                'avatar_url' => $avatarUrl,
                'cert_number' => (string) ($p['cert_number'] ?? '-'),
                'headline' => (string) ($p['headline'] ?? ''),
                'verification' => [
                    'token' => (string) ($p['verification']['token'] ?? ''),
                    'public_url' => (string) ($p['verification']['public_url'] ?? ''),
                    'qr_image_url' => (string) ($p['verification']['qr_image_url'] ?? ''),
                ],
                'summary' => $p['summary'] ?? [],
                'skill_tags' => array_values(array_map('strval', ($p['skill_tags'] ?? collect())->toArray())),
                'certificates' => ($p['certificates'] ?? collect())->map(fn ($c) => [
                    'title' => (string) ($c->title ?? 'Sertifikat LMS'),
                    'course_name' => (string) ($c->course?->course_name ?? $c->course?->subject?->name ?? '-'),
                    'certificate_code' => (string) ($c->certificate_code ?? ''),
                    'issued_at' => $c->issued_at?->format('d M Y'),
                    'final_score' => $c->final_score !== null ? (float) $c->final_score : null,
                ])->values(),
                'final_projects' => ($p['final_projects'] ?? collect())->map(fn ($fp) => [
                    'title' => (string) ($fp->title ?? '-'),
                    'type' => (string) ($fp->type ?? ''),
                    'status' => (string) ($fp->status ?? ''),
                    'grade' => $fp->grade !== null ? (float) $fp->grade : null,
                ])->values(),
                'pkl_placements' => ($p['pkl_placements'] ?? collect())->map(fn ($pkl) => [
                    'company_name' => (string) ($pkl->dudi?->name ?? $pkl->company_name ?? '-'),
                    'period_label' => ($pkl->start_date && $pkl->end_date)
                        ? $pkl->start_date->format('d M Y') . ' - ' . $pkl->end_date->format('d M Y')
                        : 'Periode PKL',
                    'approved_logs_count' => (int) ($pkl->approved_logs_count ?? 0),
                    'score_average' => $pkl->grade_record?->score_average !== null ? (float) $pkl->grade_record->score_average : null,
                ])->values(),
                'achievements' => ($p['achievements'] ?? collect())->map(fn ($a) => [
                    'title' => (string) ($a->title ?? '-'),
                    'level_label' => (string) ($a->level_label ?? ''),
                    'rank_label' => (string) ($a->rank_label ?? ''),
                    'date_label' => $a->achievement_date?->format('d M Y') ?? '-',
                ])->values(),
                'extracurriculars' => ($p['extracurriculars'] ?? collect())->map(fn ($ex) => [
                    'name' => (string) ($ex->extracurricular?->name ?? 'Ekstrakurikuler'),
                    'role' => (string) ($ex->role ?? 'Anggota'),
                    'predicate' => $ex->predicate,
                ])->values(),
                'sim_projects' => ($p['sim_projects'] ?? collect())->map(fn ($sim) => [
                    'title' => (string) ($sim->title ?? 'Proyek SimLab'),
                    'board_type' => (string) ($sim->board_type ?? ''),
                ])->values(),
            ],
        ]);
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
