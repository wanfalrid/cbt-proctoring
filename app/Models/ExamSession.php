<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * ExamSession model representing a student's exam attempt.
 * Tracks progress, answers, scores, and proctoring data.
 */
class ExamSession extends Model
{
    use HasFactory;

    protected $table = 'sesi_ujian';

    protected $fillable = [
        'exam_id',
        'user_id',
        'started_at',
        'ended_at',
        'status',
        'answers',
        'score',
        'total_points',
        'proctoring_score',
        'camera_granted',
        'consent_given',
        'ip_address',
        'user_agent',
        'tab_switches',
        'reload_attempts',
        'test_info',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'answers' => 'array',
            'camera_granted' => 'boolean',
            'consent_given' => 'boolean',
            'test_info' => 'array',
        ];
    }

    /**
     * Get the exam for this session.
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Get the student for this session.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get proctoring logs for this session.
     */
    public function proctoringLogs(): HasMany
    {
        return $this->hasMany(ProctoringLog::class);
    }

    /**
     * Get proctoring events for this session.
     */
    public function proctoringEvents(): HasMany
    {
        return $this->hasMany(ProctoringEvent::class);
    }

    /**
     * Identitas peserta uji terpandu.
     */
    public function participant(): HasOne
    {
        return $this->hasOne(TestParticipant::class);
    }

    /**
     * Langkah uji terpandu yang sudah dijalankan.
     */
    public function guidedSteps(): HasMany
    {
        return $this->hasMany(GuidedStep::class);
    }

    /**
     * Check if session is still in progress.
     */
    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    /**
     * Check if exam time has expired.
     */
    public function hasExpired(): bool
    {
        if (! $this->started_at || ! $this->exam) {
            return false;
        }

        $endTime = $this->started_at->addMinutes($this->exam->duration_minutes);

        return now()->gte($endTime);
    }

    /**
     * Get remaining time in seconds.
     */
    public function getRemainingTimeAttribute(): int
    {
        if (! $this->started_at || ! $this->exam) {
            return 0;
        }

        $endTime = $this->started_at->addMinutes($this->exam->duration_minutes);
        $remaining = now()->diffInSeconds($endTime, false);

        return max(0, $remaining);
    }

    /**
     * Calculate and set the final score.
     */
    public function calculateScore(): void
    {
        if (! $this->answers || ! $this->exam) {
            $this->score = 0;
            $this->total_points = 0;

            return;
        }

        $score = 0;
        $totalPoints = 0;

        foreach ($this->exam->questions as $question) {
            $totalPoints += $question->points;
            $answer = $this->answers[$question->id] ?? null;

            if ($answer !== null && $question->isCorrect((int) $answer)) {
                $score += $question->points;
            }
        }

        $this->score = $score;
        $this->total_points = $totalPoints;
    }

    /**
     * Get percentage score.
     */
    public function getPercentageScoreAttribute(): float
    {
        if (! $this->total_points || $this->total_points === 0) {
            return 0;
        }

        return round(($this->score / $this->total_points) * 100, 2);
    }

    /**
     * Check if proctoring score indicates high risk.
     */
    /**
     * Hitung ulang skor pelanggaran dari kejadian yang tersimpan di server:
     * S = Σ(wᵢ × nᵢ). Skor kiriman peramban tidak dipakai agar tidak terjadi
     * penghitungan ganda saat log tiba lebih dulu atau antrean offline dikirim.
     */
    public function recalculateProctoringScore(): int
    {
        $score = (int) $this->proctoringEvents()->sum('score_delta');
        $this->forceFill(['proctoring_score' => $score])->save();

        return $score;
    }

    public function isPassed(): bool
    {
        return $this->percentage_score >= ($this->exam->passing_score ?? 0);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'in_progress' => 'Berlangsung',
            'completed' => 'Selesai',
            'flagged' => 'Perlu ditinjau',
            'abandoned' => 'Ditinggalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function isHighRisk(): bool
    {
        return $this->proctoring_score >= ($this->exam->max_proctoring_score ?? 50);
    }

    /**
     * Get latest proctoring status.
     */
    public function getLatestStatusAttribute(): string
    {
        $latestLog = $this->proctoringLogs()->latest()->first();

        return $latestLog ? $latestLog->status : 'unknown';
    }

    /**
     * Get count of suspicious events.
     */
    public function getSuspiciousEventCountAttribute(): int
    {
        return $this->proctoringEvents()
            ->whereIn('severity', ['warning', 'critical'])
            ->count();
    }
}
