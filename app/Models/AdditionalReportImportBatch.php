<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdditionalReportImportBatch extends Model
{
    use HasFactory;

    protected $table = 'additional_report_import_batches';

    protected $fillable = [
        'additional_report_subject_id',
        'uploaded_by',
        'original_filename',
        'file_sha256',
        'total_rows',
        'valid_rows',
        'invalid_rows',
        'status',
        'summary',
    ];

    protected $casts = [
        'additional_report_subject_id' => 'integer',
        'uploaded_by' => 'integer',
        'total_rows' => 'integer',
        'valid_rows' => 'integer',
        'invalid_rows' => 'integer',
        'summary' => 'array',
    ];

    public const STATUS_PREVIEW = 'preview';
    public const STATUS_IMPORTED = 'imported';
    public const STATUS_FAILED = 'failed';

    public function subject(): BelongsTo
    {
        return $this->belongsTo(AdditionalReportSubject::class, 'additional_report_subject_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AdditionalReportScore::class, 'import_batch_id');
    }

    public function getSuccessRateAttribute(): float
    {
        if ($this->total_rows === 0) {
            return 0;
        }

        return round(($this->valid_rows / $this->total_rows) * 100, 2);
    }
}
