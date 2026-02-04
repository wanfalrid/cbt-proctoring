<?php

use App\Http\Controllers\Api\ProctoringController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Proctoring API endpoints for receiving logs and events from the client.
| All endpoints require authentication via session/CSRF.
|
*/

Route::middleware(['web', 'auth'])->prefix('proctoring')->group(function () {
    // Heartbeat for connection checking
    Route::get('/session/{session}/heartbeat', [ProctoringController::class, 'heartbeat'])
        ->name('api.proctoring.heartbeat');

    // Store single log entry (every ~1 second)
    Route::post('/session/{session}/log', [ProctoringController::class, 'storeLog'])
        ->name('api.proctoring.log');

    // Store batch logs (when reconnecting)
    Route::post('/session/{session}/logs/batch', [ProctoringController::class, 'storeBatchLogs'])
        ->name('api.proctoring.logs.batch');

    // Store single event (immediate violation)
    Route::post('/session/{session}/event', [ProctoringController::class, 'storeEvent'])
        ->name('api.proctoring.event');

    // Store batch events (when reconnecting)
    Route::post('/session/{session}/events/batch', [ProctoringController::class, 'storeBatchEvents'])
        ->name('api.proctoring.events.batch');
});
