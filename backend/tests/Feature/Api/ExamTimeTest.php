<?php

use App\Models\ExamSession;
use Illuminate\Support\Carbon;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2025-01-01T10:00:00Z');
});

afterEach(function () {
    Carbon::setTestNow();
});

// POST /api/time

it('creates the first row and returns timing data', function () {
    $response = $this->postJson('/api/time');

    $response->assertStatus(200)
        ->assertJson([
            'data' => [
                'server_time' => '2025-01-01T10:00:00Z',
                'exam_start_time' => '2025-01-01T10:00:00Z',
                'exam_end_time' => '2025-01-01T11:00:00Z',
                'remaining_duration' => 3600,
            ],
        ]);

    expect(ExamSession::count())->toBe(1);
});

it('updates the existing row on a second POST /api/time call', function () {
    ExamSession::create([
        'exam_start_time' => Carbon::now('UTC')->subHour(),
        'exam_end_time' => Carbon::now('UTC'),
        'status' => 'active',
    ]);

    $this->postJson('/api/time');

    expect(ExamSession::count())->toBe(1);

    $session = ExamSession::first();
    expect($session->exam_start_time->toIso8601ZuluString())->toBe('2025-01-01T10:00:00Z');
    expect($session->remaining_seconds ?? null)->toBeNull(); // timing via service
});

// GET /api/time

it('returns timing data for the first row', function () {
    ExamSession::create([
        'exam_start_time' => Carbon::now('UTC'),
        'exam_end_time' => Carbon::now('UTC')->addHour(),
        'status' => 'active',
    ]);

    $this->getJson('/api/time')
        ->assertStatus(200)
        ->assertJsonStructure(['data' => ['server_time', 'exam_start_time', 'exam_end_time', 'remaining_duration']])
        ->assertJson(['data' => ['remaining_duration' => 3600]]);
});

it('returns remaining_duration of 0 for an expired session', function () {
    ExamSession::create([
        'exam_start_time' => Carbon::now('UTC')->subHours(2),
        'exam_end_time' => Carbon::now('UTC')->subHour(),
        'status' => 'expired',
    ]);

    $this->getJson('/api/time')
        ->assertStatus(200)
        ->assertJson(['data' => ['remaining_duration' => 0]]);
});

it('returns 404 when no row exists', function () {
    $this->getJson('/api/time')->assertStatus(404);
});
