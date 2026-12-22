<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_type_id')->constrained()->restrictOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('scoring_method', 20);
            $table->decimal('mastery_target', 3, 2)->default(0.65);
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();
            $table->unique(['exam_type_id', 'code']);
        });

        Schema::create('subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name');
            $table->string('group_name')->nullable();
            $table->text('description')->nullable();
            $table->boolean('requires_image')->default(false);
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();
            $table->unique(['category_id', 'code']);
        });

        Schema::create('passing_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_type_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('min_total')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('passing_grade_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('passing_grade_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('min_score');
            $table->unique(['passing_grade_id', 'category_id']);
        });

        Schema::create('exam_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_type_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('extended_duration_minutes')->nullable();
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(true);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        DB::statement('ALTER TABLE exam_packages ADD CONSTRAINT exam_packages_duration_positive CHECK (duration_minutes > 0)');

        Schema::create('exam_package_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->smallInteger('correct_score')->default(5);
            $table->smallInteger('wrong_score')->default(0);
            $table->smallInteger('blank_score')->default(0);
            $table->unsignedSmallInteger('position')->default(1);
            $table->unique(['exam_package_id', 'category_id']);
        });

        Schema::create('exam_package_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_package_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subcategory_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('question_count');
            $table->unique(['exam_package_section_id', 'subcategory_id']);
        });
        DB::statement('ALTER TABLE exam_package_rules ADD CONSTRAINT exam_package_rules_count_positive CHECK (question_count > 0)');

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('default_passing_grade_id')->nullable()->constrained('passing_grades')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('default_passing_grade_id'));
        foreach (['exam_package_rules', 'exam_package_sections', 'exam_packages', 'passing_grade_items', 'passing_grades', 'subcategories', 'categories', 'exam_types'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
