<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uji terpandu: sesi ujian yang memberi aba-aba gerakan dan mencatat waktunya,
 * sehingga hasil deteksi dapat dibandingkan dengan aba-aba secara otomatis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->boolean('is_guided_test')->default(false);
        });

        Schema::table('sesi_ujian', function (Blueprint $table) {
            $table->json('test_info')->nullable(); // kode peserta, kacamata, cahaya, jarak, pengecualian
        });

        Schema::create('langkah_uji', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained('sesi_ujian')->cascadeOnDelete();
            $table->string('step_key', 30);
            $table->unsignedBigInteger('started_ms'); // waktu peramban, epoch milidetik
            $table->unsignedBigInteger('ended_ms');
            $table->boolean('is_valid')->default(true);
            $table->string('invalid_reason')->nullable();
            $table->timestamps();
            $table->unique(['exam_session_id', 'step_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('langkah_uji');
        Schema::table('sesi_ujian', fn (Blueprint $table) => $table->dropColumn('test_info'));
        Schema::table('ujian', fn (Blueprint $table) => $table->dropColumn('is_guided_test'));
    }
};
