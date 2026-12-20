<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pointage extends Model
{
    protected $fillable = [
        'user_id',
        'work_date',
        'started_at',
        'break_started_at',
        'break_ended_at',
        'ended_at',
        'pause_minutes',
        'planned_end_time',
        'note',
    ];

    protected $casts = [
        'work_date' => 'date',
        'started_at' => 'datetime',
        'break_started_at' => 'datetime',
        'break_ended_at' => 'datetime',
        'ended_at' => 'datetime',
        'planned_end_time' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
