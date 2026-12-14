<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-wide text-gray-400">Version history</p>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $training->title }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $training->reference_code }} &middot; {{ $training->training_date?->format('d M Y') }}
                    &middot; {{ $training->evidence_count }} evidence file(s)
                    &middot; {{ $training->participants_count }} participant(s)
                </p>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('trainings.show', $training) }}"
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-50">
                    Back to training
                </a>
                <a href="{{ route('audit-trail.index', ['q' => $training->reference_code]) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-800">
                    Full audit trail
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-6 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            <ol class="relative border-s border-gray-200 ms-3 space-y-6">
                @forelse ($versions as $version)
                    @php($colors = [
                        'created' => 'bg-emerald-500',
                        'updated' => 'bg-blue-500',
                        'archived' => 'bg-indigo-500',
                        'restored' => 'bg-amber-500',
                        'deleted' => 'bg-red-500',
                    ])
                    <li class="ms-6">
                        <span class="absolute -start-1.5 mt-1.5 h-3 w-3 rounded-full ring-4 ring-white {{ $colors[$version->event] ?? 'bg-gray-400' }}"></span>

                        <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">
                                        Version {{ $version->version_number }}
                                        <span class="ms-2 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium
                                            {{ $version->event === 'created' ? 'bg-emerald-50 text-emerald-700' : ($version->event === 'deleted' ? 'bg-red-50 text-red-700' : ($version->event === 'restored' ? 'bg-amber-50 text-amber-800' : 'bg-blue-50 text-blue-700')) }}">
                                            {{ ucfirst($version->event) }}
                                        </span>
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        {{ $version->created_at?->format('d M Y, H:i') }}
                                        &middot; {{ $version->user_name ?? 'System' }}
                                        @if ($version->note)
                                            &middot; {{ $version->note }}
                                        @endif
                                    </p>
                                </div>

                                <div class="flex gap-2">
                                    <a href="{{ route('audit-trail.show', $version) }}"
                                        class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Details</a>

                                    @if (auth()->user()->canManageRecords() && ! $loop->first)
                                        <form method="POST"
                                            action="{{ route('trainings.history.restore', [$training, $version]) }}"
                                            onsubmit="return confirm('Restore this version? The current values will be replaced and the restore is recorded in the audit trail.');">
                                            @csrf
                                            <button type="submit"
                                                class="text-xs font-medium text-amber-600 hover:text-amber-800">
                                                Restore
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            @if (count($version->changes ?? []))
                                <div class="mt-3 border-t border-gray-50 pt-3 space-y-1">
                                    @foreach ($version->change_rows as $row)
                                        <div class="text-xs text-gray-600">
                                            <span class="font-medium text-gray-800">{{ $row['field'] }}</span>:
                                            <span class="text-red-500 line-through">{{ \Illuminate\Support\Str::limit((string) ($row['from'] ?? '—'), 60) }}</span>
                                            <span class="text-gray-400">&rarr;</span>
                                            <span class="text-emerald-700">{{ \Illuminate\Support\Str::limit((string) ($row['to'] ?? '—'), 60) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="ms-6">
                        <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-8 text-center text-sm text-gray-500">
                            No versions recorded yet. The first change to this record will create one.
                        </div>
                    </li>
                @endforelse
            </ol>

            <div class="mt-6">{{ $versions->links() }}</div>
        </div>
    </div>
</x-app-layout>
