<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'subject_id',
        'created_by',
        'title',
        'description',
        'duration_minutes',
        'total_score',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'total_score' => 'decimal:2',
        ];
    }

    /**
     * Môn học của đề thi.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Giảng viên tạo đề thi.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Danh sách câu hỏi liên kết với đề thi.
     */
    public function examQuestions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)
            ->orderBy('position');
    }

    /**
     * Danh sách câu hỏi trong đề thi.
     */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(
            Question::class,
            'exam_questions'
        )
            ->withPivot(['position', 'score'])
            ->withTimestamps()
            ->orderByPivot('position');
    }

    /**
     * Danh sách lượt thi của đề thi này.
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}
