<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tahun kisi-kisi yang diikuti. Kosong berarti cocok untuk semua tahun. */
    public function up(): void
    {
        Schema::table('questions', fn (Blueprint $table) => $table->unsignedSmallInteger('pattern_year')->nullable());
        Schema::table('exam_packages', fn (Blueprint $table) => $table->unsignedSmallInteger('pattern_year')->nullable());

        // Submateri yang sudah tidak diujikan tetap bisa dilatih, tetapi tidak dihitung di kesiapan dan rencana belajar.
        Schema::table('subcategories', fn (Blueprint $table) => $table->boolean('is_current')->default(true));

        // Bank soal dan paket bawaan yang sudah terpasang semuanya mengikuti kisi-kisi 2026.
        DB::table('questions')->where('source', 'Tim Kisi, disusun dengan bantuan AI')->update(['pattern_year' => 2026]);
        DB::table('exam_packages')->where('slug', 'simulasi-skd-2026')->update(['pattern_year' => 2026]);
    }

    public function down(): void
    {
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn('pattern_year'));
        Schema::table('exam_packages', fn (Blueprint $table) => $table->dropColumn('pattern_year'));
        Schema::table('subcategories', fn (Blueprint $table) => $table->dropColumn('is_current'));
    }
};
