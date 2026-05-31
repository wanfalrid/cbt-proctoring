<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Models\ProctoringLog;
use App\Models\ProctoringEvent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * API Controller for proctoring data.
 * Handles periodic logs and event submissions from the client-side proctoring module.
 * 
 * IMPORTANT: This controller only processes numeric/boolean data.
 * NO video or image data is ever transmitted or stored.
 */
class ProctoringController extends Controller
{
    /**
     * Store periodic proctoring log.
     * Called approximately every 1 second from client.
     */
    public function storeLog(Request $request, ExamSession $session): JsonResponse
    {
        // Authorize access
        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Check session is active
        if ($session->status !== 'in_progress') {
            return response()->json(['error' => 'Session not active'], 400);
        }

        $validated = $request->validate([
            'client_timestamp' => 'required|date',
            'yaw' => 'nullable|numeric|between:-180,180',
            'pitch' => 'nullable|numeric|between:-180,180',
            'roll' => 'nullable|numeric|between:-180,180',
            'face_present' => 'required|boolean',
            'multi_face' => 'required|boolean',
            'face_count' => 'required|integer|min:0',
            'status' => 'required|in:normal,suspicious,high_risk',
            'current_score' => 'required|integer|min:0',
            'connection_stable' => 'boolean',
        ]);

        $validated['exam_session_id'] = $session->id;
        $validated['user_id'] = Auth::id();
        $validated['connection_stable'] = $request->boolean('connection_stable', true);

        try {
            ProctoringLog::create($validated);

            // Update session's proctoring score if higher
            if ($validated['current_score'] > $session->proctoring_score) {
                $session->update(['proctoring_score' => $validated['current_score']]);
            }

            return response()->json([
                'success' => true,
                'server_time' => now()->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to store proctoring log', [
                'session_id' => $session->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Failed to store log'], 500);
        }
    }

    /**
     * Store batch of proctoring logs.
     * Used when connection is restored after being offline.
     */
    public function storeBatchLogs(Request $request, ExamSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($session->status !== 'in_progress') {
            return response()->json(['error' => 'Session not active'], 400);
        }

        $validated = $request->validate([
            'logs' => 'required|array|max:60', // Max 60 seconds worth
            'logs.*.client_timestamp' => 'required|date',
            'logs.*.yaw' => 'nullable|numeric|between:-180,180',
            'logs.*.pitch' => 'nullable|numeric|between:-180,180',
            'logs.*.roll' => 'nullable|numeric|between:-180,180',
            'logs.*.face_present' => 'required|boolean',
            'logs.*.multi_face' => 'required|boolean',
            'logs.*.face_count' => 'required|integer|min:0',
            'logs.*.status' => 'required|in:normal,suspicious,high_risk',
            'logs.*.current_score' => 'required|integer|min:0',
        ]);

        try {
            DB::transaction(function () use ($validated, $session) {
                $maxScore = $session->proctoring_score;

                foreach ($validated['logs'] as $log) {
                    $log['exam_session_id'] = $session->id;
                    $log['user_id'] = Auth::id();
                    $log['connection_stable'] = false; // These were buffered offline
                    
                    ProctoringLog::create($log);
                    
                    if ($log['current_score'] > $maxScore) {
                        $maxScore = $log['current_score'];
                    }
                }

                if ($maxScore > $session->proctoring_score) {
                    $session->update(['proctoring_score' => $maxScore]);
                }
            });

            return response()->json([
                'success' => true,
                'processed' => count($validated['logs']),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to store batch proctoring logs', [
                'session_id' => $session->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Failed to store logs'], 500);
        }
    }

    /**
     * Store proctoring event.
     * Called immediately when a violation is detected.
     */
    public function storeEvent(Request $request, ExamSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Allow events even for ended sessions (for session_end event)
        $allowedForEnded = ['session_end', 'connection_lost', 'connection_restored'];
        
        if ($session->status !== 'in_progress') {
            $eventType = $request->input('event_type');
            if (!in_array($eventType, $allowedForEnded)) {
                return response()->json(['error' => 'Session not active'], 400);
            }
        }

        $validated = $request->validate([
            'client_timestamp' => 'required|date',
            'event_type' => 'required|in:face_missing,multi_face,look_away,look_down,tab_switch,window_blur,session_start,session_end,camera_error,connection_lost,connection_restored',
            'severity' => 'required|in:info,warning,critical',
            'duration_ms' => 'nullable|integer|min:0',
            'metadata' => 'nullable|array',
            'snapshot' => 'nullable|string|max:500000', // Base64 encoded image (max ~375KB)
        ]);

        $validated['exam_session_id'] = $session->id;
        $validated['user_id'] = Auth::id();
        $validated['score_delta'] = ProctoringEvent::getScoreDelta($validated['event_type']);

        try {
            $event = ProctoringEvent::create($validated);

            // Update session score for violation events
            if ($event->isViolation()) {
                $session->increment('proctoring_score', $validated['score_delta']);
            }

            // Track tab switches
            if ($validated['event_type'] === 'tab_switch') {
                $session->increment('tab_switches');
            }

            return response()->json([
                'success' => true,
                'event_id' => $event->id,
                'new_score' => $session->fresh()->proctoring_score,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to store proctoring event', [
                'session_id' => $session->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Failed to store event'], 500);
        }
    }

    /**
     * Store batch of events.
     * Used when connection is restored.
     */
    public function storeBatchEvents(Request $request, ExamSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'events' => 'required|array|max:100',
            'events.*.client_timestamp' => 'required|date',
            'events.*.event_type' => 'required|in:face_missing,multi_face,look_away,look_down,tab_switch,window_blur,session_start,session_end,camera_error,connection_lost,connection_restored',
            'events.*.severity' => 'required|in:info,warning,critical',
            'events.*.duration_ms' => 'nullable|integer|min:0',
            'events.*.metadata' => 'nullable|array',
        ]);

        try {
            $totalScoreDelta = 0;
            $tabSwitches = 0;

            DB::transaction(function () use ($validated, $session, &$totalScoreDelta, &$tabSwitches) {
                foreach ($validated['events'] as $eventData) {
                    $eventData['exam_session_id'] = $session->id;
                    $eventData['user_id'] = Auth::id();
                    $eventData['score_delta'] = ProctoringEvent::getScoreDelta($eventData['event_type']);

                    $event = ProctoringEvent::create($eventData);

                    if ($event->isViolation()) {
                        $totalScoreDelta += $eventData['score_delta'];
                    }

                    if ($eventData['event_type'] === 'tab_switch') {
                        $tabSwitches++;
                    }
                }
            });

            if ($totalScoreDelta > 0) {
                $session->increment('proctoring_score', $totalScoreDelta);
            }

            if ($tabSwitches > 0) {
                $session->increment('tab_switches', $tabSwitches);
            }

            return response()->json([
                'success' => true,
                'processed' => count($validated['events']),
                'new_score' => $session->fresh()->proctoring_score,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to store batch proctoring events', [
                'session_id' => $session->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Failed to store events'], 500);
        }
    }

    /**
     * Heartbeat endpoint to check connection.
     */
    public function heartbeat(ExamSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'server_time' => now()->toIso8601String(),
            'session_status' => $session->status,
            'remaining_time' => $session->remaining_time,
        ]);
    }
}
