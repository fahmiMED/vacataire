<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Erreur / faute d'un vacataire */
class Incident extends Model
{
    public const TYPES = ['absence', 'late_grades', 'grading', 'behaviour', 'other'];

    protected $fillable = ['teacher_id', 'semester_id', 'occurred_on', 'type', 'severity', 'blocks_renewal', 'description', 'reported_by'];

    protected $casts = ['occurred_on' => 'date', 'blocks_renewal' => 'boolean'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
