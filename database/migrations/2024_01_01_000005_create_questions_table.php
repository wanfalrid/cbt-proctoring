<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration for questions table.
 * Stores MCQ questions with options stored as JSON.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->onDelete('cascade');
            $table->text('question_text');
            $table->json('options'); // Array of option strings
            $table->integer('correct_option'); // Index of correct option (0-based)
            $table->integer('points')->default(1);
            $table->integer('order')->default(0); // For ordering questions
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
