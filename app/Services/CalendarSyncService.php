<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\CalendarIntegration;
use App\Models\Training;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Pushes training schedules to Google Calendar or Microsoft Outlook.
 *
 * Tokens are stored per user in calendar_integrations. When no external
 * account is connected the training is written to the internal calendar
 * and is still published through the ICS subscription feed.
 */
class CalendarSyncService
{
    /**
     * Synchronise a training to one integration (or the internal calendar).
     */
    public function sync(Training $training, ?CalendarIntegration $integration = null): CalendarEvent
    {
        $provider = $integration?->provider ?? 'internal';

        $event = CalendarEvent::query()
            ->where('training_id', $training->id)
            ->where('provider', $provider)
            ->when(
                $integration,
                fn ($q) => $q->where('calendar_integration_id', $integration->id),
                fn ($q) => $q->whereNull('calendar_integration_id')
            )
            ->first() ?? new CalendarEvent([
                'training_id' => $training->id,
                'provider' => $provider,
                'calendar_integration_id' => $integration?->id,
            ]);

        $event->fill([
            'title' => $training->title,
            'description' => $this->buildDescription($training),
            'event_date' => $training->training_date,
            'start_time' => $training->start_time,
            'end_time' => $training->end_time,
            'location' => $training->location,
        ]);

        if ($provider === 'internal' || ! $integration) {
            $event->fill([
                'status' => 'synced',
                'synced_at' => now(),
                'sync_error' => null,
            ])->save();

            return $event;
        }

        try {
            if (! $this->ensureFreshToken($integration)) {
                throw new \RuntimeException(
                    'The calendar connection has expired. Please reconnect the account.'
                );
            }

            $payload = $provider === 'google'
                ? $this->googlePayload($training)
                : $this->outlookPayload($training);

            $response = $provider === 'google'
                ? $this->pushGoogle($integration, $event, $payload)
                : $this->pushOutlook($integration, $event, $payload);

            if (! $response->successful()) {
                throw new \RuntimeException(
                    'Provider returned HTTP ' . $response->status() . ': ' . Str::limit($response->body(), 300)
                );
            }

            $externalId = $response->json('id');

            $event->fill([
                'external_event_id' => $externalId ?? $event->external_event_id,
                'status' => 'synced',
                'synced_at' => now(),
                'sync_error' => null,
            ])->save();

            $integration->forceFill([
                'last_synced_at' => now(),
                'last_error' => null,
                'last_error_at' => null,
            ])->saveQuietly();
        } catch (\Throwable $exception) {
            $event->fill([
                'status' => 'failed',
                'sync_error' => Str::limit($exception->getMessage(), 500),
            ])->save();

            $integration->forceFill([
                'last_error' => Str::limit($exception->getMessage(), 500),
                'last_error_at' => now(),
            ])->saveQuietly();
        }

        return $event;
    }

    /**
     * Refresh the access token if it is missing or about to expire.
     */
    public function ensureFreshToken(CalendarIntegration $integration): bool
    {
        if (
            $integration->access_token
            && $integration->token_expires_at
            && $integration->token_expires_at->isAfter(now()->addMinutes(2))
        ) {
            return true;
        }

        if (! $integration->refresh_token) {
            return $integration->access_token !== null
                && ($integration->token_expires_at === null || $integration->token_expires_at->isFuture());
        }

        $provider = $integration->provider;
        $config = config("training-check.calendar.{$provider}");

        try {
            if ($provider === 'google') {
                $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $config['client_id'],
                    'client_secret' => $config['client_secret'],
                    'refresh_token' => $integration->refresh_token,
                    'grant_type' => 'refresh_token',
                ]);
            } else {
                $tenant = $config['tenant'] ?? 'common';

                $response = Http::asForm()->post(
                    "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token",
                    [
                        'client_id' => $config['client_id'],
                        'client_secret' => $config['client_secret'],
                        'refresh_token' => $integration->refresh_token,
                        'grant_type' => 'refresh_token',
                        'scope' => implode(' ', $config['scopes']),
                    ]
                );
            }

            if (! $response->successful()) {
                return false;
            }

            $integration->forceFill([
                'access_token' => $response->json('access_token') ?? $integration->access_token,
                'refresh_token' => $response->json('refresh_token') ?? $integration->refresh_token,
                'token_expires_at' => now()->addSeconds((int) ($response->json('expires_in') ?? 3600)),
            ])->save();

            return true;
        } catch (\Throwable $exception) {
            $integration->forceFill([
                'last_error' => Str::limit($exception->getMessage(), 500),
                'last_error_at' => now(),
            ])->saveQuietly();

            return false;
        }
    }

    protected function pushGoogle(CalendarIntegration $integration, CalendarEvent $event, array $payload)
    {
        $calendarId = $integration->calendar_id ?: 'primary';
        $base = 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($calendarId) . '/events';

        $client = Http::withToken($integration->access_token)->acceptJson();

        if ($event->external_event_id) {
            return $client->patch($base . '/' . rawurlencode($event->external_event_id), $payload);
        }

        return $client->post($base, $payload);
    }

    protected function pushOutlook(CalendarIntegration $integration, CalendarEvent $event, array $payload)
    {
        $client = Http::withToken($integration->access_token)
            ->acceptJson()
            ->withHeaders(['Prefer' => 'outlook.timezone="UTC"']);

        if ($event->external_event_id) {
            return $client->patch(
                'https://graph.microsoft.com/v1.0/me/events/' . rawurlencode($event->external_event_id),
                $payload
            );
        }

        return $client->post('https://graph.microsoft.com/v1.0/me/events', $payload);
    }

    protected function googlePayload(Training $training): array
    {
        [$start, $end] = $this->window($training);

        return [
            'summary' => $training->title,
            'description' => $this->buildDescription($training),
            'location' => $training->location,
            'start' => ['dateTime' => $start->toRfc3339String(), 'timeZone' => config('app.timezone')],
            'end' => ['dateTime' => $end->toRfc3339String(), 'timeZone' => config('app.timezone')],
            'extendedProperties' => [
                'private' => [
                    'training_check_reference' => (string) $training->reference_code,
                ],
            ],
        ];
    }

    protected function outlookPayload(Training $training): array
    {
        [$start, $end] = $this->window($training);

        return [
            'subject' => $training->title,
            'body' => [
                'contentType' => 'text',
                'content' => $this->buildDescription($training),
            ],
            'start' => ['dateTime' => $start->toIso8601String(), 'timeZone' => 'UTC'],
            'end' => ['dateTime' => $end->toRfc3339String(), 'timeZone' => 'UTC'],
            'location' => ['displayName' => $training->location],
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function window(Training $training): array
    {
        $date = $training->training_date?->toDateString() ?? now()->toDateString();
        $startTime = $training->start_time ?: '09:00:00';
        $endTime = $training->end_time ?: '10:00:00';

        $start = Carbon::parse($date . ' ' . $startTime);

        if ($start->lessThanOrEqualTo(Carbon::now())) {
            $start = Carbon::parse($date . ' ' . $startTime, config('app.timezone'));
        }

        $end = Carbon::parse($date . ' ' . $endTime);

        if ($end->lessThanOrEqualTo($start)) {
            $end = $start->copy()->addHour();
        }

        return [$start->copy()->utc(), $end->copy()->utc()];
    }

    protected function buildDescription(Training $training): string
    {
        return trim(sprintf(
            "%s\nReference: %s\nTrainer: %s\nLocation: %s\n\nManaged by Training Check.",
            (string) $training->description,
            (string) $training->reference_code,
            (string) ($training->trainer ?? '-'),
            (string) ($training->location ?? '-')
        ));
    }
}
