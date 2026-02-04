<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration for exam_sessions table.
 * Tracks individual exam attempts by students.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->datetime('started_at');
            $table->datetime('ended_at')->nullable();
            $table->enum('status', ['in_progress', 'completed', 'abandoned', 'flagged'])->default('in_progress');
            $table->json('answers')->nullable(); // Stores {question_id: selected_option}
            $table->integer('score')->nullable(); // Final exam score
            $table->integer('total_points')->nullable();
            $table->integer('proctoring_score')->default(0); // Cumulative violation score
            $table->boolean('camera_granted')->default(false);
            $table->boolean('consent_given')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->integer('tab_switches')->default(0);
            $table->integer('reload_attempts')->default(0);
            $table->timestamps();
            
            // Ensure one active session per user per exam
            $table->unique(['exam_id', 'user_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_sessions');
    }
};
