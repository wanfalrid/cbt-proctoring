<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Exam model representing a test/examination.
 * Contains metadata about the exam including duration, availability window, and settings.
 */
class Exam extends Model
{
    use HasFactory;

    protected $table = 'ujian';

    protected $fillable = [
        'created_by',
        'course_id',
        'title',
        'description',
        'duration_minutes',
        'passing_score',
        'available_from',
        'available_until',
        'is_active',
        'shuffle_questions',
        'shuffle_options',
        'max_proctoring_score',
        'score_weights',
    ];

    protected function casts(): array
    {
        return [
            'available_from' => 'datetime',
            'available_until' => 'datetime',
            'is_active' => 'boolean',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'is_guided_test' => 'boolean',
            'score_weights' => 'array',
        ];
    }

    /**
     * Bobot enam jenis pelanggaran pada ujian ini; yang tidak diatur memakai bobot bawaan.
     */
    public function scoreWeights(): array
    {
        return collect(ProctoringEvent::WEIGHTED_TYPES)
            ->map(fn ($label, $type) => (int) ($this->score_weights[$type] ?? ProctoringEvent::getScoreDelta($type)))
            ->all();
    }

    public function scoreWeight(string $eventType): int
    {
        return $this->scoreWeights()[$eventType] ?? ProctoringEvent::getScoreDelta($eventType);
    }

    /**
     * Bobot dikunci sejak ada peserta, agar semua peserta satu ujian dinilai dengan bobot yang sama.
     */
    public function weightsLocked(): bool
    {
        return $this->exists && $this->sessions()->exists();
    }

    /**
     * Get the supervisor who created this exam.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get questions for this exam.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Ujian yang boleh dilihat mahasiswa: ujian umum (tanpa kelas)
     * atau ujian dari kelas yang diikutinya.
     */
    public function scopeVisibleTo($query, User $user)
    {
        return $query->where('is_guided_test', false)->where(function ($q) use ($user) {
            $q->whereNull('course_id')
                ->orWhereIn('course_id', $user->enrolledCourses()->pluck('kelas.id'));
        });
    }

    /**
     * Status ketersediaan untuk label tampilan.
     * upcoming | open | closed | draft
     */
    public function getAvailabilityAttribute(): string
    {
        if (! $this->is_active) {
            return 'draft';
        }
        $now = now();
        if ($now->lt($this->available_from)) {
            return 'upcoming';
        }
        if ($now->gt($this->available_until)) {
            return 'closed';
        }

        return 'open';
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    /**
     * Get all sessions for this exam.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ExamSession::class);
    }

    /**
     * Check if exam is currently available.
     */
    public function isAvailable(): bool
    {
        $now = now();

        return $this->is_active
            && $now->gte($this->available_from)
            && $now->lte($this->available_until);
    }

    /**
     * Get total points for this exam.
     */
    public function getTotalPointsAttribute(): int
    {
        return $this->questions()->sum('points');
    }

    /**
     * Get number of questions.
     */
    public function getQuestionCountAttribute(): int
    {
        return $this->questions()->count();
    }
}
