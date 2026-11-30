<?php

namespace App\Services;

use App\Models\FinalProject;
use App\Models\FinalProjectAiAnalysis;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FinalProjectSimilarityService
{
    public function __construct(protected GeminiService $gemini)
    {
    }

    /**
     * Analisis kesamaan judul dan ide produk proyek akhir terhadap database proyek yang disetujui.
     */
    public function analyze(FinalProject $project): FinalProjectAiAnalysis
    {
        $project->update(['status' => FinalProject::STATUS_ANALYZING]);

        $candidates = $this->findCandidateReferences($project, 20);
        $attemptNumber = ((int) $project->aiAnalyses()->max('attempt_number')) + 1;

        if ($candidates->isEmpty()) {
            $parsed = [
                'overall_similarity' => 0,
                'title_similarity' => 0,
                'idea_similarity' => 0,
                'function_similarity' => 0,
                'mechanism_similarity' => 0,
                'technology_similarity' => 0,
                'product_similarity' => 0,
                'problem_similarity' => 0,
                'similar_projects' => [],
                'recommendation' => 'Belum ada proyek pembanding di database. Ide dinilai orisinal dan diteruskan ke Admin/Kaprodi untuk validasi.',
            ];
            $rawResponse = 'NO_CANDIDATES_IN_DATABASE';
        } else {
            $prompt = $this->buildPrompt($project, $candidates);
            $rawResponse = '';
            $parsed = null;

            try {
                $rawResponse = $this->gemini->generateText($prompt);
                $parsed = $this->parseJsonResponse($rawResponse);
            } catch (\Throwable $e) {
                Log::warning('FinalProjectSimilarityService AI error, using local fallback: ' . $e->getMessage());
                $rawResponse = 'FALLBACK_ERROR: ' . $e->getMessage();
            }

            if (!$parsed) {
                $parsed = $this->computeLocalFallback($project, $candidates);
            }
        }

        $overall = $this->clampScore($parsed['overall_similarity'] ?? 0);
        $tier = FinalProjectAiAnalysis::resolveTierFromScore($overall);

        $newStatus = match ($tier) {
            FinalProjectAiAnalysis::TIER_LOW_RISK,
            FinalProjectAiAnalysis::TIER_WARNING => FinalProject::STATUS_PENDING,
            FinalProjectAiAnalysis::TIER_MUST_REVISE => FinalProject::STATUS_REVISION,
            FinalProjectAiAnalysis::TIER_AUTO_REJECTED => FinalProject::STATUS_REJECTED,
        };

        return DB::transaction(function () use ($project, $attemptNumber, $parsed, $overall, $tier, $newStatus, $rawResponse) {
            $analysis = FinalProjectAiAnalysis::create([
                'final_project_id' => $project->id,
                'attempt_number' => $attemptNumber,
                'overall_similarity' => $overall,
                'title_similarity' => $this->clampScore($parsed['title_similarity'] ?? $overall),
                'idea_similarity' => $this->clampScore($parsed['idea_similarity'] ?? $overall),
                'function_similarity' => $this->clampScore($parsed['function_similarity'] ?? $overall),
                'mechanism_similarity' => $this->clampScore($parsed['mechanism_similarity'] ?? $overall),
                'technology_similarity' => $this->clampScore($parsed['technology_similarity'] ?? $overall),
                'product_similarity' => $this->clampScore($parsed['product_similarity'] ?? $overall),
                'problem_similarity' => $this->clampScore($parsed['problem_similarity'] ?? $overall),
                'decision_tier' => $tier,
                'similar_projects_json' => $parsed['similar_projects'] ?? [],
                'ai_recommendation' => $parsed['recommendation'] ?? null,
                'raw_response' => $rawResponse,
                'analyzed_at' => now(),
            ]);

            $updateData = [
                'status' => $newStatus,
                'similarity_score' => $overall,
            ];

            if ($tier === FinalProjectAiAnalysis::TIER_AUTO_REJECTED) {
                $updateData['rejection_reason'] = 'Tingkat kemiripan sangat tinggi (' . number_format($overall, 0) . '%). Wajib mengajukan ide produk baru.';
            } elseif ($tier === FinalProjectAiAnalysis::TIER_MUST_REVISE) {
                $updateData['rejection_reason'] = 'Kemiripan tinggi (' . number_format($overall, 0) . '%). Silakan lakukan revisi sesuai saran AI.';
            } else {
                $updateData['rejection_reason'] = null;
            }

            $project->update($updateData);

            return $analysis;
        });
    }

    /**
     * Deteksi kode jurusan standar SMK (TKR, TSM, DPIB, TE, TJKT) dari data siswa.
     */
    public static function resolveStudentMajorCode(Student $student): ?string
    {
        $major = $student->relationLoaded('major') ? $student->major : $student->major()->first();
        $classroom = $student->currentClassroom()->where('is_combined', false)->first()
            ?? $student->currentClassroom()->first();

        $text = strtoupper(trim(
            ($major->code ?? $major->major_code ?? '') . ' ' .
            ($major->name ?? $major->major_name ?? '') . ' ' .
            ($classroom->class_name ?? '')
        ));

        if (preg_match('/\b(TKR|TO|OTOMOTIF|KENDARAAN\s*RINGAN)\b/', $text)) {
            return 'TKR';
        }
        if (preg_match('/\b(TSM|TBSM|SEPEDA\s*MOTOR)\b/', $text)) {
            return 'TSM';
        }
        if (preg_match('/\b(DPIB|BANGUNAN|DESAIN\s*PEMODELAN)\b/', $text)) {
            return 'DPIB';
        }
        if (preg_match('/\b(TE|TAV|ELEKTRONIKA|AUDIO\s*VIDEO)\b/', $text)) {
            return 'TE';
        }
        if (preg_match('/\b(TJKT|TKJ|ACP|JARINGAN|KOMPUTER)\b/', $text)) {
            return 'TJKT';
        }

        return null;
    }

    /**
     * Ambil kandidat proyek pembanding dari database yang sudah disetujui/selesai.
     */
    protected function findCandidateReferences(FinalProject $project, int $limit = 20): Collection
    {
        $referenceStatuses = [
            FinalProject::STATUS_APPROVED,
            FinalProject::STATUS_IN_PROGRESS,
            FinalProject::STATUS_READY_FOR_EXAM,
            FinalProject::STATUS_COMPLETED,
        ];

        $allRefs = FinalProject::where('id', '!=', $project->id)
            ->where('type', $project->type)
            ->whereIn('status', $referenceStatuses)
            ->select([
                'id',
                'registration_number',
                'major_code',
                'title',
                'abstract',
                'background_problem',
                'product_idea',
                'functions_benefits',
                'working_mechanism',
                'technology_materials',
            ])
            ->latest('id')
            ->limit(150)
            ->get();

        if ($allRefs->count() <= $limit) {
            return $allRefs;
        }

        // Ranking cepat berbasis kecocokan jurusan + kata kunci agar relevan & hemat token
        $targetTokens = $this->tokenize($project->title . ' ' . $project->product_idea . ' ' . $project->abstract);

        return $allRefs->sortByDesc(function ($ref) use ($project, $targetTokens) {
            $score = ($project->major_code && $ref->major_code === $project->major_code) ? 0.25 : 0.0;
            $refTokens = $this->tokenize($ref->title . ' ' . $ref->product_idea . ' ' . $ref->abstract);
            $score += $this->jaccard($targetTokens, $refTokens);
            return $score;
        })->take($limit)->values();
    }

    protected function buildPrompt(FinalProject $project, Collection $candidates): string
    {
        $submissionData = [
            'major_code' => $project->major_code,
            'title' => $project->title,
            'background_problem' => $project->background_problem,
            'product_idea' => $project->product_idea,
            'abstract' => $project->abstract,
            'functions_benefits' => $project->functions_benefits,
            'working_mechanism' => $project->working_mechanism,
            'technology_materials' => $project->technology_materials,
            'innovation_advantages' => $project->innovation_advantages,
        ];

        $refList = $candidates->map(fn($c) => [
            'id' => $c->id,
            'registration_number' => $c->registration_number,
            'major_code' => $c->major_code,
            'title' => $c->title,
            'product_idea' => $c->product_idea ?: $c->abstract,
            'functions_benefits' => $c->functions_benefits,
            'working_mechanism' => $c->working_mechanism,
            'technology_materials' => $c->technology_materials,
            'background_problem' => $c->background_problem,
        ])->values()->toArray();

        $submissionJson = json_encode($submissionData, JSON_UNESCAPED_UNICODE);
        $refJson = json_encode($refList, JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
Anda adalah Sistem Analisis Kesamaan Semantik & Konteks Proyek Akhir Kompetensi SMKS Pembda Nias.
Bandingkan PENGAJUAN BARU berikut dengan DAFTAR PROYEK PEMBANDING di database.

PENGAJUAN BARU:
{$submissionJson}

DAFTAR PROYEK PEMBANDING:
{$refJson}

Tugas Anda:
Evaluasi tingkat kesamaan semantik (0 sampai 100) antara pengajuan baru dengan proyek pembanding paling mirip pada 7 aspek:
1. title_similarity (Kesamaan Judul)
2. idea_similarity (Kesamaan Ide/Konsep)
3. function_similarity (Kesamaan Fungsi & Tujuan)
4. mechanism_similarity (Kesamaan Cara Kerja/Mekanisme)
5. technology_similarity (Kesamaan Teknologi/Alat/Bahan)
6. product_similarity (Kesamaan Produk Akhir)
7. problem_similarity (Kesamaan Permasalahan)

Kembalikan HANYA JSON valid (tanpa markdown code fence, tanpa teks tambahan) dengan struktur persis berikut:
{
  "overall_similarity": 0,
  "title_similarity": 0,
  "idea_similarity": 0,
  "function_similarity": 0,
  "mechanism_similarity": 0,
  "technology_similarity": 0,
  "product_similarity": 0,
  "problem_similarity": 0,
  "similar_projects": [
    {
      "id": 123,
      "title": "Judul Proyek Mirip",
      "major_code": "TKR",
      "similarity": 45,
      "reason": "Alasan singkat kemiripan"
    }
  ],
  "recommendation": "Saran konkret dalam Bahasa Indonesia untuk siswa atau admin."
}
PROMPT;
    }

    protected function parseJsonResponse(string $raw): ?array
    {
        $cleaned = trim($raw);
        // Bersihkan markdown code fence jika AI menyertakannya
        $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned);
        $cleaned = preg_replace('/\s*```$/', '', $cleaned);

        $decoded = json_decode($cleaned, true);
        if (is_array($decoded) && isset($decoded['overall_similarity'])) {
            return $decoded;
        }

        // Coba ekstrak blok JSON pertama jika ada teks pembuka/penutup
        if (preg_match('/\{[\s\S]*\}/', $cleaned, $match)) {
            $decoded = json_decode($match[0], true);
            if (is_array($decoded) && isset($decoded['overall_similarity'])) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Fallback deterministik lokal bila AI API tidak tersedia/gagal mengembalikan JSON.
     */
    protected function computeLocalFallback(FinalProject $project, Collection $candidates): array
    {
        $bestOverall = 0.0;
        $bestScores = [
            'title' => 0.0,
            'idea' => 0.0,
            'function' => 0.0,
            'mechanism' => 0.0,
            'technology' => 0.0,
            'product' => 0.0,
            'problem' => 0.0,
        ];
        $similarList = [];

        foreach ($candidates as $ref) {
            $titleSim = $this->textSimilarityPct($project->title, $ref->title);
            $ideaSim = $this->textSimilarityPct($project->product_idea ?: $project->abstract, $ref->product_idea ?: $ref->abstract);
            $funcSim = $this->textSimilarityPct($project->functions_benefits, $ref->functions_benefits);
            $mechSim = $this->textSimilarityPct($project->working_mechanism, $ref->working_mechanism);
            $techSim = $this->textSimilarityPct($project->technology_materials, $ref->technology_materials);
            $prodSim = $this->textSimilarityPct($project->abstract, $ref->abstract);
            $probSim = $this->textSimilarityPct($project->background_problem, $ref->background_problem);

            $overall = round(($titleSim * 0.25) + ($ideaSim * 0.25) + ($funcSim * 0.10) + ($mechSim * 0.15) + ($techSim * 0.10) + ($prodSim * 0.10) + ($probSim * 0.05), 2);

            if ($overall >= 20) {
                $similarList[] = [
                    'id' => $ref->id,
                    'title' => $ref->title,
                    'major_code' => $ref->major_code,
                    'similarity' => $overall,
                    'reason' => 'Kemiripan kata kunci dan konsep terdeteksi oleh analisis lokal.',
                ];
            }

            if ($overall > $bestOverall) {
                $bestOverall = $overall;
                $bestScores = [
                    'title' => $titleSim,
                    'idea' => $ideaSim,
                    'function' => $funcSim,
                    'mechanism' => $mechSim,
                    'technology' => $techSim,
                    'product' => $prodSim,
                    'problem' => $probSim,
                ];
            }
        }

        usort($similarList, fn($a, $b) => $b['similarity'] <=> $a['similarity']);

        return [
            'overall_similarity' => $bestOverall,
            'title_similarity' => $bestScores['title'],
            'idea_similarity' => $bestScores['idea'],
            'function_similarity' => $bestScores['function'],
            'mechanism_similarity' => $bestScores['mechanism'],
            'technology_similarity' => $bestScores['technology'],
            'product_similarity' => $bestScores['product'],
            'problem_similarity' => $bestScores['problem'],
            'similar_projects' => array_slice($similarList, 0, 5),
            'recommendation' => $bestOverall > 50
                ? 'Terdeteksi kemiripan tinggi dengan proyek terdahulu. Pertimbangkan untuk memodifikasi teknologi, mekanisme, atau target produk.'
                : 'Tingkat kemiripan dalam batas aman. Pengajuan diteruskan untuk validasi Admin/Kaprodi.',
        ];
    }

    protected function textSimilarityPct(?string $a, ?string $b): float
    {
        $ta = $this->tokenize((string) $a);
        $tb = $this->tokenize((string) $b);
        if (empty($ta) || empty($tb)) {
            return 0.0;
        }
        return round($this->jaccard($ta, $tb) * 100, 2);
    }

    protected function tokenize(string $text): array
    {
        $clean = preg_replace('/[^a-z0-9\s]/', ' ', strtolower($text));
        $parts = preg_split('/\s+/', trim($clean), -1, PREG_SPLIT_NO_EMPTY);
        $stopwords = ['dan', 'atau', 'yang', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'sistem', 'alat', 'berbasis', 'proyek', 'akhir'];
        return array_values(array_unique(array_diff($parts, $stopwords)));
    }

    protected function jaccard(array $a, array $b): float
    {
        if (empty($a) || empty($b)) {
            return 0.0;
        }
        $intersect = count(array_intersect($a, $b));
        $union = count(array_unique(array_merge($a, $b)));
        return $union > 0 ? ($intersect / $union) : 0.0;
    }

    protected function clampScore(mixed $value): float
    {
        $num = (float) $value;
        return round(max(0.0, min(100.0, $num)), 2);
    }
}
