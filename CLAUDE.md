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

Three roles stored in `users.role` (string): `admin`, `supervisor` (shown as "Dosen" in the UI) and `student` ("Mahasiswa"). Enforced via `EnsureAdmin`, `EnsureSupervisor` and `EnsureStudent` middleware (aliases `admin`, `supervisor`, `student`). Route prefixes: `/admin` (`admin.*`), `/supervisor` (`supervisor.*`, exams + monitoring), `/dosen` (`lecturer.*`, courses/materials/grade recap), `/student` (`student.*`). Helpers: `isAdmin()`, `isSupervisor()`, `isStudent()`, `role_label`.

### LMS layer

- `courses` (code, name, semester, `lecturer_id`) + pivot `course_user` (enrolled students) + `materials` (file on `local` disk or link).
- `exams.course_id` is nullable: null = general exam visible to all students; otherwise only enrolled students see/start it (`Exam::scopeVisibleTo`, `ExamSessionController::canSee`).
- Admin manages users, courses and enrollment; dosen uploads materials and exports grade recap CSV per course; mahasiswa sees courses, materials, exams and `student.grades`.
- Material downloads go through `materials.download` (admin, course lecturer, or enrolled student only).

### UI

- Light academic theme. Tokens and component classes (`.card`, `.btn-*`, `.input`, `.table`, `.badge-*`, `.nav-item`) live in `resources/css/app.css` (`@theme`). Fonts are self-hosted via `@fontsource-variable/public-sans` and `source-serif-4` (no Google Fonts).
- App shell: `resources/views/layouts/app.blade.php` + `layouts/partials/sidebar.blade.php` (menu per role). Reusable Blade components in `resources/views/components` (`x-page-header`, `x-stat`, `x-badge`, `x-icon`, `x-field`, `x-empty-state`, `x-session-status`, `x-exam-availability`, `x-confirm-delete`).
- UI language is Indonesian; default locale `id` with translations in `lang/id`, timezone `Asia/Jakarta`.
- `student/exams/take.blade.php` has a DOM contract used by `exam.js` and `proctoring.js` (ids, `.question-card`, `.question-nav-btn`, `.status-indicator`, `window.examConfig`); `LmsTest::test_exam_page_keeps_dom_contract_for_proctoring_scripts` guards it.

### Proctoring data flow

```
Browser (proctoring.js)
  → MediaPipe detects face pose + violations locally
  → POST /api/proctoring/session/{id}/log    (every 1 second, numeric only)
  → POST /api/proctoring/session/{id}/event  (immediately on violation)
  → All data stored in proctoring_logs / proctoring_events tables

Supervisor dashboard polls:
  → GET /supervisor/monitor/exam/{exam}  (live sessions list)
  → GET /supervisor/liveData             (JSON endpoint, polled by Alpine.js)
```

Violation scoring deltas are defined in `ProctoringEvent::SCORE_DELTAS`. The session `proctoring_score` is always recomputed server-side as the sum of `score_delta` of stored events (`ExamSession::recalculateProctoringScore()`, i.e. S = Σ wᵢ·nᵢ). The `current_score` sent with logs is telemetry only and never changes the session score (prevents double counting when a log arrives before its event or when offline queues are flushed). `ExamSession::isHighRisk()` checks `proctoring_score >= max_proctoring_score`. Guarded by `tests/Feature/ProctoringScoreTest.php`.

### Browser monitor (tab_switch / window_blur)

One "leaving the exam" episode records exactly one event: `tab_switch` when the page becomes hidden, otherwise `window_blur` if focus stays lost for `blurConfirmDelay` (500 ms) while the page is still visible. The episode ends when the page is visible and focused again. Listeners are registered before camera/MediaPipe init so browser monitoring still works if the camera fails. Guarded by `tests/js/browser-monitor.test.mjs`.

### Offline queue in proctoring.js

When connectivity drops, `proctoring.js` queues logs and events locally, then batch-submits via `/api/proctoring/session/{id}/logs/batch` and `/api/proctoring/session/{id}/events/batch` when reconnected.

### Exam session lifecycle

1. Student views `/student/exams` → consents → `POST /student/exams/{exam}/start` creates `ExamSession` (status: `in_progress`)
2. Exam interface at `/student/session/{session}` loads `exam.js` (timer, navigation, auto-submit) and `proctoring.js` (MediaPipe)
3. Answers saved via AJAX `POST /session/{session}/answer` (stored as JSON in `exam_sessions.answers`)
4. Submission via `POST /session/{session}/submit` → `ExamSession::calculateScore()` grades answers, finalizes `proctoring_score`, sets status to `completed` or `flagged`

### Frontend build

Vite compiles four entry points (see `vite.config.js`):
- `resources/js/app.js` — Bootstrap + Alpine.js global setup
- `resources/js/proctoring.js` — MediaPipe AI module (loaded only on exam pages)
- `resources/js/exam.js` — Exam interface logic
- `resources/css/app.css` — Tailwind CSS

### Database

Default connection is SQLite (`database/database.sqlite`). Tests use SQLite in-memory. Switch to MySQL by setting `DB_CONNECTION=mysql` and related vars in `.env`. Migrations in `database/migrations/` numbered `2024_01_01_00000*`.

Key schema decisions:
- `questions.options` is a JSON array; `questions.correct_option` is an integer index into that array
- `exam_sessions.answers` is JSON `{question_id: selected_option_index}`
- `proctoring_logs` receives ~1 row/second per active session — index on `(exam_session_id, created_at)` matters for monitoring queries
- `proctoring_events.snapshot` stores optional Base64 image only for flagged violations (user-consented)

### API routes

All proctoring API routes live in `routes/api.php` under prefix `/api/proctoring`, require session auth. `Api/ProctoringController` handles them. These endpoints are called exclusively by `proctoring.js`.
