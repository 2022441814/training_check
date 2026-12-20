<?php

namespace App\Services;

use App\Models\RecordVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class VersionHistoryService
{
    /**
     * When true, model events do not create version rows.
     * Used by the restore flow so a restore produces exactly one entry.
     */
    protected static bool $muted = false;

    /**
     * Fields that must never be written into the audit trail.
     */
    protected array $excludedFields = [
        'updated_at',
        'created_at',
        'password',
        'remember_token',
    ];

    /**
     * Run a callback without recording version rows.
     */
    public static function withoutRecording(callable $callback): mixed
    {
        $previous = static::$muted;
        static::$muted = true;

        try {
            return $callback();
        } finally {
            static::$muted = $previous;
        }
    }

    public static function isMuted(): bool
    {
        return static::$muted;
    }

    /**
     * Persist a version row for a model change.
     */
    public function record(
        Model $model,
        string $event,
        array $changes = [],
        ?string $note = null
    ): ?RecordVersion {
        if (self::$muted) {
            return null;
        }

        // Deleted rows no longer exist in the database, so the in-memory
        // attributes are the only snapshot available.
        $source = $event === RecordVersion::EVENT_DELETED
            ? $model
            : ($model->fresh() ?? $model);

        $attributes = $this->filterAttributes($source->getAttributes());

        // Keep the owning organization in the snapshot. Once the training -
        // and with it the evidence or link - is deleted there is no relation
        // left to resolve, and the audit row would lose its tenant.
        if (! isset($attributes['organization_id'])) {
            $organizationId = $this->resolveOrganizationId($source);

            if ($organizationId !== null) {
                $attributes['organization_id'] = $organizationId;
            }
        }

        $nextVersion = (int) RecordVersion::query()
            ->where('versionable_type', $source->getMorphClass())
            ->where('versionable_id', $source->getKey())
            ->max('version_number') + 1;

        $user = auth()->user();

        return RecordVersion::create([
            'versionable_type' => $source->getMorphClass(),
            'versionable_id' => $source->getKey(),
            'version_number' => $nextVersion,
            'event' => $event,
            'changes' => $changes ?: null,
            'snapshot' => $attributes,
            'user_id' => $user?->getKey(),
            'user_name' => $user?->name,
        ]);
    }

    /**
     * Owning organization of a versionable model, resolved directly or
     * through its training.
     */
    protected function resolveOrganizationId(Model $model): ?int
    {
        $direct = $model->getAttributes()['organization_id'] ?? null;

        if ($direct !== null) {
            return (int) $direct;
        }

        $trainingId = $model->getAttributes()['training_id'] ?? null;
        $training = $trainingId ? $model->getRelationValue('training') : null;

        return $training?->organization_id ? (int) $training->organization_id : null;
    }

    /**
     * Record an update using the model's dirty attributes.
     */
    public function recordUpdate($model): ?RecordVersion
    {
        $changes = [];

        foreach ($model->getChanges() as $field => $newValue) {
            if (in_array($field, $this->excludedFields, true)) {
                continue;
            }

            $changes[$field] = [
                'from' => $this->normalize($model->getOriginal($field)),
                'to' => $this->normalize($newValue),
            ];
        }

        if ($changes === []) {
            return null;
        }

        return $this->record($model, RecordVersion::EVENT_UPDATED, $changes);
    }

    /**
     * All versions for a model, newest first.
     */
    public function historyFor(Model $model)
    {
        return RecordVersion::query()
            ->where('versionable_type', $model->getMorphClass())
            ->where('versionable_id', $model->getKey())
            ->with('user')
            ->orderByDesc('version_number');
    }

    protected function filterAttributes(array $attributes): array
    {
        foreach ($this->excludedFields as $field) {
            unset($attributes[$field]);
        }

        return $attributes;
    }

    protected function normalize(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            return json_encode($value);
        }

        return $value;
    }

}
