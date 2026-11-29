<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_major', function (Blueprint $table) {
            $table->id();

            // Giảng viên đăng ký chuyên ngành
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Chuyên ngành được đăng ký
            $table->foreignId('major_id')
                ->constrained('majors')
                ->cascadeOnDelete();

            // Trạng thái: pending, approved, rejected
            $table->string('status')->default('pending');

            // Admin phê duyệt
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            // Một giảng viên không đăng ký trùng một chuyên ngành
            $table->unique(
                ['user_id', 'major_id'],
                'teacher_major_user_major_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_major');
    }
};
