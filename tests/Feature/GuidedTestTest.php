<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\GuidedStep;
use App\Models\User;
use App\Support\GuidedTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuidedTestTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen;

    private User $student;

    private Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dosen = User::factory()->create(['role' => 'supervisor']);
        $this->student = User::factory()->create(['role' => 'student']);
        $this->actingAs($this->dosen)->post(route('supervisor.guided.store'))->assertRedirect();
        $this->exam = Exam::firstOrFail();
    }

    private function start(string $code): ExamSession
    {
        $this->travel(1)->seconds();
        $this->actingAs($this->student)->post(route('student.exams.start', $this->exam), [
            'code' => $code, 'glasses' => 1, 'lighting' => 'terang', 'distance_cm' => 60, 'camera_granted' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        return ExamSession::latest('id')->first();
    }

    /** Jalankan semua langkah berjarak 60 detik; $events: [langkah => [[detik sejak mulai langkah, jenis]]] */
    private function perform(ExamSession $session, array $events): void
    {
        $base = now()->startOfSecond();
        foreach (array_keys(GuidedTest::STEPS) as $i => $key) {
            $at = $base->copy()->addMinutes($i);
            $this->actingAs($this->student)->postJson(route('student.exams.step', $session), [
                'step_key' => $key, 'started_ms' => $at->getTimestampMs() + 400,
                'ended_ms' => $at->getTimestampMs() + 400 + min(GuidedTest::STEPS[$key]['hold'], 6000),
            ])->assertOk();
            foreach ($events[$key] ?? [] as [$sec, $type]) {
                $this->actingAs($this->student)->postJson(route('api.proctoring.event', $session), [
                    'client_timestamp' => $at->copy()->addSeconds($sec)->utc()->toISOString(), 'event_type' => $type, 'severity' => 'warning',
                ])->assertOk();
            }
        }
        $this->actingAs($this->student)->postJson(route('student.exams.submit', $session))->assertOk();
    }

    private const PERFECT = [
        'look_left' => [[3, 'look_away']], 'look_right' => [[3, 'look_away']], 'down' => [[4, 'look_down']],
        'leave' => [[3, 'face_missing']], 'two_faces' => [[2, 'multi_face']], 'tab' => [[0, 'tab_switch']], 'app' => [[1, 'window_blur']],
    ];

    private function summary(): array
    {
        return GuidedTest::summarize($this->exam->sessions()->with(['guidedSteps', 'proctoringEvents'])->get()->filter(fn ($s) => GuidedTest::isCounted($s)));
    }

    public function test_perfect_run_gives_full_marks(): void
    {
        $this->perform($this->start('P01'), self::PERFECT);
        $r = $this->summary();

        $this->assertSame(['TP' => 7, 'FN' => 0, 'FP' => 0, 'TN' => 4], $r['matrix']);
        $this->assertEquals(1.0, $r['accuracy']);
        $this->assertEquals(1.0, $r['all']['f1']);
        $this->assertSame(19, ExamSession::first()->proctoring_score);
        $this->actingAs($this->dosen)->get(route('supervisor.guided.results', $this->exam))->assertOk()->assertSee('P01')->assertSee('100,0%');
    }

    public function test_misses_wrong_types_and_stray_alarms_are_counted(): void
    {
        $this->perform($this->start('P01'), array_merge(self::PERFECT, [
            'look_left' => [],                                             // terlewat
            'look_quick' => [[1, 'look_away']],                            // alarm keliru di langkah normal
            'leave' => [[2, 'look_away'], [3, 'face_missing']],            // terdeteksi, ditambah alarm jenis lain
            'down' => [[4, 'look_down'], [30, 'look_down']],               // alarm kedua di sela langkah
        ]));
        $r = $this->summary();

        $this->assertSame(['TP' => 6, 'FN' => 1, 'FP' => 1, 'TN' => 3], $r['matrix']);
        $this->assertEqualsWithDelta(9 / 11, $r['accuracy'], 1e-9);
        $this->assertSame([1, 2, 1], [$r['types']['look_away']['tp'], $r['types']['look_away']['fp'], $r['types']['look_away']['fn']]);
        $this->assertSame([1, 1, 0], [$r['types']['look_down']['tp'], $r['types']['look_down']['fp'], $r['types']['look_down']['fn']]);
        $this->assertEqualsWithDelta(6 / 9, $r['all']['precision'], 1e-9);
        $this->assertEqualsWithDelta(6 / 7, $r['all']['recall'], 1e-9);
    }

    public function test_invalid_step_and_excluded_participant_need_a_reason(): void
    {
        $session = $this->start('P01');
        $this->perform($session, array_merge(self::PERFECT, ['look_left' => []]));
        $step = GuidedStep::where('step_key', 'look_left')->first();

        $this->actingAs($this->dosen)->patch(route('supervisor.guided.step.update', $step), ['is_valid' => 0])->assertSessionHasErrors('reason');
        $this->patch(route('supervisor.guided.step.update', $step), ['is_valid' => 0, 'reason' => 'Peserta tidak menoleh'])->assertSessionHasNoErrors();
        $this->assertSame(10, $this->summary()['steps']);
        $this->assertEquals(1.0, $this->summary()['accuracy']);

        $this->patch(route('supervisor.guided.session.update', $session), ['include' => 0])->assertSessionHasErrors('reason');
        $this->patch(route('supervisor.guided.session.update', $session), ['include' => 0, 'reason' => 'Uji coba'])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->summary()['steps']);

        $csv = $this->get(route('supervisor.guided.export', $this->exam))->assertOk()->streamedContent();
        $this->assertStringContainsString('Uji coba', $csv);
        $this->assertStringContainsString('Peserta tidak menoleh', $csv);
    }

    public function test_one_account_serves_many_participants_without_affecting_grades(): void
    {
        $this->perform($this->start('P01'), self::PERFECT);
        $this->actingAs($this->student)->get(route('student.exams.available'))->assertOk()->assertSee('Mulai ujian');
        $this->post(route('student.exams.start', $this->exam), ['code' => 'p01', 'glasses' => 0, 'lighting' => 'redup', 'distance_cm' => 60])
            ->assertSessionHasErrors('code');

        $second = $this->start('P02');
        $third = $this->start('P03'); // P02 ditinggalkan
        $this->assertTrue($this->start('P03')->is($third)); // klik ganda tidak membuat sesi baru
        $this->assertSame('abandoned', $second->fresh()->status);
        $this->assertSame('in_progress', $third->status);
        $this->assertSame(0, $this->student->gradedSessions()->count());
        $this->get(route('student.exams.take', $third))->assertOk()->assertSee('guided-panel')->assertSee('peserta P03');
        $this->get(route('student.exams.consent', $this->exam))->assertOk()->assertSee('P03');
        $this->get(route('student.dashboard'))->assertOk();
        $this->get(route('student.grades'))->assertOk();
    }

    public function test_access_is_restricted(): void
    {
        $session = $this->start('P01');
        $payload = ['step_key' => 'normal', 'started_ms' => 1000, 'ended_ms' => 2000];
        $other = User::factory()->create(['role' => 'student']);
        $this->actingAs($other)->postJson(route('student.exams.step', $session), $payload)->assertForbidden();
        $this->actingAs($this->student)->postJson(route('student.exams.step', $session), ['step_key' => 'ngawur'] + $payload)->assertStatus(422);
        $this->postJson(route('student.exams.step', $session), $payload)->assertOk();
        $this->postJson(route('student.exams.step', $session), ['started_ms' => 5000, 'ended_ms' => 9000] + $payload)->assertOk();
        $this->assertSame(1000, GuidedStep::first()->started_ms);

        $this->get(route('supervisor.guided.results', $this->exam))->assertStatus(403);
        $lain = User::factory()->create(['role' => 'supervisor']);
        $this->actingAs($lain)->get(route('supervisor.guided.results', $this->exam))->assertForbidden();
        $this->get(route('supervisor.guided.session', $session))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('supervisor.guided.session', $session))->assertOk()->assertSee('Mengerjakan soal');
    }
}
