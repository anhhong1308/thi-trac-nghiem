
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_teacher', function (Blueprint $table) {
            $table->id();

            // Giảng viên đăng ký môn học
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Chuyên ngành mà giảng viên đăng ký môn học
            $table->foreignId('major_id')
                ->constrained('majors')
                ->cascadeOnDelete();

            // Môn học được đăng ký
            $table->foreignId('subject_id')
                ->constrained('subjects')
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

            // Không đăng ký trùng môn học trong cùng chuyên ngành
            $table->unique(
                ['user_id', 'major_id', 'subject_id'],
                'subject_teacher_user_major_subject_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_teacher');
    }
};
