<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Filière */
class Program extends Model
{
    use HasTranslatedName;

    public const LEVELS = ['L1', 'L2', 'L3', 'M1', 'M2'];

    protected $fillable = ['department_id', 'code', 'name_fr', 'name_ar', 'name_en'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(StudentGroup::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
