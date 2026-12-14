<?php

namespace App\Services;

use App\Models\LinkArchive;
use App\Models\TrainingEvidence;
use Illuminate\Support\Facades\Storage;

/**
 * Verifies that every stored audit artefact still matches the checksum
 * recorded when it was stored. This is what allows an auditor to trust
 * the Media Vault rather than a folder of unmanaged files.
 */
class VaultIntegrityService
{
    /**
     * Recalculate checksums for all (or one) stored evidence file.
     *
     * @return array{checked:int,verified:int,tampered:int,missing:int,unverified:int,details:array}
     */
    public function verifyEvidence(?TrainingEvidence $only = null, ?array $trainingIds = null): array
    {
        $query = TrainingEvidence::query()->with('training');

        if ($trainingIds !== null) {
            $query->whereIn('training_id', $trainingIds);
        }

        if ($only) {
            $query->whereKey($only->getKey());
        }

        $summary = [
            'checked' => 0,
            'verified' => 0,
            'tampered' => 0,
            'missing' => 0,
            'unverified' => 0,
            'details' => [],
        ];

        foreach ($query->cursor() as $evidence) {
            $summary['checked']++;

            if (! $evidence->existsOnDisk()) {
                $summary['missing']++;
                $summary['details'][] = $this->detail('missing', $evidence->title, $evidence->file_name);

                continue;
            }

            $actual = hash('sha256', Storage::disk('local')->get($evidence->file_path));

            if (blank($evidence->checksum)) {
                $evidence->forceFill([
                    'checksum' => $actual,
                    'verified_at' => now(),
                ])->saveQuietly();

                $summary['unverified']++;
                $summary['details'][] = $this->detail('verified after backfill', $evidence->title, $evidence->file_name);

                continue;
            }

            if (hash_equals($evidence->checksum, $actual)) {
                $evidence->forceFill(['verified_at' => now()])->saveQuietly();
                $summary['verified']++;
            } else {
                $summary['tampered']++;
                $summary['details'][] = $this->detail('tampered', $evidence->title, $evidence->file_name);
            }
        }

        return $summary;
    }

    /**
     * Recalculate checksums for archived link snapshots.
     */
    public function verifyArchives(?LinkArchive $only = null, ?array $trainingIds = null): array
    {
        $query = LinkArchive::query()->where('status', 'captured');

        if ($trainingIds !== null) {
            $query->whereHas(
                'externalLink',
                fn ($link) => $link->whereIn('training_id', $trainingIds)
            );
        }

        if ($only) {
            $query->whereKey($only->getKey());
        }

        $summary = [
            'checked' => 0,
            'verified' => 0,
            'tampered' => 0,
            'missing' => 0,
            'unverified' => 0,
            'details' => [],
        ];

        foreach ($query->cursor() as $archive) {
            $summary['checked']++;

            if (! $archive->file_path || ! Storage::disk('local')->exists($archive->file_path)) {
                $summary['missing']++;
                $summary['details'][] = $this->detail('missing', $archive->externalLink?->title, $archive->file_name);

                continue;
            }

            $actual = hash('sha256', Storage::disk('local')->get($archive->file_path));

            if (blank($archive->checksum)) {
                $archive->forceFill(['checksum' => $actual])->saveQuietly();
                $summary['unverified']++;

                continue;
            }

            hash_equals($archive->checksum, $actual)
                ? $summary['verified']++
                : $summary['tampered']++;

            if (! hash_equals($archive->checksum, $actual)) {
                $summary['details'][] = $this->detail('tampered', $archive->externalLink?->title, $archive->file_name);
            }
        }

        return $summary;
    }

    /**
     * Combined totals for both storage collections.
     */
    public function verifyAll(?array $trainingIds = null): array
    {
        $evidence = $this->verifyEvidence(null, $trainingIds);
        $archives = $this->verifyArchives(null, $trainingIds);

        return [
            'checked' => $evidence['checked'] + $archives['checked'],
            'verified' => $evidence['verified'] + $archives['verified'],
            'tampered' => $evidence['tampered'] + $archives['tampered'],
            'missing' => $evidence['missing'] + $archives['missing'],
            'unverified' => $evidence['unverified'] + $archives['unverified'],
            'evidence' => $evidence,
            'archives' => $archives,
        ];
    }

    protected function detail(string $state, ?string $title, ?string $file): array
    {
        return [
            'state' => $state,
            'title' => $title,
            'file' => $file,
        ];
    }
}
