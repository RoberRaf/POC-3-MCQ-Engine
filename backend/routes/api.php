<?php

use App\Http\Controllers\Api\ExamAnswerController;
use App\Http\Controllers\Api\ExamTimeController;
use App\Http\Controllers\Api\SuspicionLogController;
use Illuminate\Support\Facades\Route;

Route::post('/time', [ExamTimeController::class, 'start']);
Route::get('/time', [ExamTimeController::class, 'show']);
// Route::post('/answers', [ExamAnswerController::class, 'store']);
// Route::post('/suspicion-logs', [SuspicionLogController::class, 'store']);
