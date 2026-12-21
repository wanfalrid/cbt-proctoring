<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah kolom role dari enum menjadi string agar mendukung peran admin.
     * Nilai yang dipakai: admin, supervisor (Dosen), student (Mahasiswa).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('student')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['student', 'supervisor'])->default('student')->change();
        });
    }
};
