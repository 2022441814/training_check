<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Audit-Ready Media Vault
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Every certificate, attendance sheet and archived link stored inside the system &mdash; no external drive required.
                </p>
            </div>

            @can('vault.verify')
                <form method="POST" action="{{ route('vault.verify') }}">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-800">
                        Verify integrity
                    </button>
                </form>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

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

            {{-- Summary --}}
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Uploaded evidence</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($stats['evidence_count']) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ \App\Models\LinkArchive::humanSize($stats['evidence_bytes']) }} stored</p>
                </div>

                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Archived snapshots</p>
                    <p class="mt-2 text-2xl font-semibold text-indigo-600">{{ number_format($stats['archive_count']) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ \App\Models\LinkArchive::humanSize($stats['archive_bytes']) }} stored</p>
                </div>

                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Link archive coverage</p>
                    <p class="mt-2 text-2xl font-semibold {{ $stats['coverage'] === null ? 'text-gray-400' : ($stats['coverage'] >= 90 ? 'text-emerald-600' : ($stats['coverage'] >= 60 ? 'text-amber-600' : 'text-red-600')) }}">
                        {{ $stats['coverage'] === null ? '—' : $stats['coverage'].'%' }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        @if ($stats['links_total'] === 0)
                            No external links registered yet
                        @else
                            {{ $stats['links_archived'] }} of {{ $stats['links_total'] }} external links captured
                        @endif
                    </p>
                </div>

                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Links at risk</p>
                    <p class="mt-2 text-2xl font-semibold {{ $stats['links_at_risk'] > 0 ? 'text-red-600' : 'text-gray-900' }}">
                        {{ $stats['links_at_risk'] }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">Broken and never archived</p>
                </div>
            </div>

            {{-- Tabs --}}
            <div class="flex items-center gap-6 border-b border-gray-200">
                <a href="{{ route('vault.index', array_merge(request()->except('tab', 'page'), ['tab' => 'archives'])) }}"
                    class="pb-3 text-sm font-medium border-b-2 -mb-px transition
                    {{ $tab === 'archives' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                    Archived link snapshots
                    <span class="ms-1 text-xs text-gray-400">({{ number_format($stats['archive_count']) }})</span>
                </a>

                <a href="{{ route('vault.index', array_merge(request()->except('tab', 'page'), ['tab' => 'evidence'])) }}"
                    class="pb-3 text-sm font-medium border-b-2 -mb-px transition
                    {{ $tab === 'evidence' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                    Uploaded evidence files
                    <span class="ms-1 text-xs text-gray-400">({{ number_format($stats['evidence_count']) }})</span>
                </a>
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('vault.index') }}"
                class="bg-white border border-gray-100 shadow-sm rounded-xl p-4 flex flex-wrap items-end gap-3">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="grow basis-64 min-w-[14rem]">
                    <x-input-label for="q" value="Search" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full text-sm"
                        value="{{ $filters['q'] }}" placeholder="Title, file name or URL" />
                </div>

                <div class="w-56">
                    <x-input-label for="training" value="Training" />
                    <select id="training" name="training"
                        class="mt-1 block w-full text-sm border-gray-300 rounded-md shadow-sm">
                        <option value="">All trainings</option>
                        @foreach ($trainings as $training)
                            <option value="{{ $training->id }}" @selected((string) $filters['training'] === (string) $training->id)>
                                {{ \Illuminate\Support\Str::limit($training->title, 38) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-40">
                    <x-input-label for="type" value="Type" />
                    <select id="type" name="type" class="mt-1 block w-full text-sm border-gray-300 rounded-md shadow-sm">
                        <option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected($filters['type'] === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-36">
                    <x-input-label for="from" value="From" />
                    <x-text-input id="from" name="from" type="date" class="mt-1 block w-full text-sm"
                        value="{{ $filters['from'] }}" />
                </div>

                <div class="w-36">
                    <x-input-label for="to" value="To" />
                    <x-text-input id="to" name="to" type="date" class="mt-1 block w-full text-sm"
                        value="{{ $filters['to'] }}" />
                </div>

                <button class="px-4 py-2 bg-gray-900 text-white text-xs font-semibold uppercase tracking-widest rounded-md whitespace-nowrap">
                    Apply
                </button>
            </form>

            {{-- Table --}}
            <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
                @if ($tab === 'archives')
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50">
                            <tr class="text-left text-[11px] uppercase tracking-wide text-gray-500">
                                <th class="px-5 py-3">Archived evidence</th>
                                <th class="px-5 py-3">Training</th>
                                <th class="px-5 py-3">Captured</th>
                                <th class="px-5 py-3">Size</th>
                                <th class="px-5 py-3">Integrity</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            @forelse ($items as $archive)
                                @php($integrity = $archive->integrityStatus())
                                <tr class="hover:bg-gray-50/70">
                                    <td class="px-5 py-4">
                                        <div class="font-medium text-gray-900">{{ $archive->file_name }}</div>
                                        <div class="text-xs text-gray-500 truncate max-w-xs">{{ $archive->final_url }}</div>
                                        <div class="text-[11px] text-gray-400 mt-1">
                                            Snapshot v{{ $archive->version }} &middot; {{ $archive->content_type }}
                                            @if ($archive->is_current)
                                                <span class="ms-1 inline-flex px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-600 text-[10px] uppercase">Current</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($archive->externalLink?->training)
                                            <a href="{{ route('trainings.show', $archive->externalLink->training) }}"
                                                class="text-gray-800 hover:text-indigo-600">
                                                {{ \Illuminate\Support\Str::limit($archive->externalLink->training->title, 46) }}
                                            </a>
                                            <div class="text-xs text-gray-400">{{ $archive->externalLink->training->reference_code }}</div>
                                        @else
                                            <span class="text-gray-400">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-gray-600">
                                        {{ $archive->captured_at?->format('d M Y') }}
                                        <div class="text-xs text-gray-400">{{ $archive->captured_at?->format('H:i') }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-gray-600">{{ $archive->human_size }}</td>
                                    <td class="px-5 py-4">
                                        @include('vault.partials.integrity-badge', ['status' => $integrity])
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('archives.show', $archive) }}"
                                            class="text-indigo-600 hover:text-indigo-800 text-sm">Preview</a>
                                        <span class="text-gray-300 mx-1">|</span>
                                        <a href="{{ route('archives.download', $archive) }}"
                                            class="text-gray-600 hover:text-gray-900 text-sm">Download</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-sm text-gray-500">
                                        No archived snapshots yet. Add an external evidence link to a training and Training Check archives it automatically.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50">
                            <tr class="text-left text-[11px] uppercase tracking-wide text-gray-500">
                                <th class="px-5 py-3">Evidence file</th>
                                <th class="px-5 py-3">Training</th>
                                <th class="px-5 py-3">Uploaded</th>
                                <th class="px-5 py-3">Size</th>
                                <th class="px-5 py-3">Integrity</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            @forelse ($items as $evidence)
                                @php($integrity = $evidence->integrityStatus())
                                <tr class="hover:bg-gray-50/70">
                                    <td class="px-5 py-4">
                                        <div class="font-medium text-gray-900">{{ $evidence->title }}</div>
                                        <div class="text-xs text-gray-500">{{ $evidence->file_name }} &middot; {{ $evidence->evidence_type }}</div>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($evidence->training)
                                            <a href="{{ route('trainings.show', $evidence->training) }}"
                                                class="text-gray-800 hover:text-indigo-600">
                                                {{ \Illuminate\Support\Str::limit($evidence->training->title, 46) }}
                                            </a>
                                            <div class="text-xs text-gray-400">{{ $evidence->training->reference_code }}</div>
                                        @else
                                            <span class="text-gray-400">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-gray-600">
                                        {{ $evidence->created_at?->format('d M Y') }}
                                        <div class="text-xs text-gray-400">{{ $evidence->uploader?->name ?? 'System' }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-gray-600">{{ $evidence->human_size }}</td>
                                    <td class="px-5 py-4">
                                        @include('vault.partials.integrity-badge', ['status' => $integrity])
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('vault.evidence.download', $evidence) }}"
                                            class="text-indigo-600 hover:text-indigo-800 text-sm">Download</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-sm text-gray-500">
                                        No evidence files stored yet. Upload evidence from a training record.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            <div>
                {{ $items->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
