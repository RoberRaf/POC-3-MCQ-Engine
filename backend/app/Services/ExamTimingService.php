<?php

namespace App\Services;

use App\Models\ExamSession;
use Illuminate\Support\Carbon;

class ExamTimingService
{
    public function startOrResume(): ExamSession
    {
        $now = Carbon::now('UTC');
        $durationSeconds = config('exam.duration_seconds');

        $session = ExamSession::first();

        if ($session) {
            $session->update([
                'exam_start_time' => $now,
                'exam_end_time' => $now->copy()->addSeconds($durationSeconds),
                'status' => 'active',
            ]);

            return $session->fresh();
        }

        return ExamSession::create([
            'exam_start_time' => $now,
            'exam_end_time' => $now->copy()->addSeconds($durationSeconds),
            'status' => 'active',
        ]);
    }

    public function getRemainingSeconds(ExamSession $session): int
    {
        $remaining = Carbon::now('UTC')->diffInSeconds($session->exam_end_time, false);

        return max(0, (int) $remaining);
    }

    public function isExpired(ExamSession $session): bool
    {
        return $this->getRemainingSeconds($session) <= 0;
    }
}
