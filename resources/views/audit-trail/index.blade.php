<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Change Audit Trail
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Who changed what, when, and what the record looked like before the change. Entries are append-only.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between bg-white border border-gray-100 shadow-sm rounded-xl px-4 py-3">
                <p class="text-sm text-gray-600">
                    Showing changes for
                    <span class="font-semibold text-gray-900">{{ $scopeLabel }}</span>
                </p>
                <span class="inline-flex items-center gap-1.5 self-start rounded-full px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide {{ $seesEveryOrganization ? 'bg-amber-50 text-amber-700' : 'bg-cyan-50 text-cyan-700' }}">
                    {{ $seesEveryOrganization ? 'All organizations' : 'Organization only' }}
                </span>
            </div>

            <form method="GET" action="{{ route('audit-trail.index') }}"
                class="bg-white border border-gray-100 shadow-sm rounded-xl p-4 space-y-3">

                {{-- Row 1: text search and dropdown filters --}}
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                    <div class="w-full sm:min-w-0 sm:flex-1">
                        <x-input-label for="q" value="Search" />
                        <x-text-input id="q" name="q" type="text" class="mt-1 block w-full text-sm"
                            value="{{ request('q') }}" placeholder="User, note or record content" />
                    </div>

                    <div class="w-full sm:w-40">
                        <x-input-label for="type" value="Record" />
                        <select id="type" name="type" class="mt-1 block w-full text-sm border-gray-300 rounded-md shadow-sm">
                            <option value="">All records</option>
                            <option value="training" @selected(request('type') === 'training')>Training</option>
                            <option value="external_link" @selected(request('type') === 'external_link')>External link</option>
                            <option value="evidence" @selected(request('type') === 'evidence')>Evidence</option>
                        </select>
                    </div>

                    <div class="w-full sm:w-40">
                        <x-input-label for="event" value="Action" />
                        <select id="event" name="event" class="mt-1 block w-full text-sm border-gray-300 rounded-md shadow-sm">
                            <option value="">All actions</option>
                            @foreach ($events as $value => $label)
                                <option value="{{ $value }}" @selected(request('event') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-44">
                        <x-input-label for="user_id" value="User" />
                        <select id="user_id" name="user_id" class="mt-1 block w-full text-sm border-gray-300 rounded-md shadow-sm">
                            <option value="">All users</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Row 2: date range and actions. The date inputs get their own
                     roomy track so the native mm/dd/yyyy text and the calendar
                     picker icon are never squeezed against the card edge. --}}
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="w-full sm:w-44">
                            <x-input-label for="from" value="From" />
                            <x-text-input id="from" name="from" type="date"
                                class="mt-1 block w-full text-sm [color-scheme:light]"
                                value="{{ request('from') }}" />
                        </div>

                        <div class="w-full sm:w-44">
                            <x-input-label for="to" value="To" />
                            <x-text-input id="to" name="to" type="date"
                                class="mt-1 block w-full text-sm [color-scheme:light]"
                                value="{{ request('to') }}" />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 sm:justify-end">
                        <button class="px-4 py-2 bg-gray-900 text-white text-xs font-semibold uppercase tracking-widest rounded-md whitespace-nowrap">
                            Apply filters
                        </button>
                        <a href="{{ route('audit-trail.index') }}"
                            class="px-4 py-2 bg-gray-100 text-gray-700 text-xs font-semibold uppercase tracking-widest rounded-md whitespace-nowrap">
                            Reset
                        </a>
                    </div>
                </div>
            </form>

            <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">

                <div class="overflow-x-auto">

                <table class="w-full min-w-[960px] table-fixed divide-y divide-gray-100 text-sm">
                    <colgroup>
                        <col class="w-[14%]" />
                        <col class="w-[16%]" />
                        <col class="w-[11%]" />
                        <col class="w-[22%]" />
                        <col class="w-[28%]" />
                        <col class="w-[9%]" />
                    </colgroup>
                    <thead class="bg-gray-50 text-left text-[11px] uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-5 py-3">When</th>
                            <th class="px-5 py-3">User</th>
                            <th class="px-5 py-3">Action</th>
                            <th class="px-5 py-3">Record</th>
                            <th class="px-5 py-3">Changes</th>
                            <th class="px-5 py-3 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($versions as $version)
                            <tr class="hover:bg-gray-50/70">
                                <td class="px-5 py-3 whitespace-nowrap text-gray-600">
                                    {{ $version->created_at?->format('d M Y') }}
                                    <div class="text-xs text-gray-400">{{ $version->created_at?->format('H:i:s') }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="text-gray-800">{{ $version->user_name ?? 'System' }}</div>
                                    <div class="text-xs text-gray-400">{{ $version->user?->email }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    @php($colors = [
                                        'created' => 'bg-emerald-50 text-emerald-700',
                                        'updated' => 'bg-blue-50 text-blue-700',
                                        'archived' => 'bg-cyan-50 text-cyan-700',
                                        'restored' => 'bg-amber-50 text-amber-800',
                                        'deleted' => 'bg-red-50 text-red-700',
                                    ])
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium {{ $colors[$version->event] ?? 'bg-gray-50 text-gray-700' }}">
                                        {{ ucfirst($version->event) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="text-gray-800">
                                        {{ $version->record_title ?? $version->record_type_label }}
                                    </div>
                                    <div class="text-xs text-gray-400 break-words">
                                        {{ $version->record_type_label }} &middot; v{{ $version->version_number }}
                                        @if ($version->record_organization)
                                            &middot; {{ $version->record_organization }}
                                        @elseif (! $version->record_exists)
                                            &middot; <span class="text-amber-600">deleted record</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    @php($rows = collect($version->change_rows)->take(3))
                                    @if ($count = count($version->changes ?? []))
                                        <div class="text-xs text-gray-600 space-y-1 break-words">
                                            @foreach ($rows as $row)
                                                <div class="break-words">
                                                    <span class="font-medium text-gray-700">{{ $row['field'] }}</span>:
                                                    <span class="text-red-500 line-through break-words">{{ (string) ($row['from'] ?? '—') }}</span>
                                                    <span class="text-gray-400">&rarr;</span>
                                                    <span class="text-emerald-600 break-words">{{ (string) ($row['to'] ?? '—') }}</span>
                                                </div>
                                            @endforeach
                                            @if ($count > 3)
                                                <div class="text-gray-400">+{{ $count - 3 }} more</div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('audit-trail.show', $version) }}"
                                        class="text-indigo-600 hover:text-indigo-800 text-sm">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-gray-500">
                                    No audit entries match these filters yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                </div>

            </div>

            <div>{{ $versions->links() }}</div>
        </div>
    </div>
</x-app-layout>
