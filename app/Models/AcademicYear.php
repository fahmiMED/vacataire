<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $fillable = ['label', 'start_date', 'end_date', 'is_current'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'is_current' => 'boolean'];

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class)->orderBy('number');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(StudentGroup::class);
    }

    public static function current(): ?self
    {
        return static::where('is_current', true)->first() ?? static::orderByDesc('label')->first();
    }

    public function makeCurrent(): void
    {
        static::query()->update(['is_current' => false]);
        $this->update(['is_current' => true]);
    }

    /** Année suivante "2026-2027" -> "2027-2028" */
    public function nextLabel(): string
    {
        if (preg_match('/^(\d{4})-(\d{4})$/', $this->label, $m)) {
            return ($m[1] + 1).'-'.($m[2] + 1);
        }
        return $this->label.'+1';
    }
}
