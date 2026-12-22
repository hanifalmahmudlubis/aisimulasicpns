<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_package_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('mode', 20);
            $table->string('status', 20)->default('in_progress');
            $table->jsonb('config');
            $table->timestampTz('started_at');
            $table->timestampTz('ends_at')->nullable();
            $table->timestampTz('paused_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->string('finish_reason', 20)->nullable();
            $table->unsignedSmallInteger('focus_losses')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'started_at']);
        });
        DB::statement("CREATE UNIQUE INDEX exam_sessions_one_active_exam ON exam_sessions (user_id) WHERE status IN ('in_progress', 'paused') AND mode <> 'practice'");
        DB::statement("CREATE INDEX exam_sessions_expiry ON exam_sessions (ends_at) WHERE status = 'in_progress'");

        Schema::create('exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->jsonb('option_order');
            $table->foreignId('question_option_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('is_flagged')->default(false);
            $table->unsignedInteger('revision')->default(0);
            $table->unsignedInteger('seconds_spent')->default(0);
            $table->timestampTz('answered_at')->nullable();
            $table->smallInteger('score')->nullable();
            $table->unique(['exam_session_id', 'position']);
            $table->unique(['exam_session_id', 'question_id']);
            $table->index('question_id');
        });

        Schema::create('exam_results', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('exam_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_package_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('mode', 20);
            $table->smallInteger('total_score');
            $table->smallInteger('max_score');
            $table->boolean('passed')->nullable();
            $table->unsignedSmallInteger('correct_count');
            $table->unsignedSmallInteger('wrong_count');
            $table->unsignedSmallInteger('blank_count');
            $table->unsignedInteger('duration_seconds');
            $table->text('insight')->nullable();
            $table->timestampTz('insight_at')->nullable();
            $table->timestampTz('finished_at');
            $table->index(['exam_package_id', 'total_score']);
            $table->index(['user_id', 'finished_at']);
        });

        Schema::create('exam_result_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_result_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->smallInteger('score');
            $table->smallInteger('max_score');
            $table->smallInteger('min_score')->nullable();
            $table->boolean('passed')->nullable();
            $table->unsignedSmallInteger('correct_count');
            $table->unsignedSmallInteger('wrong_count');
            $table->unsignedSmallInteger('blank_count');
            $table->unique(['exam_result_id', 'category_id']);
        });
    }

    public function down(): void
    {
        foreach (['exam_result_sections', 'exam_results', 'exam_answers', 'exam_sessions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
