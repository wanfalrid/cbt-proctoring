<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ProctoringEvent model for discrete violation events.
 * Sent immediately when a violation is detected.
 */
class ProctoringEvent extends Model
{
    use HasFactory;

    /**
     * Event type constants.
     */
    public const TYPE_FACE_MISSING = 'face_missing';
    public const TYPE_MULTI_FACE = 'multi_face';
    public const TYPE_LOOK_AWAY = 'look_away';
    public const TYPE_LOOK_DOWN = 'look_down';
    public const TYPE_TAB_SWITCH = 'tab_switch';
    public const TYPE_WINDOW_BLUR = 'window_blur';
    public const TYPE_SESSION_START = 'session_start';
    public const TYPE_SESSION_END = 'session_end';
    public const TYPE_CAMERA_ERROR = 'camera_error';
    public const TYPE_CONNECTION_LOST = 'connection_lost';
    public const TYPE_CONNECTION_RESTORED = 'connection_restored';

    /**
     * Score deltas for each event type.
     */
    public const SCORE_DELTAS = [
        self::TYPE_FACE_MISSING => 2,
        self::TYPE_MULTI_FACE => 5,
        self::TYPE_LOOK_AWAY => 2,
        self::TYPE_LOOK_DOWN => 2,
        self::TYPE_TAB_SWITCH => 3,
        self::TYPE_WINDOW_BLUR => 3,
        self::TYPE_SESSION_START => 0,
        self::TYPE_SESSION_END => 0,
        self::TYPE_CAMERA_ERROR => 0,
        self::TYPE_CONNECTION_LOST => 0,
        self::TYPE_CONNECTION_RESTORED => 0,
    ];

    protected $fillable = [
        'exam_session_id',
        'user_id',
        'client_timestamp',
        'event_type',
        'severity',
        'score_delta',
        'duration_ms',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'client_timestamp' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /**
     * Get the exam session this event belongs to.
     */
    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    /**
     * Get the user this event belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the default score delta for an event type.
     */
    public static function getScoreDelta(string $eventType): int
    {
        return self::SCORE_DELTAS[$eventType] ?? 0;
    }

    /**
     * Get human-readable event description.
     */
    public function getDescriptionAttribute(): string
    {
        return match($this->event_type) {
            self::TYPE_FACE_MISSING => 'Face not detected',
            self::TYPE_MULTI_FACE => 'Multiple faces detected',
            self::TYPE_LOOK_AWAY => 'Looking away from screen',
            self::TYPE_LOOK_DOWN => 'Looking down',
            self::TYPE_TAB_SWITCH => 'Switched browser tab',
            self::TYPE_WINDOW_BLUR => 'Window lost focus',
            self::TYPE_SESSION_START => 'Proctoring started',
            self::TYPE_SESSION_END => 'Proctoring ended',
            self::TYPE_CAMERA_ERROR => 'Camera error',
            self::TYPE_CONNECTION_LOST => 'Connection lost',
            self::TYPE_CONNECTION_RESTORED => 'Connection restored',
            default => 'Unknown event',
        };
    }

    /**
     * Check if this is a violation event.
     */
    public function isViolation(): bool
    {
        return in_array($this->event_type, [
            self::TYPE_FACE_MISSING,
            self::TYPE_MULTI_FACE,
            self::TYPE_LOOK_AWAY,
            self::TYPE_LOOK_DOWN,
            self::TYPE_TAB_SWITCH,
            self::TYPE_WINDOW_BLUR,
        ]);
    }
}
