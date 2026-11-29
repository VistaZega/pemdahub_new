<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LmsAssignment extends Model
{
    use HasFactory, SoftDeletes;

    public $timestamps = true;

    protected $table = 'lms_assignments';

    protected $fillable = [
        'course_id',
        'module_id',
        'title',
        'description',
        'assignment_type',
        'is_group_assignment',
        'file_path',
        'deadline',
        'due_date',
        'max_score',
        'is_published',
        'allow_resubmit',
        'max_resubmissions',
        'allowed_formats',
    ];

    protected $casts = [
        'allowed_formats' => 'array',
        'deadline' => 'datetime',
        'is_published' => 'boolean',
        'is_group_assignment' => 'boolean',
        'max_score' => 'float',
        'allow_resubmit' => 'boolean',
        'max_resubmissions' => 'integer',
        'rubric' => 'array',
    ];

    /**
     * Kelompok format berkas yang bisa dipilih guru.
     * "inline" = bisa dilihat langsung di LMS; lainnya harus diunduh.
     */
    public const FORMAT_GROUPS = [
        'pdf'     => ['label' => 'PDF', 'ext' => ['pdf'], 'inline' => true],
        'image'   => ['label' => 'Foto/Gambar', 'ext' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif'], 'inline' => true],
        'office'  => ['label' => 'Word/Excel/PowerPoint', 'ext' => ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'], 'inline' => false],
        'archive' => ['label' => 'ZIP/RAR', 'ext' => ['zip', 'rar'], 'inline' => false],
        'text'    => ['label' => 'Teks (.txt)', 'ext' => ['txt'], 'inline' => false],
    ];

    /**
     * Ekstensi berkas yang diizinkan untuk tugas ini.
     * allowed_formats kosong = perilaku lama (semua kelompok diizinkan).
     */
    public function allowedExtensions(): array
    {
        $groups = array_values(array_intersect((array) $this->allowed_formats, array_keys(self::FORMAT_GROUPS)));
        if (empty($groups)) {
            $groups = array_keys(self::FORMAT_GROUPS);
        }

        $exts = [];
        foreach ($groups as $g) {
            $exts = array_merge($exts, self::FORMAT_GROUPS[$g]['ext']);
        }
        return $exts;
    }

    /**
     * Label ramah pengguna, mis. "PDF, Foto/Gambar".
     */
    public function allowedFormatsLabel(): string
    {
        $groups = array_values(array_intersect((array) $this->allowed_formats, array_keys(self::FORMAT_GROUPS)));
        if (empty($groups)) {
            return 'Semua format yang didukung';
        }
        return implode(', ', array_map(fn ($g) => self::FORMAT_GROUPS[$g]['label'], $groups));
    }

    protected const ASSIGNMENT_TYPES = [
        'file' => 'Upload File',
        'text' => 'Teks/Essay',
        'file_text' => 'File + Teks',
        'link' => 'Link URL',
    ];

    /**
     * Accessor: due_date returns deadline for backward compat
     */
    public function getDueDateAttribute()
    {
        return $this->deadline;
    }

    /**
     * Mutator: setting due_date writes to deadline
     */
    public function setDueDateAttribute($value)
    {
        $this->attributes['deadline'] = $value;
    }

    /**
     * Accessor: is_active returns is_published for backward compat
     */
    public function getIsActiveAttribute()
    {
        return $this->is_published;
    }

    /**
     * Relationship: Assignment belongs to Course
     */
    public function course()
    {
        return $this->belongsTo(LmsCourse::class, 'course_id');
    }

    /**
     * Relationship: Assignment has many submissions
     */
    public function submissions()
    {
        return $this->hasMany(LmsSubmission::class, 'assignment_id');
    }

    /**
     * Relationship: Assignment has many groups
     */
    public function groups()
    {
        return $this->hasMany(LmsAssignmentGroup::class, 'assignment_id');
    }

    /**
     * Helper: Check if assignment is group work
     */
    public function isGroupAssignment(): bool
    {
        return (bool) $this->is_group_assignment;
    }

    /**
     * Helper: Find the group for a specific student
     */
    public function getStudentGroup(int $studentId): ?LmsAssignmentGroup
    {
        return $this->groups()
            ->where(function ($q) use ($studentId) {
                $q->where('leader_id', $studentId)
                  ->orWhereHas('members', fn($mq) => $mq->where('students.id', $studentId));
            })
            ->first();
    }

    /**
     * Check if assignment is overdue
     */
    public function isOverdue()
    {
        return $this->deadline && now()->isAfter($this->deadline);
    }

    /**
     * Get number of submissions
     */
    public function getSubmissionCount()
    {
        return $this->submissions()->count();
    }

    /**
     * Scope: Get active/published assignments
     */
    public function scopeActive($query)
    {
        return $query->where('is_published', true);
    }

    /**
     * Scope: Get upcoming assignments
     */
    public function scopeUpcoming($query)
    {
        return $query->where('deadline', '>', now())
            ->where('is_published', true);
    }

    /**
     * Scope: Get overdue assignments
     */
    public function scopeOverdue($query)
    {
        return $query->where('deadline', '<', now())
            ->where('is_published', true);
    }

    /**
     * Relationship: Assignment belongs to Module (optional)
     */
    public function module()
    {
        return $this->belongsTo(LmsModule::class, 'module_id');
    }

    /**
     * Get human-readable assignment type label
     */
    public function getAssignmentTypeLabel(): string
    {
        return self::ASSIGNMENT_TYPES[$this->assignment_type] ?? 'Upload File';
    }

    /**
     * Check if a student can still resubmit
     */
    public function canResubmit(?int $studentId = null): bool
    {
        if (!$this->allow_resubmit) {
            return false;
        }

        if (!$this->max_resubmissions || !$studentId) {
            return $this->allow_resubmit;
        }

        $attemptCount = $this->submissions()
            ->where('student_id', $studentId)
            ->count();

        return $attemptCount <= $this->max_resubmissions;
    }

    // ──────────────────────────────────────────────
    //  RUBRIK PENILAIAN
    // ──────────────────────────────────────────────

    /**
     * Check if assignment has rubric configured
     */
    public function hasRubric(): bool
    {
        return !empty($this->rubric) && is_array($this->rubric) && count($this->rubric) > 0;
    }

    /**
     * Get default rubric template
     */
    public static function getDefaultRubricTemplate(): array
    {
        return [
            ['nama' => 'Kelengkapan Isi', 'bobot' => 40, 'maks' => 100],
            ['nama' => 'Struktur & Kerapihan', 'bobot' => 30, 'maks' => 100],
            ['nama' => 'Kreativitas & Analisis', 'bobot' => 30, 'maks' => 100],
        ];
    }

    /**
     * Get rubric (configured or default)
     */
    public function getRubric(): array
    {
        return $this->hasRubric() ? $this->rubric : self::getDefaultRubricTemplate();
    }

    /**
     * Calculate weighted score from rubric component values (0-100 each)
     */
    public function calculateRubricScore(array $componentScores): float
    {
        $rubric = $this->getRubric();
        $totalBobot = 0;
        $totalNilai = 0;

        foreach ($rubric as $i => $r) {
            $nilai = min((float)($componentScores[$i] ?? 0), (float)($r['maks'] ?? 100));
            $bobot = (float)($r['bobot'] ?? 0);
            $totalNilai += $nilai * ($bobot / 100);
            $totalBobot += $bobot;
        }

        $finalScore = $totalBobot > 0 ? ($totalNilai / ($totalBobot / 100)) : 0;
        return round(min($finalScore, (float)$this->max_score), 1);
    }
}
