<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitAnswersRequest;
use App\Http\Resources\ExamAnswerResource;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Services\ExamTimingService;
use Illuminate\Http\JsonResponse;

class ExamAnswerController extends Controller
{
    public function __construct(private ExamTimingService $timingService) {}

    public function store(SubmitAnswersRequest $request): ExamAnswerResource|JsonResponse
    {
        $session = ExamSession::where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->first();

        if (! $session || $this->timingService->isExpired($session)) {
            return response()->json(['message' => 'Exam session has expired.'], 403);
        }

        $answers = $request->validated('answers');

        foreach ($answers as $answer) {
            ExamAnswer::updateOrCreate(
                [
                    'exam_session_id' => $session->id,
                    'question_number' => $answer['question_number'],
                ],
                [
                    'answer_number' => $answer['answer_number'],
                    'answered_at' => $answer['answered_at'],
                ]
            );
        }

        return (new ExamAnswerResource(count($answers)))
            ->additional(['message' => 'Answers saved']);
    }
}
