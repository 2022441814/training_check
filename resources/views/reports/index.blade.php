<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Audit Reports
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Any date range &mdash; not just fixed quarters. Every figure is traceable to stored evidence.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('reports.export', request()->query()) }}"
                    class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-emerald-500">
                    Export CSV
                </a>
                <a href="{{ route('reports.print', request()->query()) }}" target="_blank"
                    class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-800">
                    Printable / PDF
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Period selection --}}
            <form method="GET" action="{{ route('reports.index') }}"
                class="bg-white border border-gray-100 shadow-sm rounded-xl p-4 space-y-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="flex rounded-lg border border-gray-200 overflow-hidden">
                        @foreach (['month' => 'This month', 'quarter' => 'This quarter', 'last90' => 'Last 90 days', 'year' => 'This year'] as $key => $label)
                            <button type="submit" name="preset" value="{{ $key }}"
                                class="px-3 py-2 text-xs font-medium border-r border-gray-200 last:border-r-0
                                {{ $preset === $key ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    <div>
                        <x-input-label for="from" value="From" />
                        <x-text-input id="from" name="from" type="date" class="mt-1 block text-sm"
                            value="{{ $from->toDateString() }}" />
                    </div>

                    <div>
                        <x-input-label for="to" value="To" />
                        <x-text-input id="to" name="to" type="date" class="mt-1 block text-sm"
                            value="{{ $to->toDateString() }}" />
                    </div>

                    <div>
                        <x-input-label for="organization_id" value="Organization" />
                        <select id="organization_id" name="organization_id"
                            class="mt-1 block text-sm border-gray-300 rounded-md shadow-sm">
                            <option value="">All organizations</option>
                            @foreach ($organizations as $organization)
                                <option value="{{ $organization->id }}"
                                    @selected((string) $filters['organization_id'] === (string) $organization->id)>
                                    {{ $organization->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="status" value="Status" />
                        <select id="status" name="status"
                            class="mt-1 block text-sm border-gray-300 rounded-md shadow-sm">
                            <option value="">Any status</option>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit"
                        class="px-4 py-2 bg-gray-900 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-800">
                        Apply range
                    </button>
                </div>

                <p class="text-xs text-gray-500">
                    Reporting period:
                    <span class="font-medium text-gray-700">{{ $from->format('d M Y') }}</span>
                    to
                    <span class="font-medium text-gray-700">{{ $to->format('d M Y') }}</span>
                    ({{ (int) round($from->diffInDays($to)) + 1 }} days)
                </p>
            </form>

            {{-- KPI cards --}}
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Audit readiness</p>
                    <p class="mt-2 text-3xl font-semibold {{ $report['audit_ready_rate'] === null ? 'text-gray-400' : ($report['audit_ready_rate'] >= 90 ? 'text-emerald-600' : ($report['audit_ready_rate'] >= 60 ? 'text-amber-600' : 'text-red-600')) }}">
                        {{ $report['audit_ready_rate'] === null ? '—' : $report['audit_ready_rate'].'%' }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $report['audit_ready_count'] }} of {{ $report['training_total'] ?? $report['trainings_total'] }} training records fully evidenced
                    </p>
                </div>

                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Trainings</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $report['trainings_total'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $report['trainings_completed'] }} completed &middot; {{ $report['trainings_cancelled'] }} cancelled
                    </p>
                </div>

                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Participants</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $report['participants_registered'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $report['participants_attended'] }} attended
                        @if ($report['participants_registered'] > 0)
                            ({{ $report['attendance_rate'] }}%)
                        @endif
                    </p>
                </div>

                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Archive coverage</p>
                    <p class="mt-2 text-3xl font-semibold {{ $report['archive_coverage'] === null ? 'text-gray-400' : ($report['archive_coverage'] >= 90 ? 'text-emerald-600' : 'text-amber-600') }}">
                        {{ $report['archive_coverage'] === null ? '—' : $report['archive_coverage'].'%' }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        @if ($report['links_total'] === 0)
                            No external links in this period
                        @else
                            {{ $report['links_archived'] }} of {{ $report['links_total'] }} links preserved
                        @endif
                    </p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Link health --}}
                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5">
                    <h3 class="text-sm font-semibold text-gray-900">Evidence link health</h3>
                    <p class="text-xs text-gray-500 mt-1">Status of external evidence attached to these trainings.</p>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-600">Active</dt>
                            <dd class="font-semibold text-emerald-600">{{ $report['links_active'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-600">Expired &middot; archived</dt>
                            <dd class="font-semibold text-amber-600">{{ $report['links_expired_archived'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-600">Broken</dt>
                            <dd class="font-semibold text-red-600">{{ $report['links_broken'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-gray-100 pt-3">
                            <dt class="text-gray-600">Broken &amp; unarchived (risk)</dt>
                            <dd class="font-semibold {{ $report['links_at_risk'] > 0 ? 'text-red-600' : 'text-gray-900' }}">
                                {{ $report['links_at_risk'] }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-600">Stored evidence files</dt>
                            <dd class="font-semibold text-gray-900">{{ $report['evidence_count'] }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Monthly chart --}}
                <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-5 lg:col-span-2">
                    <h3 class="text-sm font-semibold text-gray-900">Trainings per month</h3>
                    <p class="text-xs text-gray-500 mt-1">Distribution inside the selected period.</p>

                    @php($months = $report['by_month'])
                    @if (count($months))
                        @php($max = max($months))
                        <div class="mt-5 flex items-end gap-3 h-40">
                            @foreach ($months as $month => $count)
                                <div class="flex-1 flex flex-col items-center justify-end h-full">
                                    <span class="text-[11px] text-gray-500 mb-1">{{ $count }}</span>
                                    <div class="w-full rounded-t bg-indigo-500/80"
                                        style="height: {{ $max > 0 ? max(6, (int) round($count / $max * 100)) : 6 }}%"></div>
                                    <span class="mt-2 text-[10px] text-gray-400">{{ \Carbon\Carbon::parse($month . '-01')->format('M Y') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-6 text-sm text-gray-500">No trainings recorded in this period.</p>
                    @endif
                </div>
            </div>

            {{-- Department breakdown --}}
            <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-900">Department breakdown</h3>
                </div>
                <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-left text-[11px] uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Department</th>
                            <th class="px-5 py-3">Trainings</th>
                            <th class="px-5 py-3">Participants</th>
                            <th class="px-5 py-3">Evidence files</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($report['by_department'] as $department => $row)
                            <tr>
                                <td class="px-5 py-3 text-gray-800">{{ $department }}</td>
                                <td class="px-5 py-3 text-gray-600">{{ $row['trainings'] }}</td>
                                <td class="px-5 py-3 text-gray-600">{{ $row['participants'] }}</td>
                                <td class="px-5 py-3 text-gray-600">{{ $row['evidence'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-gray-500">No data for this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

            {{-- Training compliance table --}}
            <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Training audit readiness</h3>
                        <p class="text-xs text-gray-500">Each row shows whether the evidence trail is complete.</p>
                    </div>
                    <span class="text-xs text-gray-400">{{ $report['trainings_total'] }} record(s)</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-left text-[11px] uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-3">Reference</th>
                                <th class="px-5 py-3">Training</th>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Evidence</th>
                                <th class="px-5 py-3">Archived links</th>
                                <th class="px-5 py-3">Audit readiness</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($report['trainings'] as $training)
                                @php($gaps = $report['audit_gaps'][$training->id] ?? [])
                                <tr class="hover:bg-gray-50/70">
                                    <td class="px-5 py-3 font-mono text-xs text-gray-500">{{ $training->reference_code }}</td>
                                    <td class="px-5 py-3">
                                        <a href="{{ route('trainings.show', $training) }}"
                                            class="font-medium text-gray-800 hover:text-indigo-600">
                                            {{ $training->title }}
                                        </a>
                                        <div class="text-xs text-gray-400">{{ $training->organization?->name }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-gray-600">{{ $training->training_date?->format('d M Y') }}</td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium
                                            {{ $training->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : ($training->status === 'cancelled' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">
                                            {{ ucfirst($training->status) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-gray-600">{{ $training->evidence->count() }}</td>
                                    <td class="px-5 py-3 text-gray-600">
                                        {{ $training->externalLinks->filter(fn ($link) => $link->archives->where('status', 'captured')->isNotEmpty())->count() }}
                                        / {{ $training->externalLinks->count() }}
                                    </td>
                                    <td class="px-5 py-3">
                                        @if (empty($gaps))
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Ready
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Gaps
                                            </span>
                                            <div class="text-[11px] text-gray-500 mt-1">{{ implode(' · ', $gaps) }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                        No trainings found in this period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="text-xs text-gray-400">
                Generated {{ now()->format('d M Y, H:i') }} &middot; Training Check audit reporting. Figures include only records dated inside the selected period.
            </p>
        </div>
    </div>
</x-app-layout>
