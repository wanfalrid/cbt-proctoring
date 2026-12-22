<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Question model for MCQ questions.
 * Options are stored as JSON array.
 */
class Question extends Model
{
    use HasFactory;

    protected $table = 'soal';

    protected $fillable = [
        'exam_id',
        'question_text',
        'options',
        'correct_option',
        'points',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }

    /**
     * Get the exam this question belongs to.
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Check if a given option index is correct.
     */
    public function isCorrect(int $optionIndex): bool
    {
        return $this->correct_option === $optionIndex;
    }

    /**
     * Get option text by index.
     */
    public function getOptionText(int $index): ?string
    {
        return $this->options[$index] ?? null;
    }
}
