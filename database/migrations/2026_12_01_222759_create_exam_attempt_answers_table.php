
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempt_answers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_attempt_id')
                ->constrained('exam_attempts')
                ->cascadeOnDelete();

            $table->foreignId('question_id')
                ->constrained()
                ->restrictOnDelete();

            // Danh sách ID các lựa chọn sinh viên đã chọn.
            $table->json('selected_option_ids')->nullable();

            // Kết quả chấm tự động.
            $table->boolean('is_correct')->nullable();

            // Điểm sinh viên đạt được ở câu hỏi này.
            $table->decimal('score_awarded', 10, 6)->default(0);

            $table->timestamps();

            // Mỗi câu hỏi chỉ có một bản ghi trong một lượt thi.
            $table->unique(['exam_attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempt_answers');
    }
};
