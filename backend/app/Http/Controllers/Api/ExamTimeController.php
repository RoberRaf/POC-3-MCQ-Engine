<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExamTimeResource;
use App\Models\ExamSession;
use App\Services\ExamTimingService;
use Illuminate\Http\JsonResponse;

class ExamTimeController extends Controller
{
    public function __construct(private ExamTimingService $timingService) {}

    public function start(): JsonResponse
    {
        $session = $this->timingService->startOrResume();

        return (new ExamTimeResource($session))->response()->setStatusCode(200);
    }

    public function show(): ExamTimeResource|JsonResponse
    {
        $session = ExamSession::first();

        if (! $session) {
            return response()->json(['message' => 'No exam session found.'], 404);
        }

        return new ExamTimeResource($session);
    }
}
