<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu langkah aba-aba yang sudah dijalankan pada sesi uji terpandu.
 */
class GuidedStep extends Model
{
    protected $table = 'langkah_uji';

    protected $fillable = ['exam_session_id', 'step_key', 'started_ms', 'ended_ms', 'is_valid', 'invalid_reason', 'self_report'];

    protected function casts(): array
    {
        return ['started_ms' => 'integer', 'ended_ms' => 'integer', 'is_valid' => 'boolean', 'self_report' => 'boolean'];
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }
}
