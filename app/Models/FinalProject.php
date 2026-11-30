<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinalProject extends Model
{
    use HasFactory;

    protected $table = 'final_projects';

    // Status Constants
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_ANALYZING = 'analyzing';
    public const STATUS_PENDING = 'pending'; // Menunggu validasi admin (hasil AI <= 50%)
    public const STATUS_REVISION = 'revision'; // Perlu perbaikan oleh kelompok (hasil AI 51-75% atau catatan admin)
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_READY_FOR_EXAM = 'ready_for_exam';
    public const STATUS_COMPLETED = 'completed';

    // Stages Constants
    public const STAGE_PROPOSAL = 'proposal';
    public const STAGE_BAB1 = 'bab1';
    public const STAGE_BAB2 = 'bab2';
    public const STAGE_BAB3 = 'bab3';
    public const STAGE_BAB4 = 'bab4';
    public const STAGE_BAB5 = 'bab5';
    public const STAGE_SIDANG = 'sidang';
    public const STAGE_COMPLETED = 'completed';

    protected $fillable = [
        'registration_number',
        'student_id',
        'academic_year_id',
        'type',
        'group_name',
        'major_code',
        'grade_level',
        'title',
        'abstract',
        'background_problem',
        'product_idea',
        'functions_benefits',
        'working_mechanism',
        'technology_materials',
        'innovation_advantages',
        'advisor_id',
        'status',
        'similarity_score',
        'current_stage',
        'rejection_reason',
        'approved_by',
        'approved_at',
        'exam_date',
        'exam_location',
        'examiner_id',
        'examiner2_id',
        'grade',
        'grade_notes',
    ];

    /**
     * Get detailed info for all guidance stages
     */
    public static function getStages(): array
    {
        return [
            self::STAGE_BAB1 => [
                'name' => 'Bab I: Pendahuluan',
                'label' => 'Bab I',
                'description' => 'Latar Belakang Masalah, Rumusan Masalah, Tujuan, dan Manfaat Penelitian/Project.',
                'next' => self::STAGE_BAB2,
            ],
            self::STAGE_BAB2 => [
                'name' => 'Bab II: Kajian Pustaka',
                'label' => 'Bab II',
                'description' => 'Kajian Teori, Penelitian Terdahulu, Kerangka Berpikir, dan Hipotesis (jika ada).',
                'next' => self::STAGE_BAB3,
            ],
            self::STAGE_BAB3 => [
                'name' => 'Bab III: Metodologi / Perancangan',
                'label' => 'Bab III',
                'description' => 'Metode Penelitian, Waktu & Tempat, Instrumen Pengumpulan Data, atau Perancangan Desain/Sistem.',
                'next' => self::STAGE_BAB4,
            ],
            self::STAGE_BAB4 => [
                'name' => 'Bab IV: Hasil & Pembahasan',
                'label' => 'Bab IV',
                'description' => 'Penyajian Data Penelitian, Analisis Hasil Penelitian, atau Implementasi & Pengujian Sistem.',
                'next' => self::STAGE_BAB5,
            ],
            self::STAGE_BAB5 => [
                'name' => 'Bab V: Penutup',
                'label' => 'Bab V',
                'description' => 'Kesimpulan dari seluruh pembahasan penelitian/project dan Saran untuk pengembangan.',
                'next' => self::STAGE_SIDANG,
            ],
            self::STAGE_SIDANG => [
                'name' => 'Siap Sidang / Ujian Akhir',
                'label' => 'Sidang',
                'description' => 'Penyusunan laporan lengkap, persiapan materi presentasi, dan pengajuan jadwal sidang.',
                'next' => self::STAGE_COMPLETED,
            ],
            self::STAGE_COMPLETED => [
                'name' => 'Lulus & Selesai',
                'label' => 'Lulus',
                'description' => 'Kelompok Tugas Akhir telah menyelesaikan semua tahapan revisi sidang dan dinyatakan lulus.',
                'next' => null,
            ],
        ];
    }

    /**
     * Get active stage name
     */
    public function getCurrentStageNameAttribute(): string
    {
        $stages = self::getStages();
        return $stages[$this->current_stage]['name'] ?? 'Penyusunan Proposal';
    }

    protected $casts = [
        'exam_date' => 'datetime',
        'approved_at' => 'datetime',
        'grade' => 'decimal:2',
        'similarity_score' => 'decimal:2',
        'grade_level' => 'integer',
    ];

    public static function getStatusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_SUBMITTED => 'Diajukan',
            self::STATUS_ANALYZING => 'Sedang Dianalisis AI',
            self::STATUS_PENDING => 'Menunggu Validasi',
            self::STATUS_REVISION => 'Revisi',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_IN_PROGRESS => 'Penyusunan Proposal & Bimbingan',
            self::STATUS_READY_FOR_EXAM => 'Siap Sidang',
            self::STATUS_COMPLETED => 'Selesai / Lulus',
        ];
    }

    /**
     * Generate nomor registrasi unik: PAK/{MAJOR_CODE}/{YEAR}/{3-DIGIT-SEQ}
     * Contoh: PAK/TKR/2026/001
     */
    public static function generateRegistrationNumber(?string $majorCode = null, ?int $year = null): string
    {
        $major = strtoupper(trim($majorCode ?: 'UMUM'));
        $yearStr = (string) ($year ?: date('Y'));
        $prefix = "PAK/{$major}/{$yearStr}/";

        $lastReg = self::where('registration_number', 'like', $prefix . '%')
            ->orderByDesc('registration_number')
            ->value('registration_number');

        $nextSeq = 1;
        if ($lastReg && preg_match('/\/(\d+)$/', $lastReg, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function advisor()
    {
        return $this->belongsTo(Teacher::class, 'advisor_id');
    }

    public function examiner()
    {
        return $this->belongsTo(Teacher::class, 'examiner_id');
    }

    public function examiner2()
    {
        return $this->belongsTo(Teacher::class, 'examiner2_id');
    }

    public function logs()
    {
        return $this->hasMany(FinalProjectLog::class, 'final_project_id');
    }

    public function members()
    {
        return $this->hasMany(FinalProjectMember::class, 'final_project_id');
    }

    public function aiAnalyses()
    {
        return $this->hasMany(FinalProjectAiAnalysis::class, 'final_project_id')->orderByDesc('attempt_number');
    }

    public function latestAiAnalysis()
    {
        return $this->hasOne(FinalProjectAiAnalysis::class, 'final_project_id')->latestOfMany('attempt_number');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
