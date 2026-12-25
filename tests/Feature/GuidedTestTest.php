<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\GuidedStep;
use App\Models\TestParticipant;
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

    private const FORM = [
        'name' => 'Budi Santoso', 'email' => 'budi@contoh.id', 'laptop' => 'Asus Vivobook', 'glasses' => '1', 'lighting' => 'terang',
        'distance' => 'normal', 'helper' => 'teman', 'camera_granted' => 1, 'consent_voluntary' => 1, 'consent_data' => 1, 'consent_stop' => 1,
    ];

    /** Peserta baru di laptop lain: tanpa login sama sekali */
    private function start(array $form = [], array $query = []): ExamSession
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->post(route('guided.start', [$this->exam->guided_token] + $query), $form + self::FORM)
            ->assertSessionHasNoErrors()->assertRedirect();

        return ExamSession::latest('id')->first();
    }

    /** Jalankan semua langkah berjarak 60 detik; $events: [langkah => [[detik sejak mulai langkah, jenis]]] */
    private function perform(ExamSession $session, array $events): void
    {
        $base = now()->startOfSecond();
        foreach (array_keys(GuidedTest::STEPS) as $i => $key) {
            $at = $base->copy()->addMinutes($i);
            $this->actingAs($session->user)->postJson(route('student.exams.step', $session), [
                'step_key' => $key, 'started_ms' => $at->getTimestampMs() + 400,
                'ended_ms' => $at->getTimestampMs() + 400 + min(GuidedTest::STEPS[$key]['hold'], 6000),
            ])->assertOk();
            foreach ($events[$key] ?? [] as [$sec, $type]) {
                $this->actingAs($session->user)->postJson(route('api.proctoring.event', $session), [
                    'client_timestamp' => $at->copy()->addSeconds($sec)->utc()->toISOString(), 'event_type' => $type, 'severity' => 'warning',
                ])->assertOk();
            }
        }
        $this->actingAs($session->user)->postJson(route('student.exams.submit', $session))->assertOk();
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
        $this->perform($this->start(), self::PERFECT);
        $r = $this->summary();

        $this->assertSame(['TP' => 7, 'FN' => 0, 'FP' => 0, 'TN' => 4], $r['matrix']);
        $this->assertEquals(1.0, $r['accuracy']);
        $this->assertEquals(1.0, $r['all']['f1']);
        $this->assertSame(19, ExamSession::first()->proctoring_score);
        $this->actingAs($this->dosen)->get(route('supervisor.guided.results', $this->exam))->assertOk()->assertSee('P01')->assertSee('100,0%');
    }

    public function test_misses_wrong_types_and_stray_alarms_are_counted(): void
    {
        $this->perform($this->start(), array_merge(self::PERFECT, [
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
        $session = $this->start();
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
        $this->assertStringContainsString('Asus Vivobook', $csv);
        $this->assertStringNotContainsString('Budi', $csv);
        $this->assertStringNotContainsString('budi@', $csv);
    }

    public function test_participants_enter_without_login_and_run_side_by_side(): void
    {
        $this->get(route('guided.show', $this->exam->guided_token))->assertOk()->assertSee('akun lain'); // masih login sebagai dosen
        $first = $this->start();
        $second = $this->start(['name' => 'Siti', 'email' => null]);

        $this->assertSame(['P01', 'P02'], TestParticipant::orderBy('id')->pluck('code')->all());
        $this->assertSame('in_progress', $first->fresh()->status);
        $this->assertNotSame($first->user_id, $second->user_id);
        $this->assertNull($second->ip_address);
        $this->assertNotNull($second->participant->consented_at);
        $this->assertStringNotContainsString('Siti', $second->user->name.json_encode($second->test_info));
        $this->actingAs($second->user)->get(route('student.exams.take', $second))->assertOk()->assertSee('guided-panel')->assertSee('Peserta P02');
        $this->get(route('student.exams.take', $first))->assertForbidden();
    }

    public function test_every_consent_and_field_is_required_except_email(): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        foreach (['name', 'laptop', 'glasses', 'lighting', 'distance', 'helper', 'consent_voluntary', 'consent_data', 'consent_stop'] as $field) {
            $this->post(route('guided.start', $this->exam->guided_token), array_diff_key(self::FORM, [$field => 0]))->assertSessionHasErrors($field);
        }
        $this->assertSame(0, ExamSession::count());
    }

    public function test_trial_link_and_closed_link(): void
    {
        $trial = $this->start([], ['coba' => 1]);
        $this->perform($trial, self::PERFECT);
        $this->assertSame('UC01', $trial->test_info['code']);
        $this->assertSame(0, $this->summary()['steps']);
        $this->assertSame('P01', $this->start()->test_info['code']);

        $this->actingAs($this->dosen)->patch(route('supervisor.guided.link', $this->exam))->assertRedirect();
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->get(route('guided.show', $this->exam->guided_token))->assertOk()->assertSee('sudah ditutup');
        $this->post(route('guided.start', $this->exam->guided_token), self::FORM)->assertForbidden();
        $this->get(route('guided.show', 'ngawur'))->assertNotFound();
    }

    public function test_participant_cannot_open_anything_else(): void
    {
        $session = $this->start();
        $this->actingAs($session->user);
        foreach (['student.dashboard', 'student.exams.available', 'profile.edit', 'dashboard', 'supervisor.exams.index', 'admin.users.index'] as $name) {
            $this->get(route($name))->assertRedirect(route('guided.done', $this->exam->guided_token));
        }
        $this->delete(route('profile.destroy'))->assertRedirect();
        $this->assertNotNull($session->user->fresh());
        $this->get(route('guided.done', $this->exam->guided_token))->assertRedirect(route('student.exams.take', $session)); // belum selesai

        $this->perform($session, self::PERFECT);
        $this->actingAs($session->user)->get(route('student.exams.result', $session))->assertRedirect(route('guided.done', $this->exam->guided_token));
        $this->get(route('guided.done', $this->exam->guided_token))->assertOk()->assertSee('Satu pertanyaan terakhir');
        $this->answer([])->assertRedirect();
        $this->get(route('guided.done', $this->exam->guided_token))->assertOk()->assertSee('P01');
        $this->assertGuest();
        $this->get(route('guided.done', $this->exam->guided_token))->assertOk()->assertSee('P01'); // muat ulang
    }

    public function test_guided_exam_is_hidden_from_students_and_admin_user_list(): void
    {
        $this->start();
        $this->actingAs($this->student)->get(route('student.exams.available'))->assertOk()->assertDontSee('Uji Terpandu');
        $this->get(route('student.dashboard'))->assertOk()->assertDontSee('Uji Terpandu');
        $this->get(route('student.exams.consent', $this->exam))->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertDontSee('uji.invalid');
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('uji.invalid');
    }

    public function test_identities_can_be_erased_without_losing_results(): void
    {
        $this->perform($this->start(), self::PERFECT);
        $this->actingAs($this->dosen)->get(route('supervisor.guided.results', $this->exam))->assertSee('Budi Santoso');
        $lain = User::factory()->create(['role' => 'supervisor']);
        $this->actingAs($lain)->delete(route('supervisor.guided.identities.destroy', $this->exam))->assertForbidden();
        $this->actingAs($this->dosen)->delete(route('supervisor.guided.identities.destroy', $this->exam))->assertRedirect();
        $this->assertNull(TestParticipant::first()->name);
        $this->assertSame(11, $this->summary()['steps']);
        $this->get(route('supervisor.guided.results', $this->exam))->assertOk()->assertDontSee('Budi');
    }

    public function test_participant_data_can_be_deleted_on_request(): void
    {
        $keep = $this->start();
        $session = $this->start();
        $this->perform($session, self::PERFECT);
        $this->actingAs($this->student)->delete(route('supervisor.guided.session.destroy', $session))->assertForbidden();
        $this->actingAs($this->dosen)->delete(route('supervisor.guided.session.destroy', $session))->assertRedirect();

        $this->assertNull(User::find($session->user_id));
        foreach (['sesi_ujian' => 1, 'langkah_uji' => 0, 'kejadian_pemantauan' => 0, 'peserta_uji' => 1] as $table => $left) {
            $this->assertDatabaseCount($table, $left);
        }
        $this->assertNotNull($keep->fresh());
    }

    /** Jawaban peserta setelah uji; $skipped = gerakan yang diakui tidak dilakukan */
    private function answer(array $skipped)
    {
        $done = collect(GuidedTest::gestureKeys())->mapWithKeys(fn ($k) => [$k => in_array($k, $skipped, true) ? '0' : '1'])->all();

        return $this->post(route('guided.report', $this->exam->guided_token), ['done' => $done]);
    }

    public function test_steps_the_participant_did_not_do_are_not_counted_whatever_the_result(): void
    {
        $session = $this->start();
        $this->perform($session, array_merge(self::PERFECT, ['look_left' => []]));
        $this->assertSame(['TP' => 6, 'FN' => 1, 'FP' => 0, 'TN' => 4], $this->summary()['matrix']);

        $this->actingAs($session->user)->post(route('guided.report', $this->exam->guided_token), [])->assertSessionHasErrors('done.tab');
        $this->answer(['look_left', 'down'])->assertSessionHasNoErrors(); // satu terlewat, satu terdeteksi
        $this->assertSame(['TP' => 5, 'FN' => 0, 'FP' => 0, 'TN' => 4], $this->summary()['matrix']);
        $this->answer(['tab']); // jawaban kedua diabaikan
        $this->assertSame(9, $this->summary()['steps']);

        $this->actingAs($this->dosen)->get(route('supervisor.guided.session', $session))->assertOk()->assertSee(GuidedTest::NOT_DONE);
        $this->assertStringContainsString('Tidak dilakukan', $this->get(route('supervisor.guided.export', $this->exam))->streamedContent());
    }

    public function test_photo_on_phone_changes_the_cue_and_is_reported_separately(): void
    {
        $this->perform($this->start(), self::PERFECT);
        $photo = $this->start(['helper' => 'foto']);
        $this->actingAs($photo->user)->get(route('student.exams.take', $photo))->assertOk()->assertSee('Angkat foto di HP')->assertSee('Siapkan HP sekarang');
        // Menunduk mengambil HP sebelum hijau bukan alarm keliru, dan foto yang terangkat lebih awal tetap dihitung
        $this->perform($photo, array_merge(self::PERFECT, ['two_faces' => [[-15, 'look_down'], [-4, 'multi_face']]]));

        $r = $this->summary();
        $this->assertSame(['TP' => 14, 'FN' => 0, 'FP' => 0, 'TN' => 8], $r['matrix']);
        $this->assertSame(0, $r['all']['fp']);
        $this->assertSame(['Teman' => ['total' => 1, 'correct' => 1], 'Foto di HP' => ['total' => 1, 'correct' => 1]], $r['groups']['Wajah kedua']);
    }

    public function test_early_movement_counts_only_during_its_own_cue(): void
    {
        $this->perform($this->start(), array_merge(self::PERFECT, [
            'look_left' => [[-3, 'look_away']],   // bergerak saat masih kuning
            'look_right' => [[-30, 'look_away']], // jauh sebelum aba-aba: tetap terlewat dan alarm keliru
        ]));
        $r = $this->summary();
        $this->assertSame(['TP' => 6, 'FN' => 1, 'FP' => 0, 'TN' => 4], $r['matrix']);
        $this->assertSame(1, $r['types']['look_away']['fp']);
    }

    public function test_a_shortened_wait_never_borrows_an_event_from_the_previous_step(): void
    {
        $session = $this->start();
        $this->perform($session, array_merge(self::PERFECT, ['look_right' => []]));
        // "Saya siap": menoleh ke kanan mulai 7 detik setelah menoleh ke kiri selesai (5 berhenti + 2 siap)
        $left = GuidedStep::where('step_key', 'look_left')->first();
        GuidedStep::where('step_key', 'look_right')->update(['started_ms' => $left->ended_ms + 7000, 'ended_ms' => $left->ended_ms + 12000]);
        $late = fn (int $ms) => $session->proctoringEvents()->create(['user_id' => $session->user_id, 'event_type' => 'look_away', 'severity' => 'warning',
            'score_delta' => 2, 'client_timestamp' => \Illuminate\Support\Carbon::createFromTimestampMs($left->ended_ms + $ms)]);

        $event = $late(3500); // masih masa berhenti langkah sebelumnya
        $this->assertSame(['TP' => 6, 'FN' => 1, 'FP' => 0, 'TN' => 4], $this->summary()['matrix']);
        $this->assertSame(1, $this->summary()['types']['look_away']['fp']);
        $event->delete();
        $late(6000); // sudah masa aba-aba langkahnya sendiri
        $this->assertSame(['TP' => 7, 'FN' => 0, 'FP' => 0, 'TN' => 4], $this->summary()['matrix']);
    }

    public function test_only_the_two_question_steps_are_marked_as_work(): void
    {
        $steps = collect(GuidedTest::clientSteps($this->start()));
        $this->assertSame(['normal' => 30000, 'normal_end' => 20000], $steps->where('work', true)->pluck('hold', 'key')->all());
    }

    public function test_sessions_from_before_the_helper_question_still_work(): void
    {
        $session = $this->start();
        $session->update(['test_info' => array_diff_key($session->test_info, ['helper' => 0])]);
        $this->perform($session->fresh(), self::PERFECT);
        $this->assertSame(['Tidak dicatat' => ['total' => 1, 'correct' => 1]], $this->summary()['groups']['Wajah kedua']);
        $this->actingAs($this->dosen)->get(route('supervisor.guided.results', $this->exam))->assertOk()->assertSee('Tidak dicatat');
        $this->get(route('supervisor.guided.session', $session))->assertOk();
    }

    public function test_access_is_restricted(): void
    {
        $session = $this->start();
        $payload = ['step_key' => 'normal', 'started_ms' => 1000, 'ended_ms' => 2000];
        $other = User::factory()->create(['role' => 'student']);
        $this->actingAs($other)->postJson(route('student.exams.step', $session), $payload)->assertForbidden();
        $this->actingAs($session->user)->postJson(route('student.exams.step', $session), ['step_key' => 'ngawur'] + $payload)->assertStatus(422);
        $this->postJson(route('student.exams.step', $session), $payload)->assertOk();
        $this->postJson(route('student.exams.step', $session), ['started_ms' => 5000, 'ended_ms' => 9000] + $payload)->assertOk();
        $this->assertSame(1000, GuidedStep::first()->started_ms);

        $this->actingAs($this->student)->get(route('supervisor.guided.results', $this->exam))->assertForbidden();
        $lain = User::factory()->create(['role' => 'supervisor']);
        $this->actingAs($lain)->get(route('supervisor.guided.results', $this->exam))->assertForbidden();
        $this->get(route('supervisor.guided.session', $session))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('supervisor.guided.session', $session))->assertOk()->assertSee('Mengerjakan soal');
    }
}
