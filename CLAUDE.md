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

# Lint PHP
./vendor/bin/pint

# Build frontend assets for production
npm run build

# Database
php artisan migrate
php artisan db:seed      # Seeds sample accounts and exams
```

**Seeded test accounts** (password: `password`):
- Supervisor: `supervisor@example.com`
- Students: `alice@example.com`, `bob@example.com`, etc.

## Architecture

### Role-based system

Two roles: `supervisor` and `student`. Enforced via `EnsureSupervisor` and `EnsureStudent` middleware. All supervisor routes are prefixed `/supervisor`, all student routes `/student`. Models check roles via `isSupervisor()` / `isStudent()` helpers on `User`.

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

Violation scoring deltas are defined in `ProctoringEvent::SCORE_DELTAS`. The running `proctoring_score` on `ExamSession` accumulates from these deltas. `ExamSession::isHighRisk()` checks if score exceeds threshold.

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
