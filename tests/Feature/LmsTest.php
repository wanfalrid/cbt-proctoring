<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Material;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengujian alur LMS dan hak akses per peran (admin, dosen, mahasiswa).
 */
class LmsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dosen;

    private User $dosenLain;

    private User $mhs;

    private User $mhsLain;

    private Course $course;

    private Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->dosen = User::factory()->create(['role' => 'supervisor']);
        $this->dosenLain = User::factory()->create(['role' => 'supervisor']);
        $this->mhs = User::factory()->create(['role' => 'student', 'student_id' => '202304020']);
        $this->mhsLain = User::factory()->create(['role' => 'student']);

        $this->course = Course::create(['code' => 'TRPL-305', 'name' => 'Basis Data', 'lecturer_id' => $this->dosen->id]);
        $this->course->students()->attach($this->mhs);

        $this->exam = Exam::create([
            'created_by' => $this->dosen->id,
            'course_id' => $this->course->id,
            'title' => 'UTS Basis Data',
            'duration_minutes' => 30,
            'passing_score' => 60,
            'available_from' => now()->subHour(),
            'available_until' => now()->addDay(),
            'is_active' => true,
            'max_proctoring_score' => 50,
        ]);
        Question::create(['exam_id' => $this->exam->id, 'question_text' => 'Perintah untuk mengambil data?', 'options' => ['UPDATE', 'SELECT'], 'correct_option' => 1, 'points' => 10, 'order' => 1]);
    }

    public function test_dashboard_redirects_each_role_to_its_home(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->dosen)->get('/dashboard')->assertRedirect(route('supervisor.dashboard'));
        $this->actingAs($this->mhs)->get('/dashboard')->assertRedirect(route('student.dashboard'));
    }

    public function test_main_pages_render_for_each_role(): void
    {
        foreach (['admin.dashboard', 'admin.users.index', 'admin.courses.index', 'admin.users.create', 'admin.courses.create'] as $r) {
            $this->actingAs($this->admin)->get(route($r))->assertOk();
        }
        $this->actingAs($this->admin)->get(route('admin.courses.show', $this->course))->assertOk()->assertSee($this->mhs->name);

        foreach (['supervisor.dashboard', 'lecturer.courses.index', 'supervisor.exams.index', 'supervisor.exams.create'] as $r) {
            $this->actingAs($this->dosen)->get(route($r))->assertOk();
        }
        foreach (['materi', 'ujian', 'mahasiswa', 'nilai'] as $tab) {
            $this->actingAs($this->dosen)->get(route('lecturer.courses.show', [$this->course, 'tab' => $tab]))->assertOk();
        }
        $this->actingAs($this->dosen)->get(route('supervisor.exams.show', $this->exam))->assertOk();
        $this->actingAs($this->dosen)->get(route('supervisor.monitor.exam', $this->exam))->assertOk();
        $this->actingAs($this->dosen)->get(route('supervisor.exams.edit', $this->exam))->assertOk();
        $this->actingAs($this->dosen)->get(route('supervisor.exams.questions.create', $this->exam))->assertOk();
        $this->actingAs($this->dosen)->getJson(route('supervisor.monitor.exam.live', $this->exam))->assertOk()->assertJsonStructure(['sessions', 'stats', 'recent_events']);
        $this->actingAs($this->dosen)->get(route('profile.edit'))->assertOk();

        foreach (['student.dashboard', 'student.courses.index', 'student.exams.available', 'student.grades'] as $r) {
            $this->actingAs($this->mhs)->get(route($r))->assertOk();
        }
        $this->actingAs($this->mhs)->get(route('student.courses.show', $this->course))->assertOk()->assertSee('UTS Basis Data');
    }

    public function test_role_areas_are_protected(): void
    {
        $this->actingAs($this->mhs)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->mhs)->get(route('supervisor.dashboard'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('student.dashboard'))->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_can_manage_users(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Dosen Baru', 'email' => 'baru@kampus.ac.id', 'role' => 'supervisor', 'password' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('pengguna', ['email' => 'baru@kampus.ac.id', 'role' => 'supervisor']);

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHas('error');
        $this->assertModelExists($this->admin);
    }

    public function test_admin_validation_messages_are_in_indonesian(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), ['role' => 'student'])
            ->assertSessionHasErrors(['name' => 'Nama wajib diisi.']);
    }

    public function test_admin_can_create_course_and_enroll_students(): void
    {
        $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'code' => 'TRPL-201', 'name' => 'Algoritma', 'lecturer_id' => $this->dosen->id,
        ])->assertRedirect();
        $course = Course::where('code', 'TRPL-201')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.courses.enroll', $course), ['student_ids' => [$this->mhs->id, $this->mhsLain->id]]);
        $this->assertSame(2, $course->students()->count());

        $this->actingAs($this->admin)->delete(route('admin.courses.unenroll', [$course, $this->mhsLain]));
        $this->assertFalse($course->hasStudent($this->mhsLain));
    }

    public function test_admin_has_full_access_to_teaching_area(): void
    {
        $this->actingAs($this->admin);
        $session = ExamSession::create(['exam_id' => $this->exam->id, 'user_id' => $this->mhs->id, 'started_at' => now(), 'status' => 'in_progress', 'answers' => []]);

        foreach (['materi', 'ujian', 'mahasiswa', 'nilai'] as $tab) {
            $this->get(route('lecturer.courses.show', [$this->course, 'tab' => $tab]))->assertOk();
        }
        $this->get(route('supervisor.exams.index'))->assertOk()->assertSee('UTS Basis Data')->assertSee($this->dosen->name);
        foreach (['supervisor.exams.show', 'supervisor.exams.edit', 'supervisor.exams.questions.create', 'supervisor.monitor.exam', 'supervisor.monitor.exam.live'] as $r) {
            $this->get(route($r, $this->exam))->assertOk();
        }
        $this->get(route('supervisor.monitor.session', $session))->assertOk();
        $this->get(route('supervisor.monitor.session.export', $session))->assertOk();
        $this->get(route('lecturer.courses.grades.export', $this->course))->assertOk();
        $this->get(route('supervisor.dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('lecturer.courses.index'))->assertRedirect(route('admin.courses.index'));

        $this->post(route('lecturer.materials.store', $this->course), ['title' => 'Dari admin', 'description' => 'Isi'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('materi', ['title' => 'Dari admin', 'course_id' => $this->course->id]);
        $this->post(route('supervisor.exams.questions.store', $this->exam), ['question_text' => 'Soal admin', 'options' => ['a', 'b'], 'correct_option' => 0, 'points' => 5])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('soal', ['question_text' => 'Soal admin', 'exam_id' => $this->exam->id]);
    }

    public function test_exam_created_by_admin_belongs_to_course_lecturer(): void
    {
        $this->actingAs($this->admin)->post(route('supervisor.exams.store'), [
            'course_id' => $this->course->id, 'title' => 'Kuis Admin', 'duration_minutes' => 30, 'passing_score' => 60,
            'available_from' => now()->addHour()->format('Y-m-d\TH:i'), 'available_until' => now()->addDay()->format('Y-m-d\TH:i'), 'max_proctoring_score' => 50,
        ])->assertSessionHasNoErrors();

        $exam = Exam::where('title', 'Kuis Admin')->firstOrFail();
        $this->assertSame($this->dosen->id, $exam->created_by);
        $this->actingAs($this->dosen)->get(route('supervisor.exams.show', $exam))->assertOk();
        $this->actingAs($this->dosenLain)->get(route('supervisor.exams.show', $exam))->assertForbidden();
    }

    public function test_lecturer_cannot_open_other_lecturers_course(): void
    {
        $this->actingAs($this->dosenLain)->get(route('lecturer.courses.show', $this->course))->assertForbidden();
        $this->actingAs($this->dosenLain)->get(route('supervisor.monitor.exam', $this->exam))->assertForbidden();
    }

    public function test_lecturer_can_only_attach_exam_to_own_course(): void
    {
        $payload = [
            'title' => 'Kuis', 'duration_minutes' => 30, 'passing_score' => 60, 'max_proctoring_score' => 50,
            'available_from' => now()->addHour()->format('Y-m-d H:i'), 'available_until' => now()->addDay()->format('Y-m-d H:i'),
            'course_id' => $this->course->id,
        ];
        $this->actingAs($this->dosenLain)->post(route('supervisor.exams.store'), $payload)->assertSessionHasErrors('course_id');
        $this->actingAs($this->dosen)->post(route('supervisor.exams.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('ujian', ['title' => 'Kuis', 'course_id' => $this->course->id]);
    }

    public function test_material_upload_and_download_permissions(): void
    {
        Storage::fake('local');

        $this->actingAs($this->dosen)->post(route('lecturer.materials.store', $this->course), [
            'title' => 'Modul 1', 'file' => UploadedFile::fake()->create('modul.pdf', 120, 'application/pdf'),
        ])->assertRedirect();
        $material = Material::firstOrFail();
        Storage::disk('local')->assertExists($material->file_path);

        $this->actingAs($this->mhs)->get(route('materials.download', $material))->assertOk();
        $this->actingAs($this->mhsLain)->get(route('materials.download', $material))->assertForbidden();
        $this->actingAs($this->dosenLain)->post(route('lecturer.materials.store', $this->course), ['title' => 'X', 'description' => 'x'])->assertForbidden();
    }

    public function test_student_only_sees_exams_of_enrolled_courses(): void
    {
        $this->actingAs($this->mhs)->get(route('student.exams.available'))->assertSee('UTS Basis Data');
        $this->actingAs($this->mhsLain)->get(route('student.exams.available'))->assertDontSee('UTS Basis Data');
        $this->actingAs($this->mhsLain)->get(route('student.exams.consent', $this->exam))->assertForbidden();
        $this->actingAs($this->mhsLain)->post(route('student.exams.start', $this->exam))->assertForbidden();
        $this->actingAs($this->mhsLain)->get(route('student.courses.show', $this->course))->assertForbidden();
    }

    public function test_exam_page_keeps_dom_contract_for_proctoring_scripts(): void
    {
        $this->actingAs($this->mhs)->post(route('student.exams.start', $this->exam), ['camera_granted' => 1]);
        $session = ExamSession::firstOrFail();

        $html = $this->actingAs($this->mhs)->get(route('student.exams.take', $session))->assertOk()->getContent();

        foreach (['id="timer"', 'id="connection-indicator"', 'id="submit-btn"', 'id="questions-container"', 'id="proctoring-panel"',
            'id="proctoring-video"', 'id="proctor-status"', 'id="face-status"', 'id="proctor-score"', 'id="progress-text"',
            'id="question-nav"', 'id="submit-modal"', 'id="modal-answered"', 'onclick="confirmSubmit()"', 'onclick="hideSubmitModal()"',
            'class="question-card', 'question-nav-btn', 'status-indicator', 'window.examConfig', 'proctoringEventBatch',
            'id="camera-gate"', 'id="camera-gate-loading"', 'id="camera-gate-failed"', 'id="camera-retry-btn"', 'id="exam-main" inert'] as $needle) {
            $this->assertStringContainsString($needle, $html, "Elemen hilang: {$needle}");
        }
    }

    public function test_client_timestamps_are_stored_in_app_timezone(): void
    {
        $session = ExamSession::create(['exam_id' => $this->exam->id, 'user_id' => $this->mhs->id, 'started_at' => now(), 'status' => 'in_progress']);
        $this->actingAs($this->mhs)->postJson(route('api.proctoring.event', $session), [
            'client_timestamp' => '2026-12-22T14:01:22.000Z', 'event_type' => 'tab_switch', 'severity' => 'warning',
        ])->assertOk();

        $this->assertDatabaseHas('kejadian_pemantauan', ['exam_session_id' => $session->id, 'client_timestamp' => '2026-12-22 21:01:22']);
    }

    public function test_full_exam_flow_and_grade_recap(): void
    {
        $this->actingAs($this->mhs)->post(route('student.exams.start', $this->exam), ['camera_granted' => 1]);
        $session = ExamSession::firstOrFail();
        $question = $this->exam->questions()->first();

        $this->actingAs($this->mhs)->postJson(route('student.exams.answer', $session), ['question_id' => $question->id, 'answer' => 1])->assertOk();
        $this->actingAs($this->mhs)->postJson(route('student.exams.submit', $session))->assertOk();

        $session->refresh();
        $this->assertSame('completed', $session->status);
        $this->assertEquals(100, $session->percentage_score);

        $this->actingAs($this->mhs)->get(route('student.exams.result', $session))->assertOk()->assertSee('Lulus');
        $this->actingAs($this->mhs)->get(route('student.grades'))->assertOk()->assertSee('UTS Basis Data');
        $this->actingAs($this->dosen)->get(route('supervisor.monitor.session', $session))->assertOk()->assertSee($this->mhs->name);

        $csv = $this->actingAs($this->dosen)->get(route('lecturer.courses.grades.export', $this->course))->assertOk()->streamedContent();
        $this->assertStringContainsString('202304020', $csv);
        $this->assertStringContainsString('Selesai', $csv);
    }

    public function test_registration_creates_student_with_nim(): void
    {
        $this->post('/register', [
            'name' => 'Mahasiswa Baru', 'student_id' => '202304099', 'email' => 'mb@kampus.ac.id',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('pengguna', ['email' => 'mb@kampus.ac.id', 'role' => 'student', 'student_id' => '202304099']);
    }
}
