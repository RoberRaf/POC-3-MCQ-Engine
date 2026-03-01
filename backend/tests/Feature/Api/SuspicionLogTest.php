<?php

use App\Models\ExamSession;
use App\Models\SuspicionLog;
use App\Models\User;
use Illuminate\Support\Carbon;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2025-01-01T10:05:00Z');
});

afterEach(function () {
    Carbon::setTestNow();
});

it('records a suspicion log and returns 201', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user, 'sanctum')
        ->postJson('/api/suspicion-logs', [
            'event' => 'clock_manipulation_suspected',
            'payload' => [
                'drift_seconds' => 45,
                'server_time' => '2025-01-01T10:05:00Z',
                'device_time' => '2025-01-01T10:04:15Z',
            ],
            'occurred_at' => '2025-01-01T10:05:00Z',
        ]);

    $response->assertStatus(201);

    expect(SuspicionLog::count())->toBe(1);
    $log = SuspicionLog::first();
    expect($log->event)->toBe('clock_manipulation_suspected');
    expect($log->received_at->toIso8601ZuluString())->toBe('2025-01-01T10:05:00Z');
});

it('logs even when no active session exists', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/suspicion-logs', [
            'event' => 'clock_manipulation_suspected',
            'occurred_at' => '2025-01-01T10:05:00Z',
        ])
        ->assertStatus(201);

    expect(SuspicionLog::first()->exam_session_id)->toBeNull();
});

it('logs even when session is expired', function () {
    $user = User::factory()->create();
    ExamSession::create([
        'user_id' => $user->id,
        'exam_start_time' => Carbon::now('UTC')->subHours(2),
        'exam_end_time' => Carbon::now('UTC')->subHour(),
        'status' => 'expired',
    ]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/suspicion-logs', [
            'event' => 'focus_lost',
            'occurred_at' => '2025-01-01T10:05:00Z',
        ])
        ->assertStatus(201);

    expect(SuspicionLog::count())->toBe(1);
});

it('returns 422 when event field is missing', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/suspicion-logs', [])
        ->assertStatus(422);
});

