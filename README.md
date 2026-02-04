# CBT Proctoring System

A web-based Computer Based Test (CBT) system with AI-powered proctoring using Computer Vision. This academic prototype demonstrates real-time face detection and behavior analysis for exam integrity monitoring.

## 🎯 Overview

This system provides:

- **Computer Based Testing (CBT)**: Multiple-choice exam platform with timer and auto-submission
- **AI Proctoring**: Client-side face detection using MediaPipe for behavior monitoring
- **Privacy-First Design**: No video recording - only numeric behavioral logs are captured
- **Real-time Monitoring**: Supervisor dashboard for live session oversight

## 🏗️ Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                     CLIENT (Browser)                        │
│  ┌──────────────┐    ┌────────────────────────────────┐    │
│  │   Webcam     │───▶│   MediaPipe Face Detection     │    │
│  │  (640x480)   │    │   - Face presence              │    │
│  └──────────────┘    │   - Head pose (yaw/pitch/roll) │    │
│                      │   - Multi-face detection       │    │
│                      └────────────────────────────────┘    │
│                                    │                        │
│                                    ▼                        │
│                      ┌────────────────────────────────┐    │
│                      │   Rule-Based Violation Engine  │    │
│                      │   - Look away detection        │    │
│                      │   - Face missing timeout       │    │
│                      │   - Tab switch monitoring      │    │
│                      └────────────────────────────────┘    │
│                                    │                        │
│                              [Numeric Logs Only]            │
└────────────────────────────────────│────────────────────────┘
                                     │ REST API (JSON)
                                     ▼
┌─────────────────────────────────────────────────────────────┐
│                     SERVER (Laravel)                        │
│  ┌──────────────────────────────────────────────────────┐  │
│  │                  Database (MySQL)                     │  │
│  │  - proctoring_logs: periodic face/pose snapshots     │  │
│  │  - proctoring_events: violation events with scores   │  │
│  │  - exam_sessions: aggregated integrity metrics       │  │
│  └──────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
```

## 🚀 Quick Start

### Prerequisites

- PHP 8.2+
- Composer
- Node.js 18+ & npm
- MySQL 8.0+
- Modern browser with webcam (Chrome/Edge recommended)

### Installation

```bash
# Clone and enter directory
cd cbt-proctoring

# Install PHP dependencies
composer install

# Install Node dependencies
npm install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure database in .env
# DB_CONNECTION=mysql
# DB_DATABASE=cbt_proctoring
# DB_USERNAME=root
# DB_PASSWORD=

# Run migrations
php artisan migrate

# Seed sample data
php artisan db:seed

# Build frontend assets
npm run build

# Start development server
php artisan serve
```

### Test Credentials

After seeding, use these accounts:

| Role       | Email                  | Password |
| ---------- | ---------------------- | -------- |
| Supervisor | supervisor@example.com | password |
| Student    | alice@example.com      | password |
| Student    | bob@example.com        | password |

## 📚 System Features

### For Students

1. **Dashboard**: View available exams
2. **Consent Page**: Review privacy notice and requirements
3. **Exam Interface**: Take exam with webcam monitoring
4. **Results**: View score and proctoring summary

### For Supervisors

1. **Dashboard**: Overview of all exams and sessions
2. **Exam Management**: Create, edit, delete exams and questions
3. **Live Monitoring**: Watch active exam sessions in real-time
4. **Session Details**: Review individual student proctoring data

## 🤖 AI Proctoring Module

### Face Detection

Uses **MediaPipe Face Detection** (short-range model) for:

- Face presence detection
- Bounding box coordinates
- Facial landmarks (6 keypoints)

### Head Pose Estimation

Geometric estimation from facial landmarks:

- **Yaw**: Horizontal head rotation (left/right)
- **Pitch**: Vertical head rotation (up/down)
- **Roll**: Head tilt (clockwise/counterclockwise)

### Detection Rules

| Rule           | Trigger                         | Score Impact  |
| -------------- | ------------------------------- | ------------- |
| Face Missing   | No face detected for 2+ seconds | -5 per event  |
| Look Away      | Yaw > 25° for 2+ seconds        | -3 per event  |
| Look Down      | Pitch > 20° for 3+ seconds      | -2 per event  |
| Multiple Faces | More than one face detected     | -10 per event |
| Tab Switch     | Window/tab loses focus          | -5 per event  |

### Scoring System

- **Initial Score**: 100
- **Minimum Score**: 0
- **Integrity Levels**:
    - 90-100: Excellent (Green)
    - 70-89: Good (Yellow)
    - 50-69: Warning (Orange)
    - 0-49: Critical (Red)

## 🔒 Privacy & Ethics

### Data Minimization

- **NO video recording** - webcam feed is processed locally only
- **NO images stored** - server receives numeric data only
- **NO facial recognition** - only presence and pose detection
- **NO biometric data** - no facial templates or identifiers

### What IS Logged

```json
{
    "face_present": true,
    "yaw": 12.5,
    "pitch": -3.2,
    "roll": 1.1,
    "face_count": 1,
    "detection_confidence": 0.95
}
```

### Consent Flow

1. Clear explanation of data collection
2. Camera permission request
3. System requirements check
4. Explicit consent checkbox
5. Test run before exam starts

### GDPR Considerations

- Purpose limitation: Data used only for exam integrity
- Data minimization: Only necessary metrics collected
- Storage limitation: Logs can be purged after grading
- User rights: Students can request their data

## 🛠️ Technical Implementation

### Database Schema

```
users (id, name, email, role, ...)
    │
    ├── exams (id, title, duration_minutes, created_by, ...)
    │       │
    │       └── questions (id, exam_id, question_text, options, correct_answer, ...)
    │
    └── exam_sessions (id, user_id, exam_id, started_at, integrity_score, ...)
            │
            ├── proctoring_logs (id, session_id, timestamp, face_present, yaw, pitch, roll, ...)
            │
            └── proctoring_events (id, session_id, event_type, score_delta, ...)
