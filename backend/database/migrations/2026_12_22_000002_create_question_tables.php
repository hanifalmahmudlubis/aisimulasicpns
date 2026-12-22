<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        Schema::create('ai_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('source_question_id')->nullable();
            $table->foreignId('subcategory_id')->constrained()->restrictOnDelete();
            $table->string('difficulty', 20);
            $table->unsignedSmallInteger('count');
            $table->string('audience', 20);
            $table->text('instructions')->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('created_count')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subcategory_id')->constrained()->restrictOnDelete();
            $table->string('difficulty', 20);
            $table->text('content');
            $table->string('image_path')->nullable();
            $table->text('explanation');
            $table->string('status', 20)->default('draft');
            $table->string('origin', 20)->default('manual');
            $table->string('source');
            $table->string('license');
            $table->char('content_hash', 64);
            $table->foreignId('owner_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('ai_generation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('replaces_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        DB::statement('CREATE INDEX questions_pick_index ON questions (subcategory_id, status) WHERE deleted_at IS NULL');
        DB::statement("CREATE UNIQUE INDEX questions_content_hash_unique ON questions (content_hash) WHERE status NOT IN ('archived', 'rejected') AND deleted_at IS NULL");
        DB::statement('CREATE INDEX questions_content_trgm ON questions USING gin (content gin_trgm_ops)');

        Schema::table('ai_generations', function (Blueprint $table) {
            $table->foreign('source_question_id')->references('id')->on('questions')->nullOnDelete();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->text('content')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('weight')->default(0);
            $table->unique(['question_id', 'position']);
        });

        Schema::create('question_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('filename');
            $table->string('path');
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->jsonb('errors')->default('[]');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_imports');
        Schema::dropIfExists('question_options');
        Schema::table('ai_generations', fn (Blueprint $table) => $table->dropForeign(['source_question_id']));
        Schema::dropIfExists('questions');
        Schema::dropIfExists('ai_generations');
    }
};
