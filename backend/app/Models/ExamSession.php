<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSession extends Model
{
    protected $fillable = [
        'user_id',
        'exam_start_time',
        'exam_end_time',
        'status',
    ];

    protected $casts = [
        'exam_start_time' => 'datetime',
        'exam_end_time' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }

    public function suspicionLogs(): HasMany
    {
        return $this->hasMany(SuspicionLog::class);
    }
}
