<?php

namespace App\Models;

use App\Models\Concerns\HasVersionHistory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TrainingEvidence extends Model
{
    use HasFactory;
    use HasVersionHistory;

    protected $table = 'training_evidence';

    protected $fillable = [
        'training_id',
        'title',
        'evidence_type',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'checksum',
        'verified_at',
        'uploaded_by',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function existsOnDisk(): bool
    {
        return $this->file_path !== null
            && Storage::disk('local')->exists($this->file_path);
    }

    /**
     * Recalculate the SHA-256 checksum of the stored file.
     */
    public function calculateChecksum(): ?string
    {
        if (! $this->existsOnDisk()) {
            return null;
        }

        return hash('sha256', Storage::disk('local')->get($this->file_path));
    }

    /**
     * Integrity state used by the Media Vault.
     *
     * verified   - checksum matches the stored record
     * unverified - never checked
     * tampered   - stored bytes no longer match the checksum
     * missing    - the file is no longer on disk
     */
    public function integrityStatus(): string
    {
        if (! $this->existsOnDisk()) {
            return 'missing';
        }

        if (blank($this->checksum)) {
            return 'unverified';
        }

        return hash_equals($this->checksum, $this->calculateChecksum() ?? '')
            ? 'verified'
            : 'tampered';
    }

    public function getHumanSizeAttribute(): string
    {
        return \App\Models\LinkArchive::humanSize($this->file_size);
    }
}
