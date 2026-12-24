<?php

namespace App\Services;

use App\Models\ExternalLink;
use App\Models\LinkArchive;
use App\Models\RecordVersion;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Captures a permanent, organisation-owned copy of the content behind an
 * external training evidence link.
 *
 * This is the mechanism that prevents link rot: the audit copy is written
 * to private storage the moment the link is registered, so the evidence
 * remains retrievable after the original URL expires.
 */
class LinkArchiveService
{
    public function __construct(
        protected VersionHistoryService $versions
    ) {
    }

    /**
     * Archive the current content of an external link.
     */
    public function archive(
        ExternalLink $link,
        ?User $actor = null,
        string $trigger = 'auto'
    ): LinkArchive {
        $config = config('training-check.archive');

        $capturedAt = now();
        $body = null;
        $httpStatus = null;
        $finalUrl = $link->url;
        $contentType = null;
        $error = null;
        $truncated = false;

        try {
            // Google Sheets must be exported as CSV rather than fetched
            // as a normal interactive browser page.
            $requestUrl = $this->googleSheetsExportUrl($link->url)
                ?? $link->url;

            $response = Http::withOptions([
                'allow_redirects' => [
                    'max' => 5,
                    'strict' => false,
                    'protocols' => ['http', 'https'],
                ],
            ])
                ->withHeaders([
                    'User-Agent' => $config['user_agent'],
                    'Accept' => 'text/csv,text/html,application/xhtml+xml,application/pdf,*/*;q=0.8',
                ])
                ->timeout($config['timeout'])
                ->connectTimeout($config['connect_timeout'])
                ->get($requestUrl);

            $httpStatus = $response->status();
            $finalUrl = $this->resolveFinalUrl($response, $link->url);
            $contentType = $this->normalizeContentType($response->header('Content-Type'));

            if ($httpStatus >= 200 && $httpStatus < 300) {
                $body = $response->body();

                if (strlen($body) > $config['max_bytes']) {
                    $body = substr($body, 0, $config['max_bytes']);
                    $truncated = true;
                }
            } else {
                $error = "Source returned HTTP {$httpStatus}.";
            }
        } catch (\Throwable $exception) {
            $error = Str::limit($exception->getMessage(), 900);
        }

        /*
         * Do not archive an authentication wall: storing a provider login
         * page would give a false sense of evidence preservation.
         */
        if ($body !== null && $this->looksLikeLoginWall($contentType, $body, $finalUrl)) {
            $error = 'Authentication wall detected: the source returned a sign-in page instead of the evidence.';
            $body = null;
        }

        $version = ((int) $link->archives()->max('version')) + 1;

        /*
         * A failed capture is still recorded so the audit trail shows the
         * system attempted to preserve the evidence.
         */
        if ($body === null) {
            $archive = $link->archives()->create([
                'version' => $version,
                'status' => 'failed',
                'http_status' => $httpStatus,
                'final_url' => $finalUrl,
                'content_type' => $contentType,
                'error_message' => $error ?? 'Archive capture failed.',
                'captured_at' => $capturedAt,
                'captured_by' => $actor?->id,
                'trigger' => $trigger,
                'is_current' => false,
            ]);

            $this->versions->record(
                $link,
                RecordVersion::EVENT_ARCHIVED,
                ['archive_status' => ['from' => 'none', 'to' => 'failed']],
                'Archive capture failed: ' . Str::limit((string) $archive->error_message, 180)
            );

            return $archive;
        }

        $extension = $this->extensionFor($contentType, $finalUrl);

        $path = sprintf(
            'external-evidence/%d/%d/%s',
            $link->training_id,
            $link->id,
            sprintf('snapshot-%s-v%d.%s', $capturedAt->format('Ymd-His'), $version, $extension)
        );

        Storage::disk($config['disk'])->put($path, $body);

        /*
         * Only the newest successful snapshot stays "current"; older
         * snapshots are retained for the version history.
         */
        $link->archives()->where('is_current', true)->update(['is_current' => false]);

        $archive = $link->archives()->create([
            'version' => $version,
            'status' => 'captured',
            'http_status' => $httpStatus,
            'final_url' => $finalUrl,
            'content_type' => $contentType,
            'file_path' => $path,
            'file_name' => $this->buildFileName($link, $capturedAt, $version, $extension),
            'file_size' => strlen($body),
            'checksum' => hash('sha256', $body),
            'text_excerpt' => $this->buildTextExcerpt($body, $contentType),
            'is_truncated' => $truncated,
            'is_current' => true,
            'captured_at' => $capturedAt,
            'captured_by' => $actor?->id,
            'trigger' => $trigger,
        ]);

        /*
         * The link now has a stored audit copy. Reflect that on the link
         * record without touching the live health status.
         */
        $link->forceFill([
            'archived_at' => $link->archived_at ?? now(),
        ])->saveQuietly();

        $this->versions->record(
            $link,
            RecordVersion::EVENT_ARCHIVED,
            ['archive_version' => ['from' => $version - 1, 'to' => $version]],
            'Evidence snapshot captured (v' . $version . ')'
        );

        return $archive;
    }

