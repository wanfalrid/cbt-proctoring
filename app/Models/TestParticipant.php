<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Identitas dan persetujuan peserta uji terpandu. Hanya terlihat oleh pengelola ujian.
 */
class TestParticipant extends Model
{
    protected $table = 'peserta_uji';

    protected $fillable = ['exam_id', 'exam_session_id', 'code', 'name', 'email', 'consented_at'];

    protected function casts(): array
    {
        return ['consented_at' => 'datetime'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }
}
