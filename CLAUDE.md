# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

A proof-of-concept timed MCQ exam platform with anti-cheat measures. The server is the single source of truth for time — clients cannot reset the timer by killing the app, going offline, or manipulating the device clock.

```
repo-root/
├── mobile/      # Flutter application
└── backend/     # Laravel 12 REST API (PHP 8.2+, Sanctum auth)
```

---

## Backend Commands

All backend commands run from the `backend/` directory.

```bash
# First-time setup
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate

# Start dev server
php artisan serve

# Run all tests (Pest)
composer test
# or
php artisan test

# Run a single test file
php artisan test tests/Feature/Api/ExamTimeTest.php

# Code style (Laravel Pint)
./vendor/bin/pint
```

Set `EXAM_DURATION_SECONDS` in `.env` to control exam length (defaults to 3600).

---

## Mobile Commands

All mobile commands run from the `mobile/` directory.

```bash
# Install dependencies
flutter pub get

# Run the app
flutter run

# Run tests
flutter test

# Run a single test file
flutter test test/widget_test.dart

# Analyze for lint errors
flutter analyze
```

**API base URL:** Set in `lib/api_service/api_constants.dart`.
- iOS simulator / physical device: `http://127.0.0.1:8000/api`
- Android emulator: `http://10.0.2.2:8000/api` (cannot reach localhost directly)

---

## Architecture

### Anti-Cheat Design

Three mechanisms work together:

1. **Server-authoritative timer** — `POST /api/time` starts the session; the server computes `exam_end_time`. The client caches `exam_end_time` and a `time_offset` (`server_time - device_time`) to drive a local ticker. Every 10 seconds and on every app resume, the client re-syncs with `GET /api/time`. If offline, it falls back to the cached end time. When `remaining_duration` hits zero, the app auto-submits and the backend rejects any late submissions (HTTP 403).

2. **Answer persistence** — `SharedPrefService` writes answers to `SharedPreferences` on every selection. On relaunch, `QuestionComponent.initState` restores the answer map and jumps the `PageView` to the last answered question.

3. **Lifecycle monitoring** — `ExamScreen` mixes in `WidgetsBindingObserver` and logs every `paused`/`resumed` transition for analytics (Firebase or equivalent).

### Flutter App Structure

```
lib/
├── main.dart                        # App entry; calls init() then renders ExamScreen
├── di.dart                          # GetIt DI setup (SharedPreferences, ApiService singletons)
├── api_service/
│   ├── api_constants.dart           # Base URL and endpoint paths
│   ├── api_service.dart             # Dio-based HTTP client (postTime, getTime)
│   └── time_reponse.dart            # DTO for /time responses
├── shared_pref_service/
│   └── shared_pref_service.dart     # Singleton; caches exam timing + answers locally
└── exam/
    ├── data/
    │   ├── question_model.dart      # QuestionModel(question, options)
    │   └── dummy_data.dart          # Hardcoded question list (replace with API later)
    └── presentation/
        ├── exam_screen.dart         # Root screen; owns WidgetsBindingObserver lifecycle hook
        ├── timer_layout.dart        # StatefulWidget owning the countdown Timer + start/resume logic
        ├── question_component.dart  # PageView of questions; persists answers on every tap
        └── question_widget.dart     # Single question card UI
```

**Key data flow:** `TimerLayout` calls `postTime` on start (or falls back to cache), then drives a 1-second `Timer.periodic`. `QuestionComponent` is a child that manages its own answer state independently, persisting to `SharedPrefService` on every selection.

### Backend Structure

Controllers only validate input, delegate to a Service, and return an API Resource — no business logic in controllers.

```
app/
├── Http/Controllers/Api/
│   ├── ExamTimeController.php      # POST /time (start), GET /time (show)
│   ├── ExamAnswerController.php    # POST /answers (upsert)
│   └── SuspicionLogController.php  # POST /suspicion-logs
├── Http/Requests/                  # FormRequest validation (one per endpoint)
├── Http/Resources/                 # API response formatting (UTC ISO 8601 strings)
├── Models/
│   ├── ExamSession.php             # exam_start_time, exam_end_time, status (active/submitted/expired)
│   ├── ExamAnswer.php              # question_number, answer_number, answered_at (client-provided, read-only)
│   └── SuspicionLog.php            # event, payload (json), occurred_at, received_at
└── Services/
    └── ExamTimingService.php       # ALL timing logic lives here; controllers must not compute time
```

**Route status:** `/answers` and `/suspicion-logs` routes are currently commented out in `routes/api.php` — only `/time` endpoints are active.

### API Response Envelope

```json
{ "data": {}, "message": "optional string" }
```

Error:
```json
{ "message": "description", "errors": {} }
```

### Key Invariants

- All timestamps stored and returned in **UTC ISO 8601**: `2025-01-01T10:00:00Z`
- `exam_start_time` / `exam_end_time` are always set server-side — never accept these from the client
- Exam sessions are never deleted on expiry — mark as `expired` and retain for audit
- All timing logic lives in `ExamTimingService` — nowhere else
- `answered_at` from the client is stored for review only, never used for timing decisions
- `POST /api/suspicion-logs` always returns 201 — never reject a suspicion log
- Exam duration comes from `config('exam.duration_seconds')` — never hardcoded

### Backend Testing

- Feature tests in `tests/Feature/Api/`; uses Pest
- Every endpoint must cover: happy path, expired session, unauthenticated request
- Use `RefreshDatabase` in all feature tests
- Control time with `Carbon::setTestNow()` — never use real time in tests
