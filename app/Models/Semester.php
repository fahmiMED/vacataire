<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    protected $fillable = ['academic_year_id', 'number', 'start_date', 'end_date', 'is_current'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'is_current' => 'boolean'];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->academicYear?->label.' · '.__('app.semester_short').$this->number;
    }

    public static function current(): ?self
    {
        return static::with('academicYear')->where('is_current', true)->first()
            ?? static::with('academicYear')->orderByDesc('academic_year_id')->orderByDesc('number')->first();
    }

    public function makeCurrent(): void
    {
        static::query()->update(['is_current' => false]);
        $this->update(['is_current' => true]);
        $this->academicYear->makeCurrent();
    }

    /** Liste triée pour les menus déroulants. */
    public static function forSelect()
    {
        return static::with('academicYear')
            ->join('academic_years', 'academic_years.id', '=', 'semesters.academic_year_id')
            ->orderByDesc('academic_years.label')->orderByDesc('semesters.number')
            ->select('semesters.*')->get();
    }
}
