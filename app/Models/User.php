<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'account_status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Các chuyên ngành giảng viên đăng ký.
     */
    public function majors(): BelongsToMany
    {
        return $this->belongsToMany(Major::class, 'teacher_major')
            ->withPivot([
                'status',
                'reviewed_by',
                'reviewed_at',
                'rejection_reason',
            ])
            ->withTimestamps();
    }

    /**
     * Các môn học giảng viên đăng ký.
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_teacher')
            ->withPivot([
                'major_id',
                'status',
                'reviewed_by',
                'reviewed_at',
                'rejection_reason',
            ])
            ->withTimestamps();
    }

    /**
     * Các đề thi do giảng viên tạo.
     */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class, 'created_by');
    }

    /**
     * Các lượt thi của sinh viên.
     */
    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class, 'user_id');
    }
}
