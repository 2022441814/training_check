<?php

namespace App\Http\Controllers;

use App\Models\CalendarIntegration;
use App\Models\Training;
use App\Services\CalendarSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CalendarIntegrationController extends Controller
{
    public function __construct(protected CalendarSyncService $calendar)
    {
    }

    /**
     * Calendar settings: connected accounts plus the ICS subscription URL.
     */
    public function index(Request $request)
    {
        $integrations = CalendarIntegration::query()
            ->where('user_id', auth()->id())
            ->orderBy('provider')
            ->get();

        $providers = [
            'google' => [
                'label' => 'Google Calendar',
                'configured' => filled(config('training-check.calendar.google.client_id'))
                    && filled(config('training-check.calendar.google.client_secret')),
            ],
            'outlook' => [
                'label' => 'Microsoft Outlook',
                'configured' => filled(config('training-check.calendar.outlook.client_id'))
                    && filled(config('training-check.calendar.outlook.client_secret')),
            ],
        ];

        $feedUrl = route('calendar.feed', ['token' => auth()->user()->calendarFeedToken()]);

        $events = \App\Models\CalendarEvent::query()
            ->with('training')
            ->whereIn('provider', ['google', 'outlook', 'internal'])
            ->latest('synced_at')
            ->take(10)
            ->get();

        return view('calendar.settings', compact('integrations', 'providers', 'feedUrl', 'events'));
    }

    /**
     * Step 1 of the OAuth flow.
     */
    public function redirect(Request $request, string $provider)
    {
        abort_unless(in_array($provider, ['google', 'outlook'], true), 404);

        $config = config("training-check.calendar.{$provider}");

        if (blank($config['client_id']) || blank($config['client_secret'])) {
            return back()->with(
                'error',
                ucfirst($provider) . ' direct sync is optional and not set up on this server: '
                    . 'register an OAuth application and add its client ID and secret to .env. '
                    . 'The private subscription feed below works without any credentials.'
            );
        }

        $state = Str::random(40);
        $request->session()->put('calendar_oauth_state', $state);
        $request->session()->put('calendar_oauth_provider', $provider);

        $redirectUri = $config['redirect'] ?: route('calendar.callback', ['provider' => $provider]);

        if ($provider === 'google') {
            $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
                'client_id' => $config['client_id'],
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'scope' => implode(' ', $config['scopes']),
                'access_type' => 'offline',
                'prompt' => 'consent',
                'state' => $state,
            ]);
        } else {
            $tenant = $config['tenant'] ?? 'common';

            $url = "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/authorize?" . http_build_query([
                'client_id' => $config['client_id'],
                'response_type' => 'code',
                'redirect_uri' => $redirectUri,
                'response_mode' => 'query',
                'scope' => implode(' ', $config['scopes']),
                'state' => $state,
            ]);
        }

        return redirect()->away($url);
    }

    /**
     * Step 2 of the OAuth flow.
     */
    public function callback(Request $request, string $provider)
    {
        abort_unless(in_array($provider, ['google', 'outlook'], true), 404);

        if ($request->filled('error')) {
            return redirect()
                ->route('calendar.settings')
                ->with('error', 'Authorisation was cancelled: ' . $request->input('error'));
        }

        $expectedState = $request->session()->pull('calendar_oauth_state');
        $state = $request->input('state');

        if (! $expectedState || ! hash_equals($expectedState, (string) $state)) {
            return redirect()
                ->route('calendar.settings')
                ->with('error', 'The authorisation request could not be verified (state mismatch).');
        }

        $config = config("training-check.calendar.{$provider}");
        $redirectUri = $config['redirect'] ?: route('calendar.callback', ['provider' => $provider]);

        try {
            if ($provider === 'google') {
                $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                    'code' => $request->input('code'),
                    'client_id' => $config['client_id'],
                    'client_secret' => $config['client_secret'],
                    'redirect_uri' => $redirectUri,
                    'grant_type' => 'authorization_code',
                ]);
            } else {
                $tenant = $config['tenant'] ?? 'common';

                $tokenResponse = Http::asForm()->post(
                    "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token",
                    [
                        'code' => $request->input('code'),
                        'client_id' => $config['client_id'],
                        'client_secret' => $config['client_secret'],
                        'redirect_uri' => $redirectUri,
                        'grant_type' => 'authorization_code',
                        'scope' => implode(' ', $config['scopes']),
                    ]
                );
            }

            if (! $tokenResponse->successful()) {
                throw new \RuntimeException('Token exchange failed with HTTP ' . $tokenResponse->status());
            }

            $accessToken = $tokenResponse->json('access_token');
            $accountEmail = $this->resolveAccountEmail($provider, $accessToken);

            CalendarIntegration::updateOrCreate(
                [
                    'user_id' => auth()->id(),
                    'provider' => $provider,
                ],
                [
                    'calendar_id' => $provider === 'google' ? 'primary' : null,
                    'calendar_name' => $provider === 'google' ? 'Primary calendar' : 'Outlook calendar',
                    'access_token' => $accessToken,
                    'refresh_token' => $tokenResponse->json('refresh_token'),
                    'token_expires_at' => now()->addSeconds((int) ($tokenResponse->json('expires_in') ?? 3600)),
                    'scopes' => json_encode($config['scopes']),
                    'account_email' => $accountEmail,
                    'is_active' => true,
                    'last_error' => null,
                    'last_error_at' => null,
                ]
            );

            return redirect()
                ->route('calendar.settings')
                ->with('success', 'Calendar account connected successfully.');
        } catch (\Throwable $exception) {
            return redirect()
                ->route('calendar.settings')
                ->with('error', 'Could not connect the calendar account: ' . $exception->getMessage());
        }
    }

    public function destroy(CalendarIntegration $integration)
    {
        abort_unless((int) $integration->user_id === (int) auth()->id(), 403);

        $integration->delete();

        return redirect()
            ->route('calendar.settings')
            ->with('success', 'Calendar account disconnected.');
    }

    /**
     * Regenerate the secret ICS feed token.
     */
    public function regenerateFeedToken()
    {
        auth()->user()->forceFill([
            'calendar_feed_token' => Str::random(48),
        ])->saveQuietly();

        return redirect()
            ->route('calendar.settings')
            ->with('success', 'A new calendar subscription URL has been generated.');
    }

    /**
     * Push every upcoming training to the user's connected calendars.
     */
    public function syncAll()
    {
        $integrations = CalendarIntegration::query()
            ->where('user_id', auth()->id())
            ->where('is_active', true)
            ->get();

        $trainings = Training::query()
            ->visibleTo(auth()->user())
            ->whereDate('training_date', '>=', now()->subMonth()->toDateString())
            ->orderBy('training_date')
            ->get();

        $synced = 0;
        $failed = 0;

        foreach ($trainings as $training) {
            if ($integrations->isEmpty()) {
                $this->calendar->sync($training);
                $synced++;

                continue;
            }

            foreach ($integrations as $integration) {
                $event = $this->calendar->sync($training, $integration);

                $event->status === 'synced' ? $synced++ : $failed++;
            }
        }

        $message = sprintf('%d event(s) synchronised', $synced);

        if ($failed > 0) {
            $message .= sprintf(', %d failed', $failed);
        }

        return redirect()
            ->route('calendar.settings')
            ->with($failed > 0 ? 'error' : 'success', $message . '.');
    }

    protected function resolveAccountEmail(string $provider, ?string $accessToken): ?string
    {
        try {
            $response = $provider === 'google'
                ? Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v3/userinfo')
                : Http::withToken($accessToken)->get('https://graph.microsoft.com/v1.0/me');

            if (! $response->successful()) {
                return null;
            }

            return $response->json('email')
                ?? $response->json('mail')
                ?? $response->json('userPrincipalName');
        } catch (\Throwable $exception) {
            return null;
        }
    }
}
