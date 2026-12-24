<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Gmail Integration
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Connect your own Gmail account to TrainingCheck. Your connection is private to your login.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Your Gmail account</h3>

                        @if ($integration && $integration->is_active)
                            <p class="text-sm text-gray-600 mt-2">
                                Connected account:
                                <span class="font-medium text-gray-900">{{ $integration->account_email }}</span>
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                Connected to your TrainingCheck login.
                            </p>
                        @else
                            <p class="text-sm text-gray-600 mt-2">
                                No Gmail account is currently connected.
                            </p>
                        @endif
                    </div>

                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium
                        {{ $integration && $integration->is_active
                            ? 'bg-emerald-50 text-emerald-700'
                            : 'bg-gray-100 text-gray-600' }}">
                        {{ $integration && $integration->is_active ? 'Connected' : 'Not connected' }}
                    </span>
                </div>

                <div class="mt-6 border-t border-gray-100 pt-5">
                    @if ($integration && $integration->is_active)
                        <form method="POST" action="{{ route('gmail.disconnect') }}"
                              onsubmit="return confirm('Disconnect your Gmail account from TrainingCheck?');">
                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-white border border-red-300 text-red-700 text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-red-50">
                                Disconnect Gmail
                            </button>
                        </form>
                    @elseif ($configured)
                        <a href="{{ route('gmail.connect') }}"
                           class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-500">
                            Connect Gmail
                        </a>
                    @else
                        <p class="text-sm text-amber-700">
                            Gmail OAuth credentials are not configured on this server.
                            Please configure the Google client ID and secret first.
                        </p>
                    @endif
                </div>
            </div>

            <div class="bg-blue-50 border border-blue-100 rounded-xl p-5">
                <h3 class="text-sm font-semibold text-blue-900">What this connection will enable</h3>
                <ul class="mt-2 list-disc list-inside text-sm text-blue-800 space-y-1">
                    <li>Send training invitations and reminders from your Gmail account.</li>
                    <li>View and search your own Gmail inbox.</li>
                    <li>Read messages and manage read/unread and archive status.</li>
                </ul>
                <p class="mt-3 text-xs text-blue-700">
                    Inbox and sending features will be enabled in a later implementation step.
                </p>
            </div>

            <p class="text-xs text-gray-500">
                TrainingCheck stores OAuth tokens securely. Disconnecting removes this account's
                saved integration from TrainingCheck.
            </p>
        </div>
    </div>
</x-app-layout>
