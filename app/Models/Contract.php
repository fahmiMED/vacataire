<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    public const STATUSES = ['draft', 'signed', 'cancelled'];

    protected $fillable = [
        'number', 'teacher_id', 'semester_id', 'issued_on', 'start_date', 'end_date', 'total_hours',
        'total_amount', 'currency', 'language', 'snapshot', 'status', 'signed_on', 'signed_file', 'notes', 'created_by',
    ];

    protected $casts = [
        'issued_on' => 'date', 'start_date' => 'date', 'end_date' => 'date', 'signed_on' => 'date',
        'snapshot' => 'array', 'total_amount' => 'decimal:2',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
