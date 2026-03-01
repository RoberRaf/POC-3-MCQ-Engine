# Ministry Exam Simulation — POC

A proof-of-concept for a timed MCQ exam platform with anti-cheat measures, built with **Flutter** (mobile client) and **Laravel 12** (REST API backend).

---

## The Problem

A basic countdown timer is trivial to cheat — kill the app and the timer resets. This POC answers one question: **can a timed exam be made cheat-resistant on a mobile device, even if the user kills the app, goes offline, or manipulates their device clock?**

---

## How It Works

### Server-Authoritative Timer

The server is the single source of truth for time. The client never controls or computes exam boundaries.

- On exam start, the app calls `POST /api/time`. The server records `exam_start_time` and computes `exam_end_time` from a server-side configured duration — the client cannot influence either value.
- The response includes `server_time`, allowing the app to compute a `time_offset` (`server_time − device_time`) that compensates for clock skew.
- A local ticker decrements the display every second using `exam_end_time − (DateTime.now() − time_offset)`, so no network call is needed every second.
- Every 10 seconds, and immediately on every app resume, the app calls `GET /api/time` and overwrites cached values with the server response.
- If the device goes offline, the app falls back to the cached `exam_end_time` and continues counting down. On the next successful sync, server values take priority.
- When `remaining_duration` reaches zero the app auto-submits. The backend enforces this independently — it rejects any answer submission received after `exam_end_time` with `HTTP 403`.

### Answer Persistence

Answers are written to `SharedPreferences` on **every single selection** — no batching, no submit button required. Each answer is stored in a JSON map keyed by question index. If the app crashes or is force-killed mid-exam, no progress is lost. On relaunch, the answer map is restored from cache before the exam UI renders, and the `PageView` jumps to the last answered question.

### App Lifecycle Monitoring

`ExamScreen` mixes in `WidgetsBindingObserver` and listens to Flutter's `AppLifecycleState`. Every transition to `paused` or back to `resumed` is logged to an analytics service (Firebase or equivalent), capturing the timestamp and total time spent in the background. This covers backgrounding the app to look up answers, receiving a call, or switching to another app.

---

## Threat Model

| Scenario | Handled |
|---|---|
| App killed and reopened mid-exam | ✅ Server start time persists; timer resumes from correct remaining duration |
| Device clock wound back | ✅ Clock drift detected via `time_offset` delta on next sync and logged |
| Timezone changed mid-exam | ✅ `timeZoneOffset` delta detected and logged |
| App backgrounded to look up answers | ✅ Lifecycle event logged with background duration |
| Network killed mid-exam | ✅ Falls back to cached `exam_end_time`; reconciles on reconnect |
| Answers lost on crash | ✅ Written to `SharedPreferences` on every selection |
| Late answer submission | ✅ Backend rejects submissions after `exam_end_time` with 403 |

---

## Repository Structure

```
repo-root/
├── mobile/      # Flutter application
└── backend/     # Laravel 12 REST API
```

---

## Running the Backend

```bash
cd backend

composer install
cp .env.example .env
php artisan key:generate
php artisan migrate

php artisan serve
```

Set `EXAM_DURATION_SECONDS` in `.env` to control exam length (default: `3600`).

---

## Running the Mobile App

```bash
cd mobile

flutter pub get
flutter run
```

**Configure the API base URL** in `lib/api_service/api_constants.dart`:

```dart
static const String baseUrl = 'http://127.0.0.1:8000/api';
```

> **Android emulator:** Android emulators cannot reach `127.0.0.1` on the host machine. Use `http://10.0.2.2:8000/api` instead.

---

## API Overview

All routes require `auth:sanctum` authentication.

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/time` | Start exam session (idempotent — returns existing session if one is active) |
| `GET` | `/api/time` | Get current timing state (`remaining_duration`, `exam_end_time`, `server_time`) |

All timestamps are **UTC ISO 8601**: `2025-01-01T10:00:00Z`.
