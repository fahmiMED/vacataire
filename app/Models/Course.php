<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Matière / module */
class Course extends Model
{
    use HasTranslatedName;

    protected $fillable = ['program_id', 'level', 'semester_number', 'code', 'name_fr', 'name_ar', 'name_en', 'hours', 'follow_up_course_id'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function followUp(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'follow_up_course_id');
    }

    public function getLabelAttribute(): string
    {
        return $this->code.' – '.$this->name;
    }
}
