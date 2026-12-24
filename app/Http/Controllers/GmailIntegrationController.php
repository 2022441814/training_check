<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GmailIntegrationController extends Controller
{
    public function index(Request $request)
    {
        $integration = $request->user()->gmailIntegration;

        $configured = filled(config('training-check.gmail.client_id'))
            && filled(config('training-check.gmail.client_secret'));

        return view('gmail.settings', compact('integration', 'configured'));
    }

    public function redirect(Request $request)
    {
        $clientId = config('training-check.gmail.client_id');
        $clientSecret = config('training-check.gmail.client_secret');

        if (blank($clientId) || blank($clientSecret)) {
            return redirect()->route('gmail.settings')
                ->with('error', 'Gmail OAuth credentials are not configured.');
        }

        $state = Str::random(64);
        $request->session()->put('gmail_oauth_state', $state);

        $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => config('training-check.gmail.redirect'),
            'response_type' => 'code',
            'scope' => implode(' ', config('training-check.gmail.scopes', [])),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);

        return redirect()->away($url);
    }

    public function callback(Request $request)
    {
        $expectedState = $request->session()->pull('gmail_oauth_state');
        $state = (string) $request->input('state');

        if (! $expectedState || ! hash_equals($expectedState, $state)) {
            return redirect()->route('gmail.settings')
                ->with('error', 'Gmail authorisation could not be verified. Please try connecting again.');
        }

        if ($request->filled('error')) {
            return redirect()->route('gmail.settings')
                ->with('error', 'Gmail authorisation was cancelled.');
        }

        if (! $request->filled('code')) {
            return redirect()->route('gmail.settings')
                ->with('error', 'Google did not return an authorisation code. Please try again.');
        }

        try {
            $tokenResponse = Http::asForm()
                ->timeout(20)
                ->post('https://oauth2.googleapis.com/token', [
                    'code' => $request->input('code'),
                    'client_id' => config('training-check.gmail.client_id'),
                    'client_secret' => config('training-check.gmail.client_secret'),
                    'redirect_uri' => config('training-check.gmail.redirect'),
                    'grant_type' => 'authorization_code',
                ]);

            if (! $tokenResponse->successful() || ! $tokenResponse->json('access_token')) {
                throw new \RuntimeException('Google token exchange failed.');
            }

            $accessToken = $tokenResponse->json('access_token');

            $profileResponse = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(20)
                ->get('https://gmail.googleapis.com/gmail/v1/users/me/profile');

            $accountEmail = $profileResponse->json('emailAddress');

            if (! $profileResponse->successful() || blank($accountEmail)) {
                throw new \RuntimeException('Could not retrieve the Gmail account profile.');
            }

            $user = $request->user();
            $existing = $user->gmailIntegration;

            // Google may omit a refresh token when the account has previously
            // granted access. Preserve the existing one in that situation.
            $refreshToken = $tokenResponse->json('refresh_token')
                ?: $existing?->refresh_token;

            $user->gmailIntegration()->updateOrCreate([], [
                'account_email' => $accountEmail,
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'token_expires_at' => now()->addSeconds(
                    (int) ($tokenResponse->json('expires_in') ?? 3600)
                ),
                'scopes' => json_encode(config('training-check.gmail.scopes', [])),
                'is_active' => true,
                'last_error' => null,
                'last_error_at' => null,
            ]);

            $message = $refreshToken
                ? "Gmail connected successfully as {$accountEmail}."
                : "Gmail connected as {$accountEmail}, but Google did not provide a refresh token. Disconnect and reconnect if access expires.";

            return redirect()->route('gmail.settings')->with('success', $message);
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('gmail.settings')
                ->with('error', 'Gmail connection failed. Check the Google OAuth configuration and try again.');
        }
    }

    public function disconnect(Request $request)
    {
        // The relationship ensures only the signed-in user's integration is deleted.
        $request->user()->gmailIntegration()->delete();

        return redirect()->route('gmail.settings')
            ->with('success', 'Your Gmail account has been disconnected.');
    }
}
