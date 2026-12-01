<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttemptAnswer extends Model
{
    protected $fillable = [
        'exam_attempt_id',
        'question_id',
        'selected_option_ids',
        'is_correct',
        'score_awarded',
    ];

    protected $casts = [
        'selected_option_ids' => 'array',
        'is_correct' => 'boolean',
        'score_awarded' => 'decimal:6',
    ];

    /**
     * Câu trả lời thuộc lượt thi nào.
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    /**
     * Câu trả lời thuộc câu hỏi nào.
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
