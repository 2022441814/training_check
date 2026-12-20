<?php

namespace App\Models\Concerns;

use App\Models\RecordVersion;
use App\Services\VersionHistoryService;

trait HasVersionHistory
{
    /**
     * Attributes that should be ignored when building the diff.
     */
    public function ignorableVersionAttributes(): array
    {
        return ['updated_at', 'created_at', 'remember_token', 'password'];
    }

    public static function bootHasVersionHistory(): void
    {
        static::created(function ($model) {
            app(VersionHistoryService::class)->record($model, RecordVersion::EVENT_CREATED);
        });

        static::updated(function ($model) {
            if (VersionHistoryService::isMuted()) {
                return;
            }

            $changes = [];

            foreach ($model->getChanges() as $field => $value) {
                if (in_array($field, $model->getVersionIgnoredAttributes(), true)) {
                    continue;
                }

                $original = $model->getOriginal($field);

                $changes[$field] = [
                    'from' => is_scalar($original) || $original === null ? $original : json_encode($original),
                    'to' => is_scalar($value) || $value === null ? $value : json_encode($value),
                ];
            }

            if ($changes === []) {
                return;
            }

            app(VersionHistoryService::class)->record(
                $model,
                RecordVersion::EVENT_UPDATED,
                $changes
            );
        });

        static::deleted(function ($model) {
            app(VersionHistoryService::class)->record($model, RecordVersion::EVENT_DELETED);
        });
    }

    protected function getVersionIgnoredAttributes(): array
    {
        return $this->ignorableVersionAttributes();
    }

    /**
     * Version rows for this record, newest first.
     */
    public function versions()
    {
        return $this->morphMany(RecordVersion::class, 'versionable')
            ->orderByDesc('version_number');
    }

    public function latestVersion()
    {
        return $this->morphOne(RecordVersion::class, 'versionable')
            ->latestOfMany('version_number');
    }
}
