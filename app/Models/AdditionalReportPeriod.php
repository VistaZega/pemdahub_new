<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdditionalReportPeriod extends Model
{
    use HasFactory;

    protected $table = 'additional_report_periods';

    protected $fillable = [
        'classroom_id',
        'semester_id',
        'status',
        'finalized_by',
        'finalized_at',
    ];

    protected $casts = [
        'classroom_id' => 'integer',
        'semester_id' => 'integer',
        'finalized_by' => 'integer',
        'finalized_at' => 'datetime',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_FINALIZED = 'finalized';

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(AdditionalReportSubject::class)
            ->orderBy('display_order')
            ->orderBy('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AdditionalReportPeriodLog::class)
            ->latest('created_at');
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isFinalized(): bool
    {
        return $this->status === self::STATUS_FINALIZED;
    }

    public function scopeDraft($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeFinalized($query)
    {
        return $query->where('status', self::STATUS_FINALIZED);
    }
}
