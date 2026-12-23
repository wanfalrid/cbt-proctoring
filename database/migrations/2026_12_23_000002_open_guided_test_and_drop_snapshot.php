<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Uji terpandu dibuka lewat link tanpa login, dan foto pelanggaran dihapus dari sistem.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->string('guided_token', 40)->nullable()->unique();
        });
        foreach (DB::table('ujian')->where('is_guided_test', true)->pluck('id') as $id) {
            DB::table('ujian')->where('id', $id)->update(['guided_token' => Str::lower(Str::random(12))]);
        }

        // Identitas dipisah dari hasil: hasil dan ekspor hanya memakai kode
        Schema::create('peserta_uji', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('exam_session_id')->nullable()->unique()->constrained('sesi_ujian')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name', 100)->nullable();
            $table->string('email')->nullable();
            $table->dateTime('consented_at');
            $table->timestamps();
            $table->unique(['exam_id', 'code']);
        });

        Schema::table('kejadian_pemantauan', function (Blueprint $table) {
            $table->dropColumn('snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('kejadian_pemantauan', fn (Blueprint $table) => $table->text('snapshot')->nullable());
        Schema::dropIfExists('peserta_uji');
        Schema::table('ujian', function (Blueprint $table) {
            $table->dropUnique(['guided_token']);
            $table->dropColumn('guided_token');
        });
    }
};
