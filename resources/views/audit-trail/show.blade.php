<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-wide text-gray-400">Audit entry #{{ $version->id }}</p>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $version->record_title ?? $version->record_type_label }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $version->record_type_label }} &middot; version {{ $version->version_number }}
                    @if ($version->record_organization)
                        &middot; {{ $version->record_organization }}
                    @elseif (! $version->record_exists)
                        &middot; <span class="text-amber-600">deleted record</span>
                    @endif
                    &middot; {{ ucfirst($version->event) }} by {{ $version->user_name ?? 'System' }}
                    on {{ $version->created_at?->format('d M Y, H:i:s') }}
                </p>
            </div>

            <a href="{{ route('audit-trail.index') }}"
                class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-50">
                Back to trail
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if ($version->note)
                <div class="rounded-lg bg-indigo-50 border border-indigo-100 px-4 py-3 text-sm text-indigo-900">
                    {{ $version->note }}
                </div>
            @endif

            <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-900">Field changes</h3>
                </div>

                <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] table-fixed divide-y divide-gray-100 text-sm">
                    <colgroup>
                        <col class="w-[20%]" />
                        <col class="w-[40%]" />
                        <col class="w-[40%]" />
                    </colgroup>
                    <thead class="bg-gray-50 text-left text-[11px] uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Field</th>
                            <th class="px-5 py-3">Before</th>
                            <th class="px-5 py-3">After</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($version->change_rows as $row)
                            <tr>
                                <td class="px-5 py-3 font-medium text-gray-800 break-words">{{ $row['field'] }}</td>
                                <td class="px-5 py-3 text-red-600 break-words">{{ $row['from'] ?? '—' }}</td>
                                <td class="px-5 py-3 text-emerald-700 break-words">{{ $row['to'] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-gray-500">
                                    No field level diff recorded (snapshot entry).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

            <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-900">Record snapshot</h3>
                    <p class="text-xs text-gray-500">State of the record immediately after this change.</p>
                </div>

                <div class="p-5">
                    <dl class="grid gap-x-8 gap-y-2 sm:grid-cols-2 text-sm">
                        @foreach (($version->snapshot ?? []) as $field => $value)
                            <div class="flex gap-2 py-1 border-b border-gray-50">
                                <dt class="w-40 shrink-0 text-gray-500">{{ $field }}</dt>
                                <dd class="text-gray-800 break-all">{{ is_array($value) ? json_encode($value) : $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>

            @if ($version->versionable && $version->versionable_type === \App\Models\Training::class)
                <a href="{{ route('trainings.history', $version->versionable) }}"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-500">
                    Open full version history
                </a>
            @endif
        </div>
    </div>
</x-app-layout>
