<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration for proctoring_logs table.
 * Stores periodic snapshots of proctoring data (sent every ~1 second).
 * Contains numeric data only - NO video or image data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proctoring_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained('exam_sessions')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('client_timestamp'); // Timestamp from client
            
            // Head pose data (in degrees)
            $table->float('yaw')->nullable();   // Left/right rotation
            $table->float('pitch')->nullable(); // Up/down rotation
            $table->float('roll')->nullable();  // Tilt
            
            // Detection flags
            $table->boolean('face_present')->default(false);
            $table->boolean('multi_face')->default(false);
            $table->integer('face_count')->default(0);
            
            // Status
            $table->enum('status', ['normal', 'suspicious', 'high_risk'])->default('normal');
            $table->integer('current_score')->default(0); // Running proctoring score
            
            // Connection info
            $table->boolean('connection_stable')->default(true);
            
            $table->timestamps();
            
            // Index for efficient querying
            $table->index(['exam_session_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proctoring_logs');
    }
};