```

### API Endpoints

| Method | Endpoint                  | Description                     |
| ------ | ------------------------- | ------------------------------- |
| POST   | /api/proctoring/log       | Submit periodic log             |
| POST   | /api/proctoring/event     | Submit violation event          |
| POST   | /api/proctoring/batch     | Batch submit (offline recovery) |
| POST   | /api/proctoring/heartbeat | Keep-alive signal               |

### JavaScript Modules

- **proctoring.js**: Face detection and behavior analysis
- **exam.js**: Exam interface and navigation

## ⚙️ Configuration

### Proctoring Thresholds

Edit in `resources/js/proctoring.js`:

```javascript
const defaults = {
    logInterval: 5000, // Log every 5 seconds
    yawThreshold: 25, // Degrees for "looking away"
    pitchThreshold: 20, // Degrees for "looking down"
    faceMissingTimeout: 2000, // ms before violation
    lookAwayTimeout: 2000, // ms before violation
    lookDownTimeout: 3000, // ms before violation
};
```

### Performance Tuning

For 20-30 concurrent users:

- Increase `logInterval` to reduce server load
- Use database connection pooling
- Consider Redis for session management
- Enable OPcache for PHP

## 🧪 Testing

### Run Tests

```bash
# PHP tests
php artisan test

# Specific test
php artisan test --filter=ExamTest
```

### Manual Testing Checklist

- [ ] Student registration and login
- [ ] Supervisor exam creation
- [ ] Camera permission flow
- [ ] Face detection accuracy
- [ ] Head pose estimation
- [ ] Tab switch detection
- [ ] Timer countdown
- [ ] Auto-submit on timeout
- [ ] Score calculation
- [ ] Supervisor monitoring view

## 📁 Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   └── ProctoringController.php
│   │   ├── ExamController.php
│   │   ├── ExamSessionController.php
│   │   └── SupervisorController.php
│   ├── Middleware/
│   │   ├── EnsureStudent.php
│   │   └── EnsureSupervisor.php
│   └── Requests/
├── Models/
│   ├── Exam.php
│   ├── ExamSession.php
│   ├── ProctoringEvent.php
│   ├── ProctoringLog.php
│   ├── Question.php
│   └── User.php

database/
├── migrations/
│   ├── ..._add_role_to_users_table.php
│   ├── ..._create_exams_table.php
│   ├── ..._create_questions_table.php
│   ├── ..._create_exam_sessions_table.php
│   ├── ..._create_proctoring_logs_table.php
│   └── ..._create_proctoring_events_table.php
└── seeders/
    └── DatabaseSeeder.php

resources/
├── js/
│   ├── proctoring.js        # AI proctoring module
│   └── exam.js              # Exam interface logic
└── views/
    ├── student/             # Student-facing views
    │   ├── available.blade.php
    │   ├── consent.blade.php
    │   ├── take.blade.php
    │   └── result.blade.php
    └── supervisor/          # Supervisor-facing views
        ├── dashboard.blade.php
        ├── exams/
        └── monitor/
```

## 🎓 Academic Use

This prototype is designed for thesis/dissertation research on:

- AI-assisted exam proctoring
- Computer vision in education
- Privacy-preserving monitoring systems
- Web-based assessment platforms

### Suggested Research Topics

1. Accuracy of geometric head pose estimation
2. Impact of proctoring awareness on student behavior
3. False positive/negative rates in violation detection
4. Student perception of privacy in online exams
5. Comparison with commercial proctoring solutions

### Limitations

- Geometric pose estimation less accurate than deep learning
- Lighting conditions affect detection reliability
- Single camera cannot detect all cheating methods
- Rule-based detection may have false positives

## 📝 License

This academic prototype is provided for educational purposes. See LICENSE file for details.

## 🙏 Acknowledgments

- [MediaPipe](https://mediapipe.dev/) - Face Detection ML model
- [Laravel](https://laravel.com/) - PHP Framework
- [Tailwind CSS](https://tailwindcss.com/) - Styling
- [Vite](https://vitejs.dev/) - Frontend tooling

---

**Note**: This is an academic prototype. For production use, additional security measures, testing, and compliance reviews are required.
