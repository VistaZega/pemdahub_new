<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdditionalReportFitnessAssessment extends Model
{
    protected $table = 'additional_report_fitness_assessments';

    protected $fillable = [
        'additional_report_period_id',
        'student_id',
        'item_key',
        'initial_value',
        'final_value',
        'minimum_target',
        'created_by',
        'updated_by',
    ];
}
