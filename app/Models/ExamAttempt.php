<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    protected $fillable = [
        'exam_id',
        'variant_id',
        'user_id',
        'started_at',
        'expires_at',
        'submitted_at',
        'status',
        'submission_reason',
        'score',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'submitted_at' => 'datetime',
        'score' => 'decimal:2',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ExamVariant::class, 'variant_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(
            ExamAttemptAnswer::class,
            'exam_attempt_id'
        );
    }

    public function events(): HasMany
    {
        return $this->hasMany(
            ExamAttemptEvent::class,
            'exam_attempt_id'
        )->orderBy('occurred_at');
    }
}
