<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_id',
        'calendar_integration_id',
        'provider',
        'external_event_id',
        'title',
        'description',
        'event_date',
        'start_time',
        'end_time',
        'location',
        'status',
        'synced_at',
        'sync_error',
    ];

    protected $casts = [
        'event_date' => 'date',
        'synced_at' => 'datetime',
    ];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function calendarIntegration(): BelongsTo
    {
        return $this->belongsTo(
            CalendarIntegration::class
        );
    }
}
