<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdditionalReportSubject extends Model
{
    use HasFactory;

    protected $table = 'additional_report_subjects';

    protected $fillable = [
        'additional_report_period_id',
        'subject_name',
        'display_order',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'additional_report_period_id' => 'integer',
        'display_order' => 'integer',
        'is_active' => 'boolean',
        'created_by' => 'integer',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(AdditionalReportPeriod::class, 'additional_report_period_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AdditionalReportScore::class)
            ->orderBy('student_id');
    }

    public function importBatches(): HasMany
    {
        return $this->hasMany(AdditionalReportImportBatch::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('id');
    }
}
