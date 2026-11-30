<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinalProjectAiAnalysis extends Model
{
    use HasFactory;

    protected $table = 'final_project_ai_analyses';

    public const TIER_LOW_RISK = 'low_risk';         // 0 - 30%
    public const TIER_WARNING = 'warning';           // 31 - 50%
    public const TIER_MUST_REVISE = 'must_revise';   // 51 - 75%
    public const TIER_AUTO_REJECTED = 'auto_rejected'; // 76 - 100%

    protected $fillable = [
        'final_project_id',
        'attempt_number',
        'overall_similarity',
        'title_similarity',
        'idea_similarity',
        'function_similarity',
        'mechanism_similarity',
        'technology_similarity',
        'product_similarity',
        'problem_similarity',
        'decision_tier',
        'similar_projects_json',
        'ai_recommendation',
        'raw_response',
        'analyzed_at',
    ];

    protected $casts = [
        'overall_similarity' => 'decimal:2',
        'title_similarity' => 'decimal:2',
        'idea_similarity' => 'decimal:2',
        'function_similarity' => 'decimal:2',
        'mechanism_similarity' => 'decimal:2',
        'technology_similarity' => 'decimal:2',
        'product_similarity' => 'decimal:2',
        'problem_similarity' => 'decimal:2',
        'similar_projects_json' => 'array',
        'analyzed_at' => 'datetime',
    ];

    public function finalProject()
    {
        return $this->belongsTo(FinalProject::class, 'final_project_id');
    }

    /**
     * Label keputusan sistem dalam Bahasa Indonesia sesuai aturan persentase kesamaan.
     */
    public function getDecisionLabelAttribute(): string
    {
        return match ($this->decision_tier) {
            self::TIER_LOW_RISK => 'Diteruskan ke Admin (Risiko Rendah)',
            self::TIER_WARNING => 'Diteruskan dengan Peringatan',
            self::TIER_MUST_REVISE => 'Wajib Revisi (Kemiripan Tinggi)',
            self::TIER_AUTO_REJECTED => 'Ditolak Sementara (Wajib Ide Baru)',
            default => 'Menunggu Analisis',
        };
    }

    /**
     * Tentukan decision_tier berdasarkan persentase kesamaan keseluruhan (0-100).
     */
    public static function resolveTierFromScore(float $score): string
    {
        if ($score <= 30.0) {
            return self::TIER_LOW_RISK;
        }
        if ($score <= 50.0) {
            return self::TIER_WARNING;
        }
        if ($score <= 75.0) {
            return self::TIER_MUST_REVISE;
        }

        return self::TIER_AUTO_REJECTED;
    }
}
