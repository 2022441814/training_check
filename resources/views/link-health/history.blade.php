<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Link Health History
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Historical health checks for this external link
                </p>
            </div>

            <a
                href="{{ route('link-health.index') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
            >
                Back to Link Health
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Link Information --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">

                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">

                        <div>
                            <p class="text-sm font-medium text-gray-500">
                                External Link
                            </p>

                            <h3 class="text-2xl font-bold text-gray-900 mt-1">
                                {{ $externalLink->title }}
                            </h3>

                            @if($externalLink->training)
                                <p class="text-sm text-gray-500 mt-2">
                                    Training:
                                    <span class="font-medium text-gray-700">
                                        {{ $externalLink->training->title }}
                                    </span>
                                </p>
                            @endif

                            <div class="mt-4">
                                <a
                                    href="{{ $externalLink->url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-sm text-indigo-600 hover:text-indigo-800 break-all"
                                >
                                    {{ $externalLink->url }}
                                </a>
                            </div>
                        </div>

                        {{-- Current Status --}}
                        <div class="min-w-[220px]">
                            <p class="text-sm font-medium text-gray-500 mb-2">
                                Current Status
                            </p>

                            @php
                                $status = $externalLink->status;

                                $statusClasses = match ($status) {
                                    'active' => 'bg-green-100 text-green-800',
                                    'broken' => 'bg-red-100 text-red-800',
                                    'expired_archived' => 'bg-yellow-100 text-yellow-800',
                                    default => 'bg-gray-100 text-gray-800',
                                };

                                $statusLabel = match ($status) {
                                    'active' => 'Active',
                                    'broken' => 'Broken',
                                    'expired_archived' => 'Expired / Archived',
                                    default => 'Unknown',
                                };
                            @endphp

                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold {{ $statusClasses }}"
                            >
                                {{ $statusLabel }}
                            </span>

                            <div class="mt-3 space-y-1 text-sm text-gray-600">
                                <p>
                                    HTTP Status:
                                    <span class="font-semibold text-gray-900">
                                        {{ $externalLink->http_status ?? '—' }}
                                    </span>
                                </p>

                                <p>
                                    Response Time:
                                    <span class="font-semibold text-gray-900">
                                        {{ $externalLink->response_time !== null
                                            ? $externalLink->response_time . ' ms'
                                            : '—' }}
                                    </span>
                                </p>

                                <p>
                                    Last Checked:
                                    <span class="font-semibold text-gray-900">
                                        {{ $externalLink->last_checked_at
                                            ? $externalLink->last_checked_at->format('d M Y H:i:s')
                                            : 'Never' }}
                                    </span>
                                </p>
                            </div>
                        </div>

                    </div>

                    {{-- Manual Check --}}
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <form
                            method="POST"
                            action="{{ route('link-health.check', $externalLink) }}"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Check Now
                            </button>

                            <span class="ml-3 text-sm text-gray-500">
                                Queue a new health check using Redis.
                            </span>
                        </form>
                    </div>

                </div>
            </div>

            {{-- Health Check History --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">
                                Health Check History
                            </h3>

                            <p class="text-sm text-gray-500 mt-1">
                                {{ $checks->total() }}
                                recorded health checks
                            </p>
                        </div>
                    </div>
                </div>

                @if($checks->count())

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">

                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Date / Time
                                    </th>

                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Status
                                    </th>

                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        HTTP
                                    </th>

                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Response Time
                                    </th>

                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Error
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="bg-white divide-y divide-gray-200">

                                @foreach($checks as $check)

                                    @php
                                        $checkStatusClasses = match ($check->status) {
                                            'active' => 'bg-green-100 text-green-800',
                                            'broken' => 'bg-red-100 text-red-800',
                                            'expired_archived' => 'bg-yellow-100 text-yellow-800',
                                            default => 'bg-gray-100 text-gray-800',
                                        };

                                        $checkStatusLabel = match ($check->status) {
                                            'active' => 'Active',
                                            'broken' => 'Broken',
                                            'expired_archived' => 'Expired / Archived',
                                            default => 'Unknown',
                                        };
                                    @endphp

                                    <tr class="hover:bg-gray-50">

                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $check->checked_at
                                                ? $check->checked_at->format('d M Y H:i:s')
                                                : '—' }}
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $checkStatusClasses }}"
                                            >
                                                {{ $checkStatusLabel }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $check->http_status ?? '—' }}
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $check->response_time !== null
                                                ? $check->response_time . ' ms'
                                                : '—' }}
                                        </td>

                                        <td class="px-6 py-4 text-sm text-gray-500 max-w-md">
                                            @if($check->error_message)
                                                <span class="text-red-600">
                                                    {{ $check->error_message }}
                                                </span>
                                            @else
                                                —
                                            @endif
                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="p-6 border-t border-gray-200">
                        {{ $checks->links() }}
                    </div>

                @else

                    <div class="p-12 text-center">

                        <h3 class="text-lg font-semibold text-gray-900">
                            No health checks yet
                        </h3>

                        <p class="text-sm text-gray-500 mt-2">
                            This link has not been checked yet.
                        </p>

                        <div class="mt-5">
                            <form
                                method="POST"
                                action="{{ route('link-health.check', $externalLink) }}"
                            >
                                @csrf

                                <button
                                    type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500"
                                >
                                    Check Now
                                </button>
                            </form>
                        </div>

                    </div>

                @endif

            </div>

        </div>
    </div>
</x-app-layout>
