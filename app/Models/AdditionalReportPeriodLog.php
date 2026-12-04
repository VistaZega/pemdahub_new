<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdditionalReportPeriodLog extends Model
{
    use HasFactory;

    protected $table = 'additional_report_period_logs';

    protected $fillable = [
        'additional_report_period_id',
        'user_id',
        'action',
        'reason',
        'details',
    ];

    protected $casts = [
        'additional_report_period_id' => 'integer',
        'user_id' => 'integer',
        'details' => 'array',
    ];

    public const ACTION_CREATED = 'created';
    public const ACTION_FINALIZED = 'finalized';
    public const ACTION_REOPENED = 'reopened';
    public const ACTION_SUBJECT_ADDED = 'subject_added';
    public const ACTION_SUBJECT_UPDATED = 'subject_updated';
    public const ACTION_SUBJECT_DEACTIVATED = 'subject_deactivated';
    public const ACTION_SCORES_IMPORTED = 'scores_imported';
    public const ACTION_SCORES_UPDATED = 'scores_updated';

    public function period(): BelongsTo
    {
        return $this->belongsTo(AdditionalReportPeriod::class, 'additional_report_period_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
