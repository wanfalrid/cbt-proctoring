# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

CBT Proctoring is a Laravel 12 web application for AI-assisted exam proctoring. The core innovation: **all face detection runs client-side via MediaPipe** — the server never receives images or video, only numeric behavioral logs (head pose angles, detection flags, event types).

## Commands

```bash
# First-time setup
composer run setup

# Start all dev processes concurrently (artisan serve + queue:listen + pail + npm dev)
composer run dev

# Run tests (clears config cache first)
composer run test

# Run a single test
php artisan test --filter=ExamSessionTest

# Run JS tests for the browser monitor (tab_switch / window_blur logic)
npm run test:js

# Lint PHP
./vendor/bin/pint

# Build frontend assets for production
npm run build

# Database
php artisan migrate
php artisan db:seed      # Seeds sample accounts and exams
```

**Seeded test accounts** (password: `password`):
- Admin: `admin@example.com`
- Dosen (role `supervisor`): `supervisor@example.com`, `dosen2@example.com`
- Mahasiswa (role `student`): `alice@example.com`, `bob@example.com`, etc.

## Architecture

### Role-based system

Three roles stored in `pengguna.role` (string): `admin`, `supervisor` (shown as "Dosen" in the UI) and `student` ("Mahasiswa"). Enforced via `EnsureAdmin`, `EnsureSupervisor` and `EnsureStudent` middleware (aliases `admin`, `supervisor`, `student`). Route prefixes: `/admin` (`admin.*`), `/supervisor` (`supervisor.*`, exams + monitoring), `/dosen` (`lecturer.*`, courses/materials/grade recap), `/student` (`student.*`). Helpers: `isAdmin()`, `isSupervisor()`, `isStudent()`, `role_label`.

### LMS layer

- `kelas` (code, name, semester, `lecturer_id`) + pivot `peserta_kelas` (enrolled students) + `materi` (file on `local` disk or link).
- `ujian.course_id` is nullable: null = general exam visible to all students; otherwise only enrolled students see/start it (`Exam::scopeVisibleTo`, `ExamSessionController::canSee`).
- Admin manages users, courses and enrollment, and has full access to the teaching area (materials, exams, questions, monitoring, grades) of every course; only the student pages stay closed. Checks go through `User::canManageCourse()/canManageExam()` and `manageableCourses()/manageableExams()`. An exam created by an admin for a course is owned by its lecturer. Dosen uploads materials and exports grade recap CSV per course; mahasiswa sees courses, materials, exams and `student.grades`.
- Material downloads go through `materials.download` (admin, course lecturer, or enrolled student only).

### UI

- Light academic theme. Tokens and component classes (`.card`, `.btn-*`, `.input`, `.table`, `.badge-*`, `.nav-item`) live in `resources/css/app.css` (`@theme`). Fonts are self-hosted via `@fontsource-variable/public-sans` and `source-serif-4` (no Google Fonts).
- App shell: `resources/views/layouts/app.blade.php` + `layouts/partials/sidebar.blade.php` (menu per role). Reusable Blade components in `resources/views/components` (`x-page-header`, `x-stat`, `x-badge`, `x-icon`, `x-field`, `x-empty-state`, `x-session-status`, `x-exam-availability`, `x-confirm-delete`).
- A course is always called "kelas" in the UI (never "mata kuliah").
- UI language is Indonesian; default locale `id` with translations in `lang/id`, timezone `Asia/Jakarta`.
- `student/exams/take.blade.php` has a DOM contract used by `exam.js` and `proctoring.js` (ids, `.question-card`, `.question-nav-btn`, `.status-indicator`, `window.examConfig`); `LmsTest::test_exam_page_keeps_dom_contract_for_proctoring_scripts` guards it.

### Proctoring data flow

```
Browser (proctoring.js)
  → MediaPipe detects face pose + violations locally
  → POST /api/proctoring/session/{id}/log    (every 1 second, numeric only)
  → POST /api/proctoring/session/{id}/event  (immediately on violation)
  → All data stored in log_pemantauan / kejadian_pemantauan tables

Supervisor dashboard polls:
  → GET /supervisor/monitor/exam/{exam}  (live sessions list)
  → GET /supervisor/liveData             (JSON endpoint, polled by Alpine.js)
```

