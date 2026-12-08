<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Enseignant vacataire */
class Teacher extends Model
{
    public const STATUSES = ['active', 'inactive', 'blacklisted'];

    protected $fillable = [
        'matricule', 'title', 'first_name', 'last_name', 'gender', 'email', 'phone', 'nationality',
        'id_number', 'highest_degree', 'speciality', 'employer', 'bank_name', 'bank_account',
        'address', 'hourly_rate', 'status', 'notes',
    ];

    protected $casts = ['hourly_rate' => 'decimal:2'];

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class)->latest('occurred_on');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class)->latest('issued_on');
    }

    public function limitExceptions(): HasMany
    {
        return $this->hasMany(LimitException::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(($this->title ? $this->title.' ' : '').$this->first_name.' '.mb_strtoupper($this->last_name));
    }

    /** Limite de groupes applicable pour une année (dérogation ou valeur par défaut). */
    public function maxGroupsFor(AcademicYear|int $year): int
    {
        $yearId = $year instanceof AcademicYear ? $year->id : $year;
        $exception = $this->limitExceptions->firstWhere('academic_year_id', $yearId)
            ?? $this->limitExceptions()->where('academic_year_id', $yearId)->first();

        return $exception?->max_groups ?? (int) Setting::get('default_max_groups', 3);
    }

    /** Identifiants des groupes distincts déjà attribués dans un semestre. */
    public function groupIdsIn(Semester|int $semester, ?int $exceptAssignmentId = null): array
    {
        $semesterId = $semester instanceof Semester ? $semester->id : $semester;

        return $this->assignments()
            ->where('semester_id', $semesterId)
            ->where('status', '!=', 'cancelled')
            ->when($exceptAssignmentId, fn ($q) => $q->where('id', '!=', $exceptAssignmentId))
            ->distinct()->pluck('student_group_id')->all();
    }

    /** Fautes bloquantes pour la reconduction depuis une année donnée. */
    public function blockingIncidentsFor(AcademicYear $year)
    {
        $semesterIds = $year->semesters()->pluck('id');

        return $this->incidents()->where('blocks_renewal', true)
            ->where(function ($q) use ($semesterIds, $year) {
                $q->whereIn('semester_id', $semesterIds);
                if ($year->start_date && $year->end_date) {
                    $q->orWhere(fn ($q2) => $q2->whereNull('semester_id')
                        ->whereBetween('occurred_on', [$year->start_date, $year->end_date]));
                }
            })->get();
    }

    public function effectiveHourlyRate(): float
    {
        return (float) ($this->hourly_rate ?: Setting::get('default_hourly_rate', 0));
    }
}
