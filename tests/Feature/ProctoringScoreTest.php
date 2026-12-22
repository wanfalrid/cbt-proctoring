<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Skor sesi harus sama dengan S = Σ(wᵢ × nᵢ), yaitu jumlah bobot kejadian
 * pelanggaran yang diterima server, apa pun urutan datangnya log dan kejadian.
 */
class ProctoringScoreTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private ExamSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $dosen = User::factory()->create(['role' => 'supervisor']);
        $this->student = User::factory()->create(['role' => 'student']);
        $exam = Exam::create([
            'created_by' => $dosen->id, 'title' => 'Uji skor', 'duration_minutes' => 30, 'passing_score' => 60,
            'available_from' => now()->subHour(), 'available_until' => now()->addDay(), 'is_active' => true,
            'max_proctoring_score' => 50,
        ]);
        Question::create(['exam_id' => $exam->id, 'question_text' => 'Q', 'options' => ['A', 'B'], 'correct_option' => 0, 'points' => 10, 'order' => 1]);
        $this->session = ExamSession::create([
            'exam_id' => $exam->id, 'user_id' => $this->student->id, 'started_at' => now(), 'status' => 'in_progress',
        ]);
    }

    private function log(int $clientScore): array
    {
        return [
            'client_timestamp' => now()->toIso8601String(), 'yaw' => 1.0, 'pitch' => 2.0, 'roll' => 0.0,
            'face_present' => true, 'multi_face' => false, 'face_count' => 1, 'status' => 'normal',
            'current_score' => $clientScore,
        ];
    }

    private function event(string $type): array
    {
        return ['client_timestamp' => now()->toIso8601String(), 'event_type' => $type, 'severity' => 'warning'];
    }

    public function test_log_arriving_before_its_event_does_not_double_count(): void
    {
        // Peramban sudah menaikkan skor lokal menjadi 3, log tiba lebih dulu
        $this->actingAs($this->student)->postJson(route('api.proctoring.log', $this->session), $this->log(3))->assertOk();
        $this->actingAs($this->student)->postJson(route('api.proctoring.event', $this->session), $this->event('tab_switch'))->assertOk();

        $this->assertSame(3, $this->session->fresh()->proctoring_score);
    }

    public function test_offline_flush_does_not_double_count(): void
    {
        // Urutan pengiriman antrean offline di proctoring.js: log dulu, lalu kejadian
        $this->actingAs($this->student)->postJson(route('api.proctoring.logs.batch', $this->session), ['logs' => [$this->log(5), $this->log(7)]])->assertOk();
        $this->actingAs($this->student)->postJson(route('api.proctoring.events.batch', $this->session), [
            'events' => [$this->event('multi_face'), $this->event('look_away')],
        ])->assertOk();

        $this->assertSame(7, $this->session->fresh()->proctoring_score);
    }

    public function test_score_equals_weighted_sum_of_received_events(): void
    {
        foreach (['look_away', 'look_away', 'look_down', 'face_missing', 'tab_switch', 'window_blur', 'multi_face', 'session_start'] as $type) {
            $this->actingAs($this->student)->postJson(route('api.proctoring.event', $this->session), $this->event($type))->assertOk();
        }

        // 2×2 + 2 + 2 + 3 + 3 + 5 = 19 (session_start berbobot 0)
        $this->assertSame(19, $this->session->fresh()->proctoring_score);
    }

    public function test_client_reported_score_alone_cannot_change_session_score(): void
    {
        $this->actingAs($this->student)->postJson(route('api.proctoring.log', $this->session), $this->log(40))->assertOk();

        $this->assertSame(0, $this->session->fresh()->proctoring_score);
    }

    /**
     * Batas keputusan (Tabel 4.20): skor 19 dibandingkan beberapa ambang.
     * Status Perlu Ditinjau (flagged) bila S >= ambang, selain itu Selesai.
     */
    public function test_session_status_boundary_against_threshold(): void
    {
        $cases = [[50, 'completed'], [20, 'completed'], [19, 'flagged'], [15, 'flagged']];

        foreach ($cases as [$threshold, $expected]) {
            $this->session->exam->update(['max_proctoring_score' => $threshold]);
            $session = ExamSession::create([
                'exam_id' => $this->session->exam_id, 'user_id' => User::factory()->create(['role' => 'student'])->id,
                'started_at' => now(), 'status' => 'in_progress', 'answers' => [],
            ]);
            foreach (['look_away', 'look_away', 'look_down', 'face_missing', 'tab_switch', 'window_blur', 'multi_face'] as $type) {
                $this->actingAs($session->user)->postJson(route('api.proctoring.event', $session), $this->event($type))->assertOk();
            }
            $this->actingAs($session->user)->postJson(route('student.exams.submit', $session))->assertOk();

            $session->refresh();
            $this->assertSame(19, $session->proctoring_score, "skor pada ambang {$threshold}");
            $this->assertSame($expected, $session->status, "status pada ambang {$threshold}");
        }
    }
}
