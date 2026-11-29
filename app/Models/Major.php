<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Major extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // Các môn học thuộc chuyên ngành
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class);
    }

    // Các giảng viên đăng ký chuyên ngành
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'teacher_major')
            ->withPivot([
                'status',
                'reviewed_by',
                'reviewed_at',
                'rejection_reason',
            ])
            ->withTimestamps();
    }
}
