<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NatalCheckinMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'natal_checkin_id',
        'event_year',
        'member_type',
        'student_id',
        'employee_id',
        'school_id',
        'classroom_id',
        'member_name',
        'member_gender',
        'member_label',
    ];

    protected $casts = [
        'event_year' => 'integer',
    ];

    public function checkin(): BelongsTo
    {
        return $this->belongsTo(NatalCheckin::class, 'natal_checkin_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }
}
