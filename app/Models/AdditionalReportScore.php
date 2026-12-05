<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdditionalReportScore extends Model
{
    use HasFactory;

    protected $table = 'additional_report_scores';

    protected $fillable = [
        'additional_report_subject_id',
        'student_id',
        'final_score',
        'competency_description',
        'import_batch_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'additional_report_subject_id' => 'integer',
        'student_id' => 'integer',
        'final_score' => 'decimal:2',
        'import_batch_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(AdditionalReportSubject::class, 'additional_report_subject_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(AdditionalReportImportBatch::class, 'import_batch_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isComplete(): bool
    {
        return $this->final_score !== null
            && $this->competency_description !== null
            && trim($this->competency_description) !== '';
    }
}
