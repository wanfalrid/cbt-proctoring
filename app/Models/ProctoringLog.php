<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * ProctoringLog model for periodic proctoring snapshots.
 * Stores numeric/boolean data only - NO video or image data.
 * Logs are sent from client approximately every 1 second.
 */
class ProctoringLog extends Model
{
    use HasFactory;

    protected $table = 'log_pemantauan';

    protected $fillable = [
        'exam_session_id',
        'user_id',
        'client_timestamp',
        'yaw',
        'pitch',
        'roll',
        'face_present',
        'multi_face',
        'face_count',
        'status',
        'current_score',
        'connection_stable',
    ];

    protected function casts(): array
    {
        return [
            'client_timestamp' => 'datetime',
            'yaw' => 'float',
            'pitch' => 'float',
            'roll' => 'float',
            'face_present' => 'boolean',
            'multi_face' => 'boolean',
            'connection_stable' => 'boolean',
        ];
    }

    /**
     * Get the exam session this log belongs to.
     */
    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    /**
     * Get the user this log belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if this log indicates suspicious behavior.
     */
    public function isSuspicious(): bool
    {
        return $this->status !== 'normal';
    }

    /**
     * Peramban mengirim waktu dalam UTC; simpan dalam zona waktu aplikasi
     * agar cocok dengan waktu sesi dan catatan pengamat.
     */
    public function setClientTimestampAttribute($value): void
    {
        $this->attributes['client_timestamp'] = $this->fromDateTime(
            Carbon::parse($value)->setTimezone(config('app.timezone'))
        );
    }
}
