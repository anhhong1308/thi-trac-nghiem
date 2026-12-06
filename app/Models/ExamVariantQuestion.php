<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamVariantQuestion extends Model
{
    protected $fillable = [
        'exam_variant_id',
        'question_id',
        'position',
        'score',
    ];

    protected $casts = [
        'position' => 'integer',
        'score' => 'decimal:6',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(
            ExamVariant::class,
            'exam_variant_id'
        );
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function optionOrders(): HasMany
    {
        return $this->hasMany(
            ExamVariantQuestionOption::class,
            'exam_variant_question_id'
        )->orderBy('position');
    }
}
