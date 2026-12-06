<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamVariant extends Model
{
    protected $fillable = [
        'exam_id',
        'code',
        'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function variantQuestions(): HasMany
    {
        return $this->hasMany(
            ExamVariantQuestion::class,
            'exam_variant_id'
        )->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(
            ExamAttempt::class,
            'variant_id'
        );
    }
}
