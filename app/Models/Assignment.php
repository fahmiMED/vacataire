<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Attribution : un vacataire enseigne un cours à un groupe pendant un semestre */
class Assignment extends Model
{
    public const STATUSES = ['proposed', 'confirmed', 'cancelled'];

    protected $fillable = [
        'teacher_id', 'semester_id', 'student_group_id', 'course_id', 'hours',
        'hourly_rate', 'status', 'renewed_from_id', 'notes', 'created_by',
    ];

    protected $casts = ['hourly_rate' => 'decimal:2'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(StudentGroup::class, 'student_group_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'renewed_from_id');
    }

    public function getAmountAttribute(): float
    {
        return (float) $this->hours * (float) $this->hourly_rate;
    }
}
