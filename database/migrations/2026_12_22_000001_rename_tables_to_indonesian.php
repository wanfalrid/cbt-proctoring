<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Menyeragamkan nama tabel domain ke bahasa Indonesia.
 * Data yang sudah ada tetap tersimpan karena tabel hanya diganti namanya.
 */
return new class extends Migration
{
    private const TABLES = [
        'users' => 'pengguna',
        'courses' => 'kelas',
        'course_user' => 'peserta_kelas',
        'materials' => 'materi',
        'exams' => 'ujian',
        'questions' => 'soal',
        'exam_sessions' => 'sesi_ujian',
        'proctoring_logs' => 'log_pemantauan',
        'proctoring_events' => 'kejadian_pemantauan',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $from => $to) {
            Schema::rename($from, $to);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $from => $to) {
            Schema::rename($to, $from);
        }
    }
};
