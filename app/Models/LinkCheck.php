<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinkCheck extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_link_id',
        'status',
        'http_status',
        'response_time',
        'error_message',
        'checked_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
    ];

    public function externalLink(): BelongsTo
    {
        return $this->belongsTo(ExternalLink::class);
    }
}
