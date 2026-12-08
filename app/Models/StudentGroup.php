<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentGroup extends Model
{
    protected $fillable = ['program_id', 'academic_year_id', 'level', 'name', 'student_count'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /** ex : "COMPTA · L1 · G3" */
    public function getLabelAttribute(): string
    {
        return ($this->program?->code ?? '?').' · '.$this->level.' · '.$this->name;
    }
}
