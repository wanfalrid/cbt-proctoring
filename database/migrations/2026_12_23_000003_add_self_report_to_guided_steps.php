<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengakuan peserta setelah uji: apakah gerakan itu benar-benar dilakukan (null = tidak ditanya).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('langkah_uji', fn (Blueprint $table) => $table->boolean('self_report')->nullable());
    }

    public function down(): void
    {
        Schema::table('langkah_uji', fn (Blueprint $table) => $table->dropColumn('self_report'));
    }
};
