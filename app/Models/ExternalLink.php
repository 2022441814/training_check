<?php

namespace App\Models;

use App\Models\Concerns\HasVersionHistory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExternalLink extends Model
{
    use HasFactory;
    use HasVersionHistory;

    protected $fillable = [
        'training_id',
        'title',
        'url',
        'link_type',
        'status',
        'http_status',
        'response_time',
        'first_seen_at',
        'last_checked_at',
        'archived_at',
        'expires_at',
        'error_message',
        'created_by',
    ];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_checked_at' => 'datetime',
        'archived_at' => 'datetime',
        'expires_at' => 'date',
    ];

    /**
     * Training this external link belongs to.
     */
    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    /**
     * User who created the external link.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Historical health checks for this link.
     */
    public function checks(): HasMany
    {
        return $this->hasMany(LinkCheck::class);
    }

    /**
     * Every archived snapshot captured for this link.
     */
    public function archives(): HasMany
    {
        return $this->hasMany(LinkArchive::class);
    }

    /**
     * The snapshot currently used as the audit copy.
     */
    public function currentArchive(): HasOne
    {
        return $this->hasOne(LinkArchive::class)
            ->where('is_current', true)
            ->where('status', 'captured');
    }

    public function hasArchive(): bool
    {
        return $this->archives()->where('status', 'captured')->exists();
    }

    public function scopeWithArchive($query)
    {
        return $query->whereHas('archives', fn ($q) => $q->where('status', 'captured'));
    }

    public function scopeWithoutArchive($query)
    {
        return $query->whereDoesntHave('archives', fn ($q) => $q->where('status', 'captured'));
    }

    /**
     * Presentation helpers shared by the link health and vault screens.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'active' => 'Active',
            'expired_archived' => 'Expired - Archived',
            'broken' => 'Broken',
            default => 'Unknown',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'active' => 'green',
            'expired_archived' => 'amber',
            'broken' => 'red',
            default => 'gray',
        };
    }
}
