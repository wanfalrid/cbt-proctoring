<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bobot pelanggaran per ujian (null = bobot bawaan ProctoringEvent::SCORE_DELTAS).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', fn (Blueprint $table) => $table->json('score_weights')->nullable());
    }

    public function down(): void
    {
        Schema::table('ujian', fn (Blueprint $table) => $table->dropColumn('score_weights'));
    }
};
