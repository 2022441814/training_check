<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Calendar Integration
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Publish the training schedule to any calendar app with the private subscription feed below &mdash;
                    it needs no extra setup. Direct Google Calendar / Outlook connection is optional and only
                    appears once this server has been registered as an OAuth application.
                </p>
            </div>

            <form method="POST" action="{{ route('calendar.sync-all') }}">
                @csrf
                <button type="submit"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-500">
                    Sync all upcoming trainings
                </button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
            @endif

            {{-- Provider connections --}}
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($providers as $key => $provider)
                    @php($integration = $integrations->firstWhere('provider', $key))
                    <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $provider['label'] }}</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    @if ($integration)
                                        Connected as {{ $integration->account_email ?? 'linked account' }}
                                    @elseif ($provider['configured'])
                                        Not connected
                                    @else
                                        Direct connection is off: no OAuth app credentials on this server
                                    @endif
                                </p>
                            </div>

                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium
                                {{ $integration ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $integration ? 'Connected' : 'Not connected' }}
                            </span>
                        </div>

                        @if ($integration?->last_error)
                            <p class="mt-3 text-xs text-red-600 break-words">
                                Last error: {{ $integration->last_error }}
                            </p>
                        @endif

                        <div class="mt-4 flex items-center gap-2">
                            @if ($integration)
                                <form method="POST" action="{{ route('calendar.integrations.destroy', $integration) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-3 py-2 bg-white border border-gray-300 text-gray-700 text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-50">
                                        Disconnect
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('calendar.connect', ['provider' => $key]) }}"
                                    class="px-3 py-2 {{ $provider['configured'] ? 'bg-gray-900 text-white hover:bg-gray-800' : 'bg-gray-200 text-gray-500 cursor-not-allowed pointer-events-none' }} text-xs font-semibold uppercase tracking-widest rounded-md">
                                    Connect
                                </a>
                            @endif

                            @if (! $provider['configured'])
                                <span class="text-[11px] text-gray-400">
                                    Optional: register an OAuth app and set
                                    {{ $key === 'google' ? 'GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET' : 'MICROSOFT_CLIENT_ID / MICROSOFT_CLIENT_SECRET' }}
                                    in .env. The subscription feed below works without it.
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- ICS subscription --}}
            <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-semibold text-gray-900">Subscribe from any calendar app</h3>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium bg-emerald-50 text-emerald-700">
                                Active
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">
                            This integration is live: add the private URL in Google Calendar (&ldquo;From URL&rdquo;),
                            Outlook (&ldquo;Subscribe from web&rdquo;) or Apple Calendar (&ldquo;New Calendar Subscription&rdquo;).
                            Regenerate it any time to revoke access.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('calendar.feed.regenerate') }}">
                        @csrf
                        <button type="submit"
                            class="px-3 py-2 bg-white border border-gray-300 text-gray-700 text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-50">
                            Regenerate
                        </button>
                    </form>
                </div>

                <div class="mt-4 flex items-center gap-2">
                    <input id="feed-url" type="text" readonly value="{{ $feedUrl }}"
                        class="flex-1 text-sm font-mono border-gray-300 rounded-md shadow-sm bg-gray-50 text-gray-700">
                    <button type="button" onclick="copyFeed()"
                        class="px-3 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-500">
                        Copy
                    </button>
                </div>
                <p class="mt-2 text-[11px] text-gray-400">
                    The feed stays public-readable only through this secret token, so no login is needed in the calendar app.
                    It publishes trainings from 6 months ago to 12 months ahead.
                </p>
            </div>

            {{-- Recent sync activity --}}
            <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-900">Recent calendar events</h3>
                    <p class="text-xs text-gray-500">Latest synchronisation results.</p>
                </div>

                <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-left text-[11px] uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Training</th>
                            <th class="px-5 py-3">Provider</th>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Last synced</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($events as $event)
                            <tr>
                                <td class="px-5 py-3 text-gray-800">{{ $event->training?->title ?? $event->title }}</td>
                                <td class="px-5 py-3 text-gray-600">{{ ucfirst((string) $event->provider) }}</td>
                                <td class="px-5 py-3 text-gray-600">{{ $event->event_date?->format('d M Y') }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium
                                        {{ $event->status === 'synced' ? 'bg-emerald-50 text-emerald-700' : ($event->status === 'failed' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">
                                        {{ ucfirst($event->status) }}
                                    </span>
                                    @if ($event->sync_error)
                                        <div class="text-[11px] text-red-600 mt-1">{{ \Illuminate\Support\Str::limit($event->sync_error, 80) }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-gray-500">{{ $event->synced_at?->format('d M Y, H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                    No calendar events yet. Open a training and choose &ldquo;Add to calendar&rdquo;.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function copyFeed() {
            const input = document.getElementById('feed-url');
            input.select();
            input.setSelectionRange(0, 99999);

            if (navigator.clipboard) {
                navigator.clipboard.writeText(input.value);
            } else {
                document.execCommand('copy');
            }

            const button = event.target;
            const label = button.textContent;
            button.textContent = 'Copied';
            setTimeout(() => button.textContent = label, 1500);
        }
    </script>
</x-app-layout>
