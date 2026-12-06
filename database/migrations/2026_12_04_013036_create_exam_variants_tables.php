
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_variants', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('code', 20);
            $table->unsignedInteger('position')->default(1);

            $table->timestamps();

            $table->unique(['exam_id', 'code'], 'ev_exam_code_uq');
            $table->unique(['exam_id', 'position'], 'ev_exam_pos_uq');
        });

        Schema::create('exam_variant_questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_variant_id')
                ->constrained('exam_variants')
                ->cascadeOnDelete();

            $table->foreignId('question_id')
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedInteger('position');
            $table->decimal('score', 8, 6)->default(0);

            $table->timestamps();

            $table->unique(
                ['exam_variant_id', 'question_id'],
                'evq_variant_question_uq'
            );

            $table->unique(
                ['exam_variant_id', 'position'],
                'evq_variant_pos_uq'
            );

            $table->index('question_id', 'evq_question_idx');
        });

        Schema::create('exam_variant_question_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_variant_question_id')
                ->constrained('exam_variant_questions')
                ->cascadeOnDelete();

            $table->foreignId('question_option_id')
                ->constrained('question_options')
                ->restrictOnDelete();

            $table->unsignedInteger('position');

            $table->timestamps();

            $table->unique(
                ['exam_variant_question_id', 'question_option_id'],
                'evqo_question_option_uq'
            );

            $table->unique(
                ['exam_variant_question_id', 'position'],
                'evqo_question_pos_uq'
            );

            $table->index('question_option_id', 'evqo_option_idx');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->foreignId('variant_id')
                ->nullable()
                ->after('exam_id')
                ->constrained('exam_variants')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
        });

        Schema::dropIfExists('exam_variant_question_options');
        Schema::dropIfExists('exam_variant_questions');
        Schema::dropIfExists('exam_variants');
    }
};
