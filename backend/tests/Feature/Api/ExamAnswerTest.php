<?php

use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Support\Carbon;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2025-01-01T10:00:00Z');
});

afterEach(function () {
    Carbon::setTestNow();
});

function makeActiveSession(User $user): ExamSession
{
    return ExamSession::create([
        'user_id' => $user->id,
        'exam_start_time' => Carbon::now('UTC'),
        'exam_end_time' => Carbon::now('UTC')->addHour(),
        'status' => 'active',
    ]);
}

it('saves answers for an active session', function () {
    $user = User::factory()->create();
    makeActiveSession($user);

    $response = $this->actingAs($user, 'sanctum')
        ->postJson('/api/answers', [
            'answers' => [
                ['question_number' => 1, 'answer_number' => 3, 'answered_at' => '2025-01-01T10:05:00Z'],
                ['question_number' => 2, 'answer_number' => 1, 'answered_at' => '2025-01-01T10:06:00Z'],
            ],
        ]);

    $response->assertStatus(200)
        ->assertJson([
            'data' => ['saved' => 2],
            'message' => 'Answers saved',
        ]);

    expect(ExamAnswer::count())->toBe(2);
});

it('upserts answers on re-submission', function () {
    $user = User::factory()->create();
    $session = makeActiveSession($user);

    $payload = [
        'answers' => [
            ['question_number' => 1, 'answer_number' => 3, 'answered_at' => '2025-01-01T10:05:00Z'],
        ],
    ];

    $this->actingAs($user, 'sanctum')->postJson('/api/answers', $payload);

    $payload['answers'][0]['answer_number'] = 4;
    $this->actingAs($user, 'sanctum')->postJson('/api/answers', $payload);

    expect(ExamAnswer::count())->toBe(1);
    expect(ExamAnswer::first()->answer_number)->toBe(4);
});

it('returns 403 when session is expired', function () {
    $user = User::factory()->create();
    ExamSession::create([
        'user_id' => $user->id,
        'exam_start_time' => Carbon::now('UTC')->subHours(2),
        'exam_end_time' => Carbon::now('UTC')->subHour(),
        'status' => 'active',
    ]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/answers', [
            'answers' => [
                ['question_number' => 1, 'answer_number' => 2, 'answered_at' => '2025-01-01T10:05:00Z'],
            ],
        ])
        ->assertStatus(403);
});

it('returns 422 for invalid answer payload', function () {
    $user = User::factory()->create();
    makeActiveSession($user);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/answers', ['answers' => []])
        ->assertStatus(422);
});

