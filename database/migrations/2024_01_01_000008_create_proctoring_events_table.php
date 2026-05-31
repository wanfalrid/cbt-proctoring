<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration for proctoring_events table.
 * Stores discrete violation events (sent immediately when detected).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proctoring_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained('exam_sessions')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('client_timestamp'); // When event occurred on client
            
            // Event classification
            $table->enum('event_type', [
                'face_missing',      // Face not detected
                'multi_face',        // Multiple faces detected
                'look_away',         // Excessive yaw (looking sideways)
                'look_down',         // Excessive pitch (looking down)
                'tab_switch',        // Browser tab lost focus
                'window_blur',       // Window lost focus
                'session_start',     // Proctoring session started
                'session_end',       // Proctoring session ended
                'camera_error',      // Camera access error
                'connection_lost',   // Connection to server lost
                'connection_restored' // Connection restored
            ]);
            
            $table->enum('severity', ['info', 'warning', 'critical'])->default('warning');
            $table->integer('score_delta')->default(0); // Points added for this event
            $table->integer('duration_ms')->nullable(); // Duration of violation in ms
            $table->json('metadata')->nullable(); // Additional event data
            $table->text('snapshot')->nullable(); // Base64 encoded image snapshot
            
            $table->timestamps();
            
            // Index for efficient querying
            $table->index(['exam_session_id', 'event_type']);
            $table->index(['exam_session_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proctoring_events');
    }
};
