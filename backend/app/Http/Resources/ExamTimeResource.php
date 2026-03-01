<?php

namespace App\Http\Resources;

use App\Services\ExamTimingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class ExamTimeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $timingService = app(ExamTimingService::class);

        return [
            'server_time' => Carbon::now('UTC')->toIso8601ZuluString(),
            'exam_start_time' => $this->exam_start_time->utc()->toIso8601ZuluString(),
            'exam_end_time' => $this->exam_end_time->utc()->toIso8601ZuluString(),
            'remaining_duration' => $timingService->getRemainingSeconds($this->resource),
        ];
    }
}