    /**
     * Latest successful snapshot for a link.
     */
    public function currentArchive(ExternalLink $link): ?LinkArchive
    {
        return $link->archives()
            ->where('status', 'captured')
            ->orderByDesc('version')
            ->first();
    }

    /**
     * Convert a standard Google Sheets URL into its CSV export URL.
     * Returns null for other URLs so their existing capture behaviour
     * remains unchanged.
     */
    protected function googleSheetsExportUrl(string $url): ?string
    {
        $parts = parse_url($url);

        if (! $parts || Str::lower($parts['host'] ?? '') !== 'docs.google.com') {
            return null;
        }

        $path = $parts['path'] ?? '';

        if (! preg_match('#^/spreadsheets/d/([a-zA-Z0-9_-]+)(?:/|$)#', $path, $matches)) {
            return null;
        }

        parse_str($parts['query'] ?? '', $originalQuery);

        $gid = (string) ($originalQuery['gid'] ?? '0');

        if (! ctype_digit($gid)) {
            $gid = '0';
        }

        $exportQuery = [
            'format' => 'csv',
            'gid' => $gid,
        ];

        // Retain Google's resource key when the original link has one.
        if (! empty($originalQuery['resourcekey'])) {
            $exportQuery['resourcekey'] = $originalQuery['resourcekey'];
        }

        return 'https://docs.google.com/spreadsheets/d/'
            . $matches[1]
            . '/export?'
            . http_build_query($exportQuery);
    }

    protected function resolveFinalUrl($response, string $fallback): string
    {
        $history = $response->header('X-Guzzle-Redirect-History');

        if ($history) {
            $urls = array_filter(array_map('trim', explode(',', $history)));

            if ($urls !== []) {
                return (string) end($urls);
            }
        }

        $effective = $response->effectiveUri();

        return $effective ? (string) $effective : $fallback;
    }

    protected function normalizeContentType(?string $contentType): string
    {
        if (! $contentType) {
            return 'application/octet-stream';
        }

        return Str::lower(trim(explode(';', $contentType)[0]));
    }

    protected function extensionFor(string $contentType, string $url): string
    {
        $map = [
            'text/html' => 'html',
            'application/xhtml+xml' => 'html',
            'application/pdf' => 'pdf',
            'text/plain' => 'txt',
            'text/csv' => 'csv',
            'application/json' => 'json',
            'application/xml' => 'xml',
            'text/xml' => 'xml',
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/zip' => 'zip',
            'video/mp4' => 'mp4',
        ];

        if (isset($map[$contentType])) {
            return $map[$contentType];
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $extension = Str::lower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, ['html', 'pdf', 'txt', 'csv', 'json', 'xml', 'png', 'jpg', 'jpeg', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'mp4'], true)) {
            return $extension === 'jpeg' ? 'jpg' : $extension;
        }

        return 'html';
    }

    protected function buildFileName(ExternalLink $link, $timestamp, int $version, string $extension): string
    {
        $slug = Str::slug($link->title) ?: 'evidence';

        return sprintf('%s-%s-v%d.%s', Str::limit($slug, 60, ''), $timestamp->format('Ymd-His'), $version, $extension);
    }

    protected function buildTextExcerpt(string $body, string $contentType): ?string
    {
        $isHtml = str_contains($contentType, 'html');

        if (! $isHtml && ! str_starts_with($contentType, 'text/')) {
            return null;
        }

        $text = $isHtml ? $this->htmlToText($body) : $body;

        return Str::limit(trim($text), (int) config('training-check.archive.max_excerpt'));
    }

    protected function htmlToText(string $html): string
    {
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', ' ', $html) ?? $html;
        $html = preg_replace('#<style\b[^>]*>.*?</style>#is', ' ', $html) ?? $html;
        $html = preg_replace('#<!--.*?-->#s', ' ', $html) ?? $html;

        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }

    protected function looksLikeLoginWall(?string $contentType, string $body, string $finalUrl): bool
    {
        if (! $contentType || ! str_contains($contentType, 'html')) {
            return false;
        }

        $host = Str::lower(parse_url($finalUrl, PHP_URL_HOST) ?: '');
        $sample = Str::lower(Str::limit(strip_tags($body), 6000));

        $loginHosts = ['accounts.google.com', 'login.microsoftonline.com', 'login.live.com'];
        foreach ($loginHosts as $loginHost) {
            if ($host !== '' && str_contains($host, $loginHost)) {
                return true;
            }
        }

        return str_contains($sample, 'sign in to continue')
            || str_contains($sample, 'you need permission')
            || str_contains($sample, 'request access');
    }
}
