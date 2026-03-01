# CLAUDE.md

## Project Overview

A Laravel REST API backend for a Ministry exam simulation platform. Handles exam session timing, answer submission, and provides tamper-resistant time references for Flutter client anti-cheat measures.

---

## Architecture

- **Framework:** Laravel (PHP)
- **Database:** MySQL
- **Auth:** Laravel Sanctum (token-based, for API clients)
- **Primary Clients:** Flutter mobile app

---

## Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       ├── ExamTimeController.php     # POST /time, GET /time
│   │       └── ExamAnswerController.php   # POST /answers, GET /answers
│   ├── Requests/
│   │   ├── StartExamRequest.php
│   │   └── SubmitAnswersRequest.php
│   └── Resources/
│       ├── ExamTimeResource.php           # Formats time API response
│       └── ExamAnswerResource.php
├── Models/
│   ├── ExamSession.php                    # exam_start_time, exam_end_time, user_id, status
│   ├── ExamAnswer.php                     # question_number, answer_number, answered_at
│   └── SuspicionLog.php                   # logs flagged events from client
├── Services/
│   └── ExamTimingService.php              # Core timing logic — no timing logic outside this class
database/
├── migrations/
│   ├── create_exam_sessions_table.php
│   ├── create_exam_answers_table.php
│   └── create_suspicion_logs_table.php
└── seeders/
routes/
└── api.php
```

---

## Key Conventions

### General
- No business logic in controllers — controllers only validate, delegate to a Service, and return a Resource
- No raw queries — use Eloquent exclusively
- All responses must be wrapped in an API Resource — never return a Model or array directly
- All timestamps stored and returned in **UTC ISO 8601** format: `2025-01-01T10:00:00Z`
- Never trust client-provided timestamps for anything security-relevant

### Naming
- Controllers: `PascalCase`, suffix `Controller`
- Services: `PascalCase`, suffix `Service`
- Models: singular `PascalCase`
- Migrations: `snake_case` with `create_` or `add_` prefix
- Routes: `kebab-case` nouns, no verbs (use HTTP method for the verb)

### Validation
- Every request that accepts input must have a dedicated `FormRequest` class
- Validation rules live in the `FormRequest` — never in the controller
- Return validation errors as `422` with a consistent JSON structure (Laravel default is fine)

---

## API Contract

All responses follow this envelope:

```json
{
  "data": {},
  "message": "optional human readable string"
}
```

Errors:
```json
{
  "message": "error description",
  "errors": {}
}
```

### POST /api/time
Starts an exam session for the authenticated user.

- If an active session already exists for this user, **do not create a new one** — return the existing session
- Record `exam_start_time = now()` (server time, UTC)
- `exam_end_time = exam_start_time + exam_duration_seconds`
- `exam_duration_seconds` comes from config, not from the client request

**Response `200`:**
```json
{
  "data": {
    "server_time": "2025-01-01T10:00:00Z",
    "exam_start_time": "2025-01-01T10:00:00Z",
    "exam_end_time": "2025-01-01T11:00:00Z",
    "remaining_duration": 3600
  }
}
```

### GET /api/time
Returns current timing state for the authenticated user's active exam session.

- `remaining_duration = max(0, exam_end_time - now())` in seconds
- If no active session exists, return `404`
- If session is expired, return the response with `remaining_duration: 0` — do not delete the session

**Response `200`:** same schema as POST /api/time

### POST /api/answers
Accepts the full current answer map from the client (upsert behavior).

**Request body:**
```json
{
  "answers": [
    { "question_number": 1, "answer_number": 3, "answered_at": "2025-01-01T10:05:00Z" },
    { "question_number": 2, "answer_number": 1, "answered_at": "2025-01-01T10:06:00Z" }
  ]
}
```

- Reject if exam session is expired (`remaining_duration <= 0`) — return `403`
- Upsert each answer by `(exam_session_id, question_number)`
- Store client-provided `answered_at` for reviewer analysis but **never use it for timing decisions**

**Response `200`:**
```json
{
  "data": { "saved": 2 },
  "message": "Answers saved"
}
```

### POST /api/suspicion-logs
Accepts client-side suspicion events for storage and human review.

**Request body:**
```json
{
  "event": "clock_manipulation_suspected",
  "payload": {
    "drift_seconds": 45,
    "server_time": "2025-01-01T10:05:00Z",
    "device_time": "2025-01-01T10:04:15Z"
  },
  "occurred_at": "2025-01-01T10:05:00Z"
}
```

- Always return `201` — never reject a suspicion log (even if session is expired, log it)
- Store `occurred_at` from client as a reference, but also store `received_at = now()` server-side

---

## Database Schema

### `exam_sessions`
| Column               | Type         | Notes                              |
|----------------------|--------------|------------------------------------|
| id                   | bigint PK    |                                    |
| user_id              | bigint FK    |                                    |
| exam_start_time      | timestamp    | UTC, set by server on creation     |
| exam_end_time        | timestamp    | UTC, computed from config duration |
| status               | enum         | `active`, `submitted`, `expired`   |
| created_at           | timestamp    |                                    |
| updated_at           | timestamp    |                                    |

### `exam_answers`
| Column           | Type      | Notes                                     |
|------------------|-----------|-------------------------------------------|
| id               | bigint PK |                                           |
| exam_session_id  | bigint FK |                                           |
| question_number  | int       |                                           |
| answer_number    | int       |                                           |
| answered_at      | timestamp | Client-provided, for review only          |
| created_at       | timestamp |                                           |
| updated_at       | timestamp |                                           |

Unique constraint: `(exam_session_id, question_number)`

### `suspicion_logs`
| Column          | Type      | Notes                          |
|-----------------|-----------|--------------------------------|
| id              | bigint PK |                                |
| exam_session_id | bigint FK | nullable if session not found  |
| user_id         | bigint FK |                                |
| event           | string    | e.g. `clock_manipulation_suspected` |
| payload         | json      |                                |
| occurred_at     | timestamp | Client-provided                |
| received_at     | timestamp | Server now() at receipt        |
| created_at      | timestamp |                                |

---

## Config

Add to `config/exam.php`:

```php
return [
    'duration_seconds' => env('EXAM_DURATION_SECONDS', 3600),
];
```

Never hardcode exam duration anywhere else. Always read from `config('exam.duration_seconds')`.

---

## Services

### ExamTimingService
All timing logic lives here. Controllers must not compute time directly.

Responsibilities:
- `startOrResume(User $user): ExamSession` — idempotent session creation
- `getRemainingSeconds(ExamSession $session): int`
- `isExpired(ExamSession $session): bool`

---

## Error Handling

Use Laravel's default exception handler. Register custom responses in `bootstrap/app.php` for:

| Scenario                          | HTTP Status |
|-----------------------------------|-------------|
| No active exam session            | 404         |
| Exam session expired              | 403         |
| Unauthenticated                   | 401         |
| Validation failure                | 422         |

---

## Do Not

- Do not accept `exam_start_time` or `exam_end_time` from the client — always compute server-side
- Do not delete exam sessions on expiry — mark as `expired` and retain for audit
- Do not put timing logic in controllers or models — only in `ExamTimingService`
- Do not return raw Carbon instances — always format as UTC ISO 8601 strings in Resources
- Do not skip auth middleware on any exam route — all routes require authentication
- Do not use `DB::` facade for exam logic — Eloquent only

---

## Middleware & Routes

All routes in `routes/api.php` under `auth:sanctum` middleware:

```php
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/time', [ExamTimeController::class, 'start']);
    Route::get('/time', [ExamTimeController::class, 'show']);
    Route::post('/answers', [ExamAnswerController::class, 'store']);
    Route::post('/suspicion-logs', [SuspicionLogController::class, 'store']);
});
```

---

## Running the Project

```bash
# Install dependencies
composer install

# Copy env and configure DB + exam duration
cp .env.example .env
php artisan key:generate

# Run migrations
php artisan migrate

# Seed if needed
php artisan db:seed

# Serve locally
php artisan serve
```

---

## Testing

- Feature tests for all API endpoints live in `tests/Feature/Api/`
- Every endpoint must have tests for: happy path, expired session, unauthenticated request
- Use `RefreshDatabase` trait in all feature tests
- Never use real time in tests — use `Carbon::setTestNow()` to control time

```bash
php artisan test
```