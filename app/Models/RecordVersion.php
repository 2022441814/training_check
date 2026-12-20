<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class RecordVersion extends Model
{
    use HasFactory;

    public const EVENT_CREATED = 'created';
    public const EVENT_UPDATED = 'updated';
    public const EVENT_RESTORED = 'restored';
    public const EVENT_DELETED = 'deleted';
    public const EVENT_ARCHIVED = 'archived';

    protected $fillable = [
        'versionable_type',
        'versionable_id',
        'version_number',
        'event',
        'snapshot',
        'changes',
        'user_id',
        'user_name',
        'note',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'changes' => 'array',
        'created_at' => 'datetime',
    ];

    public function versionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Friendly record type label, e.g. "Training".
     */
    public function getRecordTypeLabelAttribute(): string
    {
        return match ($this->versionable_type) {
            Training::class => 'Training',
            ExternalLink::class => 'External Link',
            TrainingEvidence::class => 'Evidence',
            default => class_basename((string) $this->versionable_type),
        };
    }

    public function getEventLabelAttribute(): string
    {
        return ucfirst($this->event);
    }

    public function getEventColorAttribute(): string
    {
        return match ($this->event) {
            self::EVENT_CREATED => 'green',
            self::EVENT_UPDATED => 'blue',
            self::EVENT_RESTORED => 'amber',
            self::EVENT_DELETED => 'red',
            self::EVENT_ARCHIVED => 'indigo',
            default => 'gray',
        };
    }

    /**
     * Change rows ready for display: [['field' => .., 'from' => .., 'to' => ..]].
     */
    public function getChangeRowsAttribute(): array
    {
        $rows = [];

        // $this->changes would resolve to Eloquent's internal dirty-state
        // property, so the attribute must be read explicitly.
        foreach (($this->getAttribute('changes') ?? []) as $field => $change) {
            $rows[] = [
                'field' => $field,
                'from' => $change['from'] ?? null,
                'to' => $change['to'] ?? null,
            ];
        }

        return $rows;
    }

    /**
     * Organization that owns the audited record, resolved through the
     * record itself so archived copies still resolve their tenant. When the
     * audited record has since been deleted, the training id kept in the
     * snapshot is used as a fallback so the history stays attributable.
     */
    public function getRecordOrganizationAttribute(): ?string
    {
        $live = $this->resolveTraining()?->organization?->name;

        if ($live) {
            return $live;
        }

        $snapshotOrganizationId = $this->snapshot['organization_id'] ?? null;

        return $snapshotOrganizationId
            ? Organization::find($snapshotOrganizationId)?->name
            : null;
    }

    /**
     * Whether the audited record still exists (it can be deleted while its
     * version history is intentionally retained for the audit trail).
     */
    public function getRecordExistsAttribute(): bool
    {
        return $this->versionable !== null;
    }

    /**
     * Resolve the training that a version belongs to, directly or through
     * its evidence/link parent, falling back to the snapshot of a deleted
     * record.
     */
    public function resolveTraining(): ?Training
    {
        $target = $this->versionable;

        if ($target instanceof Training) {
            return $target;
        }

        if ($target instanceof ExternalLink || $target instanceof TrainingEvidence) {
            return $target->training;
        }

        $trainingId = $this->snapshot['training_id'] ?? null;

        if ($trainingId && $training = Training::find($trainingId)) {
            return $training;
        }

        // The training itself may be gone as well; resolve the tenant from
        // the organization recorded in the snapshot instead.
        return null;
    }

    /**
     * Record title resolved from the stored snapshot.
     */
    public function getRecordTitleAttribute(): ?string
    {
        $snapshot = $this->snapshot ?? [];

        return $snapshot['title']
            ?? $snapshot['file_name']
            ?? null;
    }
}
