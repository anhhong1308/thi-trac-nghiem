<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamVariantQuestionOption extends Model
{
    protected $fillable = [
        'exam_variant_question_id',
        'question_option_id',
        'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function variantQuestion(): BelongsTo
    {
        return $this->belongsTo(
            ExamVariantQuestion::class,
            'exam_variant_question_id'
        );
    }

    public function questionOption(): BelongsTo
    {
        return $this->belongsTo(
            QuestionOption::class,
            'question_option_id'
        );
    }
}
