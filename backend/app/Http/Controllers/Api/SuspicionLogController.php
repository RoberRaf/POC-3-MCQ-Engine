<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuspicionLogRequest;
use App\Models\ExamSession;
use App\Models\SuspicionLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class SuspicionLogController extends Controller
{
    public function store(SuspicionLogRequest $request): JsonResponse
    {
        $user = $request->user();

        $session = ExamSession::where('user_id', $user->id)
            ->whereIn('status', ['active', 'expired'])
            ->latest()
            ->first();

        SuspicionLog::create([
            'exam_session_id' => $session?->id,
            'user_id' => $user->id,
            'event' => $request->validated('event'),
            'payload' => $request->validated('payload'),
            'occurred_at' => $request->validated('occurred_at'),
            'received_at' => Carbon::now('UTC'),
        ]);

        return response()->json(['message' => 'Log recorded.'], 201);
    }
}
