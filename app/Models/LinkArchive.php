<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinkArchive extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_link_id',
        'version',
        'status',
        'http_status',
        'final_url',
        'content_type',
        'file_path',
        'file_name',
        'file_size',
        'checksum',
        'text_excerpt',
        'is_truncated',
        'is_current',
        'captured_at',
        'captured_by',
        'trigger',
        'error_message',
    ];

    protected $casts = [
        'is_current' => 'boolean',
        'is_truncated' => 'boolean',
        'captured_at' => 'datetime',
    ];

    public function externalLink(): BelongsTo
    {
        return $this->belongsTo(ExternalLink::class);
    }

    public function capturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captured_by');
    }

    /**
     * Human readable file size, e.g. "1.4 MB".
     */
    public function getHumanSizeAttribute(): string
    {
        return self::humanSize($this->file_size);
    }

    public static function humanSize(?int $bytes): string
    {
        if (! $bytes) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $power = (int) floor(log($bytes, 1024));

        return number_format($bytes / (1024 ** $power), $power === 0 ? 0 : 1) . ' ' . $units[$power];
    }

    public function scopeCaptured($query)
    {
        return $query->where('status', 'captured');
    }

    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    /**
     * Whether the archived bytes are safe to preview in the browser.
     */
    public function isHtml(): bool
    {
        return str_contains((string) $this->content_type, 'html');
    }

    /**
     * Integrity of the stored snapshot: verified / unverified / tampered / missing.
     */
    public function integrityStatus(): string
    {
        if (! $this->file_path || ! \Illuminate\Support\Facades\Storage::disk('local')->exists($this->file_path)) {
            return 'missing';
        }

        if (blank($this->checksum)) {
            return 'unverified';
        }

        $actual = hash('sha256', \Illuminate\Support\Facades\Storage::disk('local')->get($this->file_path));

        return hash_equals($this->checksum, $actual) ? 'verified' : 'tampered';
    }
}
