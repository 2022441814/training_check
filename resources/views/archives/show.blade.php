<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-wide text-gray-400">Archived evidence snapshot</p>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $archive->externalLink?->title ?? $archive->file_name }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Snapshot v{{ $archive->version }} &middot; captured {{ $archive->captured_at?->format('d M Y, H:i') }}
                    @if ($archive->captured_by)
                        by {{ $archive->capturer?->name ?? 'system' }}
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('archives.download', $archive) }}"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-500">
                    Download snapshot
                </a>
                @if ($archive->externalLink?->training)
                    <a href="{{ route('trainings.show', $archive->externalLink->training) }}"
                        class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-50">
                        Back to training
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if ($integrity['status'] !== 'verified')
                <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900">
                    <strong>Integrity notice:</strong> {{ $integrity['label'] }}. Verify the stored file before submitting it as audit evidence.
                </div>
            @endif

            <div class="grid gap-4 md:grid-cols-4">
                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-4">
                    <p class="text-[11px] uppercase tracking-wide text-gray-500">Integrity</p>
                    <div class="mt-2">
                        @include('vault.partials.integrity-badge', ['status' => $integrity['status']])
                    </div>
                </div>

                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-4">
                    <p class="text-[11px] uppercase tracking-wide text-gray-500">HTTP status</p>
                    <p class="mt-2 text-lg font-semibold text-gray-900">{{ $archive->http_status ?? '—' }}</p>
                </div>

                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-4">
                    <p class="text-[11px] uppercase tracking-wide text-gray-500">Stored size</p>
                    <p class="mt-2 text-lg font-semibold text-gray-900">{{ $archive->human_size }}</p>
                </div>

                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-4">
                    <p class="text-[11px] uppercase tracking-wide text-gray-500">Content type</p>
                    <p class="mt-2 text-sm font-medium text-gray-900 break-all">{{ $archive->content_type ?? 'unknown' }}</p>
                </div>
            </div>

            <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5 space-y-3">
                <div>
                    <p class="text-[11px] uppercase tracking-wide text-gray-500">Original URL</p>
                    <p class="text-sm text-gray-800 break-all">{{ $archive->externalLink?->url }}</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-gray-500">Archived URL (after redirects)</p>
                        <p class="text-sm text-gray-800 break-all">{{ $archive->final_url }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-gray-500">SHA-256 checksum</p>
                        <p class="text-xs font-mono text-gray-700 break-all">{{ $archive->checksum }}</p>
                    </div>
                </div>

                @if ($archive->is_truncated)
                    <p class="text-xs text-amber-700">
                        The source document exceeded the archive size limit and was stored truncated.
                    </p>
                @endif
            </div>

            <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Snapshot content</h3>
                        <p class="text-xs text-gray-500">
                            Extracted text of the archived document. Scripts and styling are removed, so nothing from the original page executes here.
                        </p>
                    </div>
                </div>

                <div class="p-5">
                    @if ($archive->text_excerpt)
                        <pre class="whitespace-pre-wrap break-words text-sm text-gray-700 font-sans max-h-[32rem] overflow-y-auto">{{ $archive->text_excerpt }}</pre>
                    @else
                        <p class="text-sm text-gray-500">
                            This snapshot is a binary document ({{ $archive->content_type }}). Download it to review the archived content.
                        </p>
                    @endif
                </div>
            </div>

            <p class="text-xs text-gray-400">
                Training Check stores the snapshot inside organisation-owned storage. Even if the original link expires, this copy remains available for audit.
            </p>
        </div>
    </div>
</x-app-layout>
