<?php

namespace App\Services;

use App\Models\ExternalLink;
use App\Models\Training;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Registers an external training link.
 *
 * Shared by the training page form and the Link Health Monitoring page so
 * both go through exactly the same steps: create the record, capture an
 * evidence snapshot (link rot prevention) and run a first health check.
 */
class ExternalLinkRegistrar
{
    public function __construct(
        protected LinkArchiveService $archives,
        protected LinkHealthService $health
    ) {
    }

    /**
     * @param  array{title: string, url: string, link_type: string, expires_at?: string|null}  $attributes
     * @return array{link: ExternalLink, message: string}
     */
    public function register(
        Training $training,
        array $attributes,
        ?User $actor = null
    ): array {
        $link = ExternalLink::create([
            'training_id' => $training->id,
            'title' => $attributes['title'],
            'url' => $attributes['url'],
            'link_type' => $attributes['link_type'],
            'status' => 'unknown',
            'first_seen_at' => now(),
            'expires_at' => $attributes['expires_at'] ?? null,
            'created_by' => $actor?->id,
        ]);

        $message = "External link \"{$link->title}\" added successfully."
            . $this->captureSnapshot($link, $actor);

        $message .= $this->runFirstCheck($link);

        return [
            'link' => $link->fresh(),
            'message' => $message,
        ];
    }

    /**
     * Capture the evidence snapshot. Preserving the evidence matters more
     * than a failing probe, so failures are reported, never thrown.
     */
    protected function captureSnapshot(ExternalLink $link, ?User $actor): string
    {
        try {
            $archive = $this->archives->archive($link, $actor, 'auto');

            return $archive->status === 'captured'
                ? " Evidence snapshot archived (v{$archive->version})."
                : ' Warning: the evidence snapshot could not be captured.';
        } catch (Throwable $exception) {
            Log::warning('Archive capture failed', [
                'external_link_id' => $link->id,
                'error' => $exception->getMessage(),
            ]);

            return ' Warning: the evidence snapshot could not be captured.';
        }
    }

    /**
     * Check the live URL once so the current health is visible immediately.
     */
    protected function runFirstCheck(ExternalLink $link): string
    {
        try {
            $check = $this->health->check($link->fresh());

            return match ($check?->status) {
                'active' => ' Link responded and is now active.',
                'expired_archived' => ' Link no longer resolves; the archived snapshot is kept.',
                'broken' => ' Link is broken and no snapshot could be captured.',
                default => ' First health check recorded.',
            };
        } catch (Throwable $exception) {
            Log::warning('Initial link health check failed', [
                'external_link_id' => $link->id,
                'error' => $exception->getMessage(),
            ]);

            return ' The first health check could not be completed.';
        }
    }
}
