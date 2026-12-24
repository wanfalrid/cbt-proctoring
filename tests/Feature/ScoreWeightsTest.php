<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bobot pelanggaran dapat diatur dosen untuk setiap ujian.
 */
class ScoreWeightsTest extends TestCase
{
    use RefreshDatabase;

    private const WEIGHTS = ['look_away' => 1, 'look_down' => 0, 'face_missing' => 2, 'tab_switch' => 4, 'window_blur' => 3, 'multi_face' => 10];

    private User $dosen;

    private Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dosen = User::factory()->create(['role' => 'supervisor']);
        $this->exam = Exam::create(['created_by' => $this->dosen->id, 'is_active' => true] + $this->form());
        Question::create(['exam_id' => $this->exam->id, 'question_text' => 'Q', 'options' => ['A', 'B'], 'correct_option' => 0, 'points' => 10, 'order' => 1]);
    }

    private function form(array $extra = []): array
    {
        return $extra + ['title' => 'Uji bobot', 'duration_minutes' => 30, 'passing_score' => 60, 'max_proctoring_score' => 12, 'is_active' => 1,
            'available_from' => now()->subHour()->format('Y-m-d H:i:s'), 'available_until' => now()->addDay()->format('Y-m-d H:i:s')];
    }

    private function openSession(): ExamSession
    {
        return ExamSession::create(['exam_id' => $this->exam->id, 'user_id' => User::factory()->create(['role' => 'student'])->id, 'started_at' => now(), 'status' => 'in_progress', 'answers' => []]);
    }

    private function event(string $type): array
    {
        return ['client_timestamp' => now()->toIso8601String(), 'event_type' => $type, 'severity' => 'warning'];
    }

    public function test_exam_without_custom_weights_uses_defaults(): void
    {
        $this->assertSame(['look_away' => 2, 'look_down' => 2, 'face_missing' => 2, 'tab_switch' => 3, 'window_blur' => 3, 'multi_face' => 5], $this->exam->fresh()->scoreWeights());
        $this->actingAs($this->dosen)->put(route('supervisor.exams.update', $this->exam), $this->form())->assertSessionHasNoErrors();
        $this->assertNull($this->exam->fresh()->score_weights);
    }

    public function test_lecturer_sets_weights_when_creating_and_editing(): void
    {
        $this->actingAs($this->dosen)->post(route('supervisor.exams.store'), $this->form(['available_from' => now()->addHour()->format('Y-m-d H:i:s'), 'title' => 'Baru', 'score_weights' => self::WEIGHTS]))->assertSessionHasNoErrors();
        $this->assertSame(self::WEIGHTS, Exam::firstWhere('title', 'Baru')->scoreWeights());

        $this->put(route('supervisor.exams.update', $this->exam), $this->form(['score_weights' => self::WEIGHTS]))->assertSessionHasNoErrors();
        $this->assertSame(self::WEIGHTS, $this->exam->fresh()->scoreWeights());
        $this->get(route('supervisor.exams.show', $this->exam))->assertOk()->assertSee('Bobot pelanggaran');
    }

    public function test_weight_must_be_between_zero_and_ten(): void
    {
        foreach ([-1, 11, 'dua', ''] as $bad) {
            $this->actingAs($this->dosen)->put(route('supervisor.exams.update', $this->exam), $this->form(['score_weights' => ['look_away' => $bad] + self::WEIGHTS]))->assertSessionHasErrors('score_weights.look_away');
        }
        $this->put(route('supervisor.exams.update', $this->exam), $this->form(['score_weights' => ['session_start' => 9] + self::WEIGHTS]))->assertSessionHasErrors('score_weights');
        $this->assertNull($this->exam->fresh()->score_weights);
    }

    public function test_score_and_status_follow_the_exam_weights(): void
    {
        $this->exam->update(['score_weights' => self::WEIGHTS]);
        $session = $this->openSession();
        $this->actingAs($session->user);
        $this->get(route('student.exams.take', $session))->assertOk()->assertSee('"multi_face":10', false);
        $this->postJson(route('api.proctoring.event', $session), $this->event('look_down'))->assertOk()->assertJson(['new_score' => 0]);
        $this->postJson(route('api.proctoring.event', $session), $this->event('multi_face'))->assertOk()->assertJson(['new_score' => 10]);
        $this->postJson(route('api.proctoring.events.batch', $session), ['events' => [$this->event('look_away'), $this->event('look_away')]])->assertOk();
        $this->postJson(route('student.exams.submit', $session))->assertOk();
        $this->assertSame([12, 'flagged'], [$session->refresh()->proctoring_score, $session->status]);
    }

    public function test_weights_are_locked_once_a_participant_has_started(): void
    {
        $this->openSession();
        $this->actingAs($this->dosen)->get(route('supervisor.exams.edit', $this->exam))->assertOk()->assertSee('Bobot dikunci');
        $this->put(route('supervisor.exams.update', $this->exam), $this->form(['score_weights' => self::WEIGHTS]))->assertSessionHasErrors('score_weights');
        $this->put(route('supervisor.exams.update', $this->exam), $this->form(['title' => 'Judul baru', 'max_proctoring_score' => 20]))->assertSessionHasNoErrors();
        $this->assertSame(['Judul baru', 20, 2], [$this->exam->fresh()->title, (int) $this->exam->fresh()->max_proctoring_score, $this->exam->fresh()->scoreWeight('look_away')]);
    }
}