Default violation weights are defined in `ProctoringEvent::SCORE_DELTAS`; a lecturer can override the six violation weights per exam (`ujian.score_weights`, JSON, 0 to 10, null = defaults) in the exam form. Always read them through `Exam::scoreWeights()/scoreWeight()`, never hardcode them in views or JS. Weights are locked once the exam has a session, so every participant of one exam is scored the same way (`tests/Feature/ScoreWeightsTest.php`). The session `proctoring_score` is always recomputed server-side as the sum of `score_delta` of stored events (`ExamSession::recalculateProctoringScore()`, i.e. S = Σ wᵢ·nᵢ). The `current_score` sent with logs is telemetry only and never changes the session score (prevents double counting when a log arrives before its event or when offline queues are flushed). `ExamSession::isHighRisk()` checks `proctoring_score >= max_proctoring_score`. Guarded by `tests/Feature/ProctoringScoreTest.php`.

### Browser monitor (tab_switch / window_blur)

One "leaving the exam" episode records exactly one event: `tab_switch` when the page becomes hidden, otherwise `window_blur` if focus stays lost for `blurConfirmDelay` (500 ms) while the page is still visible. The episode ends when the page is visible and focused again. Listeners are registered once before camera init, but events are only recorded while `state.isRunning` is true (after `start()`), so fixing camera permissions on the locked screen is never penalised. Guarded by `tests/js/browser-monitor.test.mjs`.

### Head pose

