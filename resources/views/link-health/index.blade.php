<x-app-layout>

    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Link Health Monitoring
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Monitor the availability and health of external training links.
                </p>
            </div>

            @if ($canAddLinks)

                <a
                    href="{{ route('link-health.create') }}"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700"
                >
                    + Add monitored link
                </a>

            @endif

        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Success Message --}}
            @if (session('success'))
                <div class="mb-6 rounded-lg bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif


            {{-- Summary Cards --}}
            <div class="grid gap-6 mb-8" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">

                {{-- Active --}}
                <div class="bg-white shadow-sm rounded-xl border border-gray-100">
                    <div class="p-6">
                        <div class="flex items-center justify-between">

                            <div>
                                <p class="text-sm font-medium text-gray-500">
                                    Active
                                </p>

                                <p class="mt-2 text-3xl font-bold text-green-600">
                                    {{ $counts['active'] }}
                                </p>
                            </div>

                            <div class="h-12 w-12 rounded-full bg-green-100 flex items-center justify-center">
                                <span class="text-green-600 text-xl">
                                    ✓
                                </span>
                            </div>

                        </div>
                    </div>
                </div>


                {{-- Broken --}}
                <div class="bg-white shadow-sm rounded-xl border border-gray-100">
                    <div class="p-6">
                        <div class="flex items-center justify-between">

                            <div>
                                <p class="text-sm font-medium text-gray-500">
                                    Broken
                                </p>

                                <p class="mt-2 text-3xl font-bold text-red-600">
                                    {{ $counts['broken'] }}
                                </p>
                            </div>

                            <div class="h-12 w-12 rounded-full bg-red-100 flex items-center justify-center">
                                <span class="text-red-600 text-xl">
                                    !
                                </span>
                            </div>

                        </div>
                    </div>
                </div>


                {{-- Expired / Archived --}}
                <div class="bg-white shadow-sm rounded-xl border border-gray-100">
                    <div class="p-6">
                        <div class="flex items-center justify-between">

                            <div>
                                <p class="text-sm font-medium text-gray-500">
                                    Expired / Archived
                                </p>

                                <p class="mt-2 text-3xl font-bold text-orange-600">
                                    {{ $counts['expired_archived'] }}
                                </p>
                            </div>

                            <div class="h-12 w-12 rounded-full bg-orange-100 flex items-center justify-center">
                                <span class="text-orange-600 text-xl">
                                    ◷
                                </span>
                            </div>

                        </div>
                    </div>
                </div>


                {{-- Unknown --}}
                <div class="bg-white shadow-sm rounded-xl border border-gray-100">
                    <div class="p-6">
                        <div class="flex items-center justify-between">

                            <div>
                                <p class="text-sm font-medium text-gray-500">
                                    Unknown
                                </p>

                                <p class="mt-2 text-3xl font-bold text-gray-600">
                                    {{ $counts['unknown'] }}
                                </p>
                            </div>

                            <div class="h-12 w-12 rounded-full bg-gray-100 flex items-center justify-center">
                                <span class="text-gray-600 text-xl">
                                    ?
                                </span>
                            </div>

                        </div>
                    </div>
                </div>

            </div>


            {{-- Filters --}}
            <div class="bg-white shadow-sm rounded-xl border border-gray-100 mb-6">

                <div class="p-6">

                    <form
                        method="GET"
                        action="{{ route('link-health.index') }}"
                    >

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">

                            {{-- Search --}}
                            <div class="md:col-span-2">

                                <label
                                    for="search"
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                >
                                    Search
                                </label>

                                <input
                                    type="text"
                                    id="search"
                                    name="search"
                                    value="{{ request('search') }}"
                                    placeholder="Search title, URL or training..."
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                >

                            </div>


                            {{-- Status --}}
                            <div>

                                <label
                                    for="status"
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                >
                                    Status
                                </label>

                                <select
                                    id="status"
                                    name="status"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                    <option value="">
                                        All statuses
                                    </option>

                                    <option
                                        value="active"
                                        @selected(request('status') === 'active')
                                    >
                                        Active
                                    </option>

                                    <option
                                        value="broken"
                                        @selected(request('status') === 'broken')
                                    >
                                        Broken
                                    </option>

                                    <option
                                        value="expired_archived"
                                        @selected(request('status') === 'expired_archived')
                                    >
                                        Expired / Archived
                                    </option>

                                    <option
                                        value="unknown"
                                        @selected(request('status') === 'unknown')
                                    >
                                        Unknown
                                    </option>

                                </select>

                            </div>


                            {{-- Link Type --}}
                            <div>

                                <label
                                    for="link_type"
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                >
                                    Link Type
                                </label>

                                <select
                                    id="link_type"
                                    name="link_type"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                    <option value="">
                                        All types
                                    </option>

                                    @foreach ($linkTypes as $type)

                                        <option
                                            value="{{ $type }}"
                                            @selected(request('link_type') === $type)
                                        >
                                            {{ $type }}
                                        </option>

                                    @endforeach

                                </select>

                            </div>

                        </div>


                        {{-- Buttons --}}
                        <div class="mt-4 flex gap-3">

                            <button
                                type="submit"
                                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
                            >
                                Apply Filters
                            </button>

                            <a
                                href="{{ route('link-health.index') }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-100 border border-transparent rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-200"
                            >
                                Clear
                            </a>

                        </div>

                    </form>

                </div>

            </div>


            {{-- External Links Table --}}
            <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">

                {{-- Header --}}
                <div class="px-6 py-5 border-b border-gray-100">

                    <h3 class="text-lg font-semibold text-gray-900">
                        External Links
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        {{ $links->total() }} monitored link(s). Checks run hourly; the
                        latest result is shown for each link, and a full history is kept
                        for every check.
                    </p>

                    <p class="mt-2 text-xs text-gray-400">
                        <span class="font-medium text-green-700">Active</span> resolves ·
                        <span class="font-medium text-orange-700">Expired / archived</span> source gone, snapshot kept ·
                        <span class="font-medium text-red-700">Broken</span> source gone, no snapshot ·
                        <span class="font-medium text-gray-600">Unknown</span> check incomplete.
                    </p>

                </div>


                @if ($links->count())

                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-gray-200">

                            <thead class="bg-gray-50">

                                <tr>

                                    <th class="px-3 py-3 sm:px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Link
                                    </th>

                                    <th class="hidden px-3 py-3 sm:px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider md:table-cell">
                                        Training
                                    </th>

                                    <th class="px-3 py-3 sm:px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Status
                                    </th>

                                    <th class="hidden px-3 py-3 sm:px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider lg:table-cell">
                                        HTTP
                                    </th>

                                    <th class="hidden px-3 py-3 sm:px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider lg:table-cell">
                                        Response
                                    </th>

                                    <th class="hidden px-3 py-3 sm:px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sm:table-cell">
                                        Last Checked
                                    </th>

                                    <th class="hidden px-3 py-3 sm:px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sm:table-cell">
                                        Snapshot
                                    </th>

                                    <th class="px-3 py-3 sm:px-6 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Actions
                                    </th>

                                </tr>

                            </thead>


                            <tbody class="bg-white divide-y divide-gray-200">

                                @foreach ($links as $link)

                                    <tr class="hover:bg-gray-50">

                                        {{-- Link --}}
                                        <td class="px-3 py-4 sm:px-6">

                                            <div class="max-w-sm">

                                                <div class="font-medium text-gray-900">
                                                    {{ $link->title }}
                                                </div>

                                                <div class="text-sm text-gray-500 truncate">
                                                    {{ $link->url }}
                                                </div>

                                                @if ($link->training)

                                                    <div class="mt-1 text-xs text-gray-500 md:hidden">
                                                        {{ $link->training->title }}
                                                    </div>

                                                @endif

                                                <div class="mt-1 text-xs text-gray-400 sm:hidden">

                                                    @if ($link->last_checked_at)
                                                        Checked {{ $link->last_checked_at->format('d M Y H:i') }}
                                                    @else
                                                        Never checked
                                                    @endif

                                                    @if ($link->currentArchive)
                                                        · Snapshot v{{ $link->currentArchive->version }}
                                                    @else
                                                        · No snapshot
                                                    @endif

                                                </div>

                                                <div class="mt-1 text-xs text-gray-400">

                                                    {{ $link->link_type }}

                                                    ·

                                                    {{ $link->checks_count }}

                                                    {{ $link->checks_count === 1 ? 'check' : 'checks' }}

                                                </div>

                                            </div>

                                        </td>


                                        {{-- Training --}}
                                        <td class="hidden px-3 py-4 sm:px-6 md:table-cell">

                                            @if ($link->training)

                                                <div class="text-sm font-medium text-gray-900">
                                                    {{ $link->training->title }}
                                                </div>

                                                @if ($link->training->training_date)

                                                    <div class="text-xs text-gray-500">
                                                        {{ $link->training->training_date->format('d M Y') }}
                                                    </div>

                                                @endif

                                            @else

                                                <span class="text-sm text-gray-400">
                                                    Training deleted
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Status --}}
                                        <td class="px-3 py-4 sm:px-6">

                                            @if ($link->status === 'active')

                                                <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">
                                                    ACTIVE
                                                </span>

                                            @elseif ($link->status === 'broken')

                                                <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">
                                                    BROKEN
                                                </span>

                                            @elseif ($link->status === 'expired_archived')

                                                <span class="inline-flex items-center rounded-full bg-orange-100 px-2.5 py-1 text-xs font-semibold text-orange-800">
                                                    EXPIRED / ARCHIVED
                                                </span>

                                            @else

                                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">
                                                    UNKNOWN
                                                </span>

                                            @endif

                                        </td>


                                        {{-- HTTP Status --}}
                                        <td class="hidden px-3 py-4 sm:px-6 whitespace-nowrap lg:table-cell">

                                            @if ($link->http_status)

                                                <span class="text-sm font-medium text-gray-900">
                                                    {{ $link->http_status }}
                                                </span>

                                            @else

                                                <span class="text-sm text-gray-400">
                                                    N/A
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Response Time --}}
                                        <td class="hidden px-3 py-4 sm:px-6 whitespace-nowrap lg:table-cell">

                                            @if ($link->response_time !== null)

                                                <span class="text-sm text-gray-900">
                                                    {{ $link->response_time }} ms
                                                </span>

                                            @else

                                                <span class="text-sm text-gray-400">
                                                    N/A
                                                </span>

                                            @endif

                                            @if ($link->error_message)

                                                <div
                                                    class="mt-1 max-w-[16rem] truncate text-xs text-red-600"
                                                    title="{{ $link->error_message }}"
                                                >
                                                    {{ $link->error_message }}
                                                </div>

                                            @endif

                                        </td>


                                        {{-- Last Checked --}}
                                        <td class="hidden px-3 py-4 sm:px-6 whitespace-nowrap sm:table-cell">

                                            @if ($link->last_checked_at)

                                                <div class="text-sm text-gray-900">
                                                    {{ $link->last_checked_at->format('d M Y') }}
                                                </div>

                                                <div class="text-xs text-gray-500">
                                                    {{ $link->last_checked_at->format('H:i:s') }}
                                                </div>

                                            @else

                                                <span class="text-sm text-gray-400">
                                                    Never
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Snapshot --}}
                                        <td class="hidden px-3 py-4 sm:px-6 whitespace-nowrap sm:table-cell">

                                            @if ($link->currentArchive)

                                                <a
                                                    href="{{ route('archives.show', $link->currentArchive) }}"
                                                    class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                                                    title="Snapshot captured {{ $link->currentArchive->captured_at?->format('d M Y H:i') }}"
                                                >
                                                    v{{ $link->currentArchive->version }}
                                                </a>

                                                <div class="mt-1 text-xs text-gray-500">
                                                    {{ $link->currentArchive->captured_at?->format('d M Y') ?? 'Captured' }}
                                                </div>

                                            @else

                                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                                    None
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Actions --}}
                                        <td class="px-3 py-4 sm:px-6 whitespace-nowrap text-right">

                                            @if ($link->training)

                                                <div class="flex flex-col items-end gap-1 sm:flex-row sm:items-center sm:gap-2">

                                                <a
                                                    href="{{ route('link-health.history', $link) }}"
                                                    class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 sm:px-3"
                                                >
                                                    History
                                                </a>

                                                @can('links.manage')

                                                    @can('update', $link->training)

                                                        <form
                                                            method="POST"
                                                            action="{{ route('link-health.check', $link) }}"
                                                            class="inline"
                                                        >
                                                            @csrf

                                                            <button
                                                                type="submit"
                                                                class="inline-flex items-center rounded-lg bg-gray-800 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-gray-700 sm:px-3"
                                                            >
                                                                Check now
                                                            </button>

                                                        </form>

                                                    @endcan

                                                @endcan

                                                </div>

                                            @else

                                                <span class="text-sm text-gray-400">Training deleted</span>

                                            @endif

                                            <div class="mt-1">

                                                <a
                                                    href="{{ $link->url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="text-xs text-gray-500 hover:text-gray-700 hover:underline"
                                                >
                                                    Open source ↗
                                                </a>

                                            </div>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>


                    {{-- Pagination --}}
                    <div class="px-3 py-4 sm:px-6 border-t border-gray-100">

                        {{ $links->links() }}

                    </div>

                @else

                    {{-- Empty State --}}
                    <div class="p-12 text-center">

                        <div class="text-gray-400 text-4xl mb-3">
                            🔗
                        </div>

                        <h3 class="text-lg font-medium text-gray-900">
                            No external links found
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            Add an external link to a training to start monitoring it.
                        </p>

                        @if ($canAddLinks)

                            <a
                                href="{{ route('link-health.create') }}"
                                class="mt-4 inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700"
                            >
                                + Add monitored link
                            </a>

                        @endif

                    </div>

                @endif

            </div>

        </div>
    </div>

</x-app-layout>
