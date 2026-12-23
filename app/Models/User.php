<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * User model with role-based access control.
 * Supports 'student' and 'supervisor' roles.
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'student_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Check if user is a supervisor.
     */
    public function isSupervisor(): bool
    {
        return $this->role === 'supervisor';
    }

    /**
     * Check if user is a student.
     */
    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    /**
     * Akun sementara peserta uji terpandu, dibuat otomatis tanpa login.
     */
    public function isParticipant(): bool
    {
        return $this->role === 'participant';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Label peran dalam Bahasa Indonesia untuk tampilan.
     */
    public function getRoleLabelAttribute(): string
    {
        return $this->isParticipant() ? 'Peserta uji' : (self::roleLabels()[$this->role] ?? ucfirst((string) $this->role));
    }

    public static function roleLabels(): array
    {
        return [
            'admin' => 'Admin',
            'supervisor' => 'Dosen',
            'student' => 'Mahasiswa',
        ];
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim(preg_replace('/^(Dr|Prof|Ir)\.?\s+/i', '', $this->name)));

        return strtoupper(mb_substr($words[0] ?? '', 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }

    /**
     * Kelas yang diampu (untuk dosen).
     */
    public function taughtCourses(): HasMany
    {
        return $this->hasMany(Course::class, 'lecturer_id');
    }

    /**
     * Kelas yang boleh dikelola: semua untuk admin, yang diampu untuk dosen.
     */
    public function manageableCourses(): Builder
    {
        return Course::query()->unless($this->isAdmin(), fn ($q) => $q->where('lecturer_id', $this->id));
    }

    /**
     * Ujian yang boleh dikelola: semua untuk admin, buatan sendiri untuk dosen.
     */
    public function manageableExams(): Builder
    {
        return Exam::query()->unless($this->isAdmin(), fn ($q) => $q->where('created_by', $this->id));
    }

    public function canManageCourse(Course $course): bool
    {
        return $this->isAdmin() || $course->lecturer_id === $this->id;
    }

    public function canManageExam(Exam $exam): bool
    {
        return $this->isAdmin() || $exam->created_by === $this->id;
    }

    /**
     * Kelas yang diikuti (untuk mahasiswa).
     */
    public function enrolledCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'peserta_kelas')->withTimestamps();
    }

    /**
     * Get exams created by this user (for supervisors).
     */
    public function createdExams(): HasMany
    {
        return $this->hasMany(Exam::class, 'created_by');
    }

    /**
     * Get exam sessions for this user (for students).
     */
    public function examSessions(): HasMany
    {
        return $this->hasMany(ExamSession::class);
    }

    /**
     * Sesi ujian biasa. Uji terpandu tidak dinilai dan boleh diulang,
     * sehingga tidak ikut dalam nilai maupun daftar ujian yang selesai.
     */
    public function gradedSessions(): HasMany
    {
        return $this->examSessions()->whereRelation('exam', 'is_guided_test', false);
    }

    /**
     * Get proctoring logs for this user.
     */
    public function proctoringLogs(): HasMany
    {
        return $this->hasMany(ProctoringLog::class);
    }

    /**
     * Get proctoring events for this user.
     */
    public function proctoringEvents(): HasMany
    {
        return $this->hasMany(ProctoringEvent::class);
    }
}
