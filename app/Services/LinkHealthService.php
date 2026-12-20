<?php

namespace App\Services;

use App\Models\ExternalLink;
use App\Models\LinkCheck;
use Illuminate\Support\Facades\Http;

class LinkHealthService
{
    /**
     * Check the health of an external link.
     *
     * Status rules (as defined in the project proposal):
     *
     *  active           - the source still resolves successfully
     *  expired_archived - the source no longer resolves, BUT an archived
     *                     snapshot exists, so the evidence is safe
     *  broken           - the source no longer resolves and no snapshot
     *                     exists: a genuine audit risk
     *  unknown          - the check could not be completed
     */
    public function check(ExternalLink $externalLink): LinkCheck
    {
        $start = microtime(true);

        $httpStatus = null;
        $errorMessage = null;
        $reachable = false;

        try {
            $response = Http::timeout(15)
                ->connectTimeout(10)
                ->withHeaders([
                    'User-Agent' => config('training-check.archive.user_agent'),
                ])
                ->head($externalLink->url);

            $httpStatus = $response->status();

            /*
             * Several hosts reject HEAD. Fall back to a ranged GET so the
             * whole document is not downloaded by the monitor.
             */
            if (in_array($httpStatus, [405, 501, 403], true)) {
                $response = Http::timeout(15)
                    ->connectTimeout(10)
                    ->withHeaders([
                        'User-Agent' => config('training-check.archive.user_agent'),
                        'Range' => 'bytes=0-2048',
                    ])
                    ->get($externalLink->url);

                $httpStatus = $response->status();
            }

            $reachable = $httpStatus >= 200 && $httpStatus < 400;
        } catch (\Throwable $exception) {
            $errorMessage = \Illuminate\Support\Str::limit($exception->getMessage(), 1000);
        }

        $hasArchive = $externalLink->archives()
            ->where('status', 'captured')
            ->exists();

        $expiredByDate = $externalLink->expires_at !== null
            && $externalLink->expires_at->isPast();

        if ($reachable && ! $expiredByDate) {
            $status = 'active';
        } elseif ($hasArchive) {
            $status = 'expired_archived';
        } elseif ($errorMessage !== null) {
            $status = 'broken';
        } elseif (! $reachable) {
            $status = 'broken';
        } else {
            $status = 'unknown';
        }

        $responseTime = (int) round((microtime(true) - $start) * 1000);

        $linkCheck = LinkCheck::create([
            'external_link_id' => $externalLink->id,
            'status' => $status,
            'http_status' => $httpStatus,
            'response_time' => $responseTime,
            'error_message' => $errorMessage,
            'checked_at' => now(),
        ]);

        $previousStatus = $externalLink->status;

        /*
         * saveQuietly() keeps the hourly monitor from flooding the version
         * history; only real status transitions are written to the trail.
         */
        $externalLink->forceFill([
            'status' => $status,
            'http_status' => $httpStatus,
            'response_time' => $responseTime,
            'last_checked_at' => now(),
            'error_message' => $errorMessage,
            'archived_at' => $hasArchive
                ? ($externalLink->archived_at ?? now())
                : $externalLink->archived_at,
        ])->saveQuietly();

        if ($previousStatus !== $status) {
            app(VersionHistoryService::class)->record(
                $externalLink,
                \App\Models\RecordVersion::EVENT_UPDATED,
                ['status' => ['from' => $previousStatus, 'to' => $status]],
                'Automatic link health check'
            );
        }

        return $linkCheck;
    }
}