`detectFaces()` runs MediaPipe twice per frame: full frame (face count), then a crop around the first face, because the detector downsamples its input to 128x128 and keypoints are too coarse at normal sitting distance. `estimateHeadPose()` returns real degrees from eye/nose/ear ratios (constants in `config.pose`, derived from MediaPipe's canonical face model), so distance to the camera does not matter. Never feed tests with invented keypoints: use `tests/js/fixtures/pose-landmarks.json` (real detector output at known angles). `tests/blackbox/scenario.py` checks the whole path with a video of a 3D head.

### Visual rules

`look_away`, `look_down`, `face_missing` and `multi_face` each record one event per episode. A `multi_face` episode ends only after `multiFaceResetDelay` (1000 ms) without a second face, so detector flicker does not create new events. Guarded by `tests/js/visual-rules.test.mjs`.

### Guided test (Uji Terpandu)

Built-in accuracy test. Dosen clicks "Buat uji terpandu" (`GuidedTestController::store`) to create an exam with `ujian.is_guided_test`. The student page shows cues (`resources/js/guided-test.js`) and posts the real start/end of every step to `langkah_uji`. `App\Support\GuidedTest` holds the script (`STEPS`), matches steps with `kejadian_pemantauan` (window: step start to end + `GRACE_MS`) and computes accuracy, precision, recall and F1. The cue module must never read detector output, otherwise the ground truth stops being independent.
The panel is docked under the header while running (`.guided-dock.is-running`), shrinks to one line in `data-mode="work"`, and uses yellow = wait, green = do, black = stop; question cards are `inert` during gestures. Participants enter through the public link `/uji/{guided_token}` without login (`GuidedEntryController`, `?coba=1` = trial, excluded automatically). Behind the scenes a throwaway user with role `participant` and a random password is created and logged in; `RestrictParticipant` (web group) denies it every route outside the test. Codes P01, P02... are generated; name and email live only in `peserta_uji`, never in results or CSV. Guided exams are invisible to students and never count as grades (`User::gradedSessions()`). Steps or sessions can only be left out with a stored reason. The form also asks for a helper (`test_info.helper`): `teman` = a real second person, `foto` = the participant raises a photo on a phone in the `two_faces` step (own cue, `PREPARE_PHOTO_MS`, and events caused by picking up the phone are ignored); both are reported separately and old sessions show "Tidak dicatat". After the test the participant states which gestures were really done (`langkah_uji.self_report`, `guided/report.blade.php`); every "Tidak" excludes that step whatever the detector said, so the rule stays unbiased. A matching event during the step's own yellow phase also counts (moved early). The participant can shorten the yellow phase with "Saya siap" (`#guided-ready`, 2 s left after the click); the green and black phases are never shortened, and the early-movement window never reaches back past the previous step's rest. Question steps last 30 s and 20 s (60 s and 30 s before 25 Dec 2026). The live status and score are hidden on guided pages so participants do not act on detector output. Guarded by `tests/Feature/GuidedTestTest.php`; end to end with a 3D head video in `tests/blackbox/guided.py` (`teman` or `foto`). The tab and window steps open (and close) their own tab/popup from `offerAway()`; `tests/blackbox/guided-windows.mjs` checks them with real window focus, because Playwright emulates focus and never blurs.

### Readiness check on the consent page

`consent.js` calls `ProctoringModule.checkReadiness()` (camera + MediaPipe model) before "Mulai ujian" is enabled, so problems are solved before `started_at` exists. The camera gate below is the second line of defence.

### Camera gate

`take.blade.php` renders `#camera-gate` over an `inert` `#exam-main`. `exam.js` loops `proctoring.initialize()` until the camera and the MediaPipe model are really loaded; each failure logs `camera_error` and shows "Coba lagi". The timer keeps running because the server counts from `started_at`. Covered by BB-28 in `tests/blackbox/blackbox.py`.

### Offline queue in proctoring.js

When connectivity drops, `proctoring.js` queues logs and events locally, then batch-submits via `/api/proctoring/session/{id}/logs/batch` and `/api/proctoring/session/{id}/events/batch` when reconnected.

### Exam session lifecycle

1. Student views `/student/exams` → consents → `POST /student/exams/{exam}/start` creates `ExamSession` (status: `in_progress`)
2. Exam interface at `/student/session/{session}` loads `exam.js` (timer, navigation, auto-submit) and `proctoring.js` (MediaPipe)
3. Answers saved via AJAX `POST /session/{session}/answer` (stored as JSON in `sesi_ujian.answers`)
4. Submission via `POST /session/{session}/submit` → `ExamSession::calculateScore()` grades answers, finalizes `proctoring_score`, sets status to `completed` or `flagged`

### Frontend build

Vite compiles six entry points (see `vite.config.js`):
- `resources/js/app.js` — Bootstrap + Alpine.js global setup
- `resources/js/proctoring.js` — MediaPipe AI module (loaded only on exam pages)
- `resources/js/exam.js` — Exam interface logic
- `resources/js/guided-test.js` — Cue panel of the guided test
- `resources/js/consent.js` — Camera and detector check on the consent page
- `resources/css/app.css` — Tailwind CSS

### Database

Default connection is SQLite (`database/database.sqlite`). Tests use SQLite in-memory. Switch to MySQL by setting `DB_CONNECTION=mysql` and related vars in `.env`. Migrations in `database/migrations/` numbered `2024_01_01_00000*`.

Domain tables use Indonesian names (models set `$table`): `pengguna`, `kelas`, `peserta_kelas`, `materi`, `ujian`, `soal`, `sesi_ujian`, `log_pemantauan`, `kejadian_pemantauan`, `langkah_uji`, `peserta_uji`. The original ones are created with English names and renamed by `2026_12_22_000001_rename_tables_to_indonesian`. Column names stay English (Laravel convention). Use the Indonesian table names in `exists:`/`unique:` rules and `assertDatabaseHas`.

Key schema decisions:
- `soal.options` is a JSON array; `soal.correct_option` is an integer index into that array
- `sesi_ujian.answers` is JSON `{question_id: selected_option_index}`
- `log_pemantauan` receives ~1 row/second per active session — index on `(exam_session_id, created_at)` matters for monitoring queries
- No image is captured, sent or stored anywhere; the old `kejadian_pemantauan.snapshot` column was dropped

### API routes

All proctoring API routes live in `routes/api.php` under prefix `/api/proctoring`, require session auth. `Api/ProctoringController` handles them. These endpoints are called exclusively by `proctoring.js`.
