
<x-app-layout>

    @php
        $isLearner = auth()->user()->isUser();

        $managementUser = auth()->user()->isAdmin()
            || auth()->user()->isTrainingCoordinator();
    @endphp

    <div class="min-h-screen bg-slate-50">

        {{-- =====================================================
             DASHBOARD HEADER
        ====================================================== --}}

        <div class="bg-slate-950 text-white shadow-lg">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7">

                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5">

                    <div>
                        <div class="flex items-center gap-2 mb-2">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            <span class="text-xs font-semibold uppercase tracking-widest text-indigo-300">
                                Training Check
                            </span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">
                            {{ $isLearner ? 'My Dashboard' : 'Dashboard Overview' }}
                        </h1>

                        <p class="mt-2 text-sm text-slate-400">
                            {{ $isLearner
                                ? 'Manage your training participation and calendar.'
                                : 'Training records, evidence, audit readiness and monitoring.' }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3">

                        <div class="hidden sm:block text-right">
                            <p class="text-xs text-slate-400">Signed in as</p>
                            <p class="text-sm font-semibold text-white">
                                {{ auth()->user()->name }}
                            </p>
                        </div>

                        <div class="h-11 w-11 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-white shadow-lg shadow-indigo-900/30">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>

                    </div>

                </div>

            </div>
        </div>


        {{-- =====================================================
             MAIN DASHBOARD CONTENT
        ====================================================== --}}

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

            @if ($isLearner)

                {{-- =================================================
                     LEARNER DASHBOARD
                ================================================== --}}

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">

                    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

                        <div class="flex items-center justify-between mb-5">

                            <div>
                                <p class="text-sm font-medium text-slate-500">
                                    My training records
                                </p>

                                <h2 class="text-3xl font-bold text-slate-900 mt-1">
                                    {{ $recentTrainings->count() }}
                                </h2>

                                <p class="text-xs text-slate-500 mt-1">
                                    Recently listed training records
                                </p>
                            </div>

                            <div class="h-12 w-12 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5S19.832 5.477 21 6.253v13C19.832 18.477 18.246 18 16.5 18s-3.332.477-4.5 1.253"/>
                                </svg>
                            </div>

                        </div>

                        <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full w-full bg-indigo-500 rounded-full"></div>
                        </div>

                        <p class="text-xs text-slate-400 mt-3">
                            Your personal training participation overview.
                        </p>

                    </div>


                    <div class="bg-gradient-to-br from-indigo-600 to-violet-700 rounded-2xl shadow-lg p-6 text-white">

                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-indigo-100">
                                Calendar
                            </p>

                            <svg class="w-6 h-6 text-indigo-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>

                        <h3 class="text-xl font-bold mt-4">
                            Stay organized
                        </h3>

                        <p class="text-sm text-indigo-100 mt-2">
                            Sync your training dates with your personal calendar.
                        </p>

                        <a href="{{ route('calendar.settings') }}"
                           class="inline-flex items-center gap-2 mt-5 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 transition">
                            Calendar settings
                            <span>→</span>
                        </a>

                    </div>

                </div>


                {{-- LEARNER TRAINING TABLE --}}

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

                    <div class="px-6 py-5 border-b border-slate-100">

                        <h3 class="text-lg font-bold text-slate-900">
                            My Training Records
                        </h3>

                        <p class="text-sm text-slate-500 mt-1">
                            Your registered trainings and participation status.
                        </p>

                    </div>

                    @if ($recentTrainings->isEmpty())

                        <div class="p-12 text-center">

                            <div class="mx-auto h-14 w-14 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                                </svg>
                            </div>

                            <h4 class="mt-4 font-semibold text-slate-800">
                                No training records yet
                            </h4>

                            <p class="mt-1 text-sm text-slate-500">
                                Your registered training sessions will appear here.
                            </p>

                        </div>

                    @else

                        <div class="overflow-x-auto">

                            <table class="min-w-full divide-y divide-slate-100">

                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                            Training
                                        </th>

                                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                            Date
                                        </th>

                                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                            Status
                                        </th>

                                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                                            Action
                                        </th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100">

                                    @foreach ($recentTrainings as $training)

                                        <tr class="hover:bg-slate-50 transition">

                                            <td class="px-6 py-4">
                                                <p class="font-semibold text-sm text-slate-900">
                                                    {{ $training->title }}
                                                </p>
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
                                                {{ $training->training_date?->format('d M Y') ?? '-' }}
                                            </td>

                                            <td class="px-6 py-4">

                                                <span class="inline-flex rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                                                    {{ ucfirst($training->status) }}
                                                </span>

                                            </td>

                                            <td class="px-6 py-4 text-right">

                                                <a href="{{ route('trainings.show', $training) }}"
                                                   class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                                                    View details →
                                                </a>

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    @endif

                </div>


            @else

                {{-- =================================================
                     STAFF / ADMIN DASHBOARD
                ================================================== --}}


                {{-- =================================================
                     STATISTICS CARDS
                ================================================== --}}

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">

                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            System Overview
                        </h2>

                        <p class="text-sm text-slate-500">
                            Key operational statistics.
                        </p>
                    </div>

                    <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 w-fit">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Dashboard active
                    </span>

                </div>


                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

                    {{-- TOTAL TRAININGS --}}

                    <a href="{{ route('trainings.index') }}"
                       class="group bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-lg hover:-translate-y-1 transition duration-200">

                        <div class="flex items-center justify-between">

                            <div class="h-12 w-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">

                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 6v12m6-6H6"/>
                                </svg>

                            </div>

                            <span class="text-xs font-semibold text-indigo-600 group-hover:translate-x-1 transition">
                                View →
                            </span>

                        </div>

                        <p class="mt-5 text-sm font-medium text-slate-500">
                            Total Trainings
                        </p>

                        <h3 class="mt-1 text-3xl font-bold text-slate-900 tabular-nums">
                            {{ number_format($totalTrainings) }}
                        </h3>

                        <p class="mt-2 text-xs text-slate-500">
                            {{ number_format($upcomingTrainings) }} upcoming
                        </p>

                    </a>


                    {{-- PARTICIPANTS --}}

                    <a href="{{ route('participants.create') }}"
                       class="group bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-lg hover:-translate-y-1 transition duration-200">

                        <div class="flex items-center justify-between">

                            <div class="h-12 w-12 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">

                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H2v-2a4 4 0 015-3.87M16 3.13a4 4 0 010 7.75M8 3.13a4 4 0 000 7.75M12 14a4 4 0 100-8 4 4 0 000 8z"/>
                                </svg>

                            </div>

                            <span class="text-xs font-semibold text-sky-600 group-hover:translate-x-1 transition">
                                View →
                            </span>

                        </div>

                        <p class="mt-5 text-sm font-medium text-slate-500">
                            Participants
                        </p>

                        <h3 class="mt-1 text-3xl font-bold text-slate-900 tabular-nums">
                            {{ number_format($totalParticipants) }}
                        </h3>

                        <p class="mt-2 text-xs text-slate-500">
                            Registered participants
                        </p>

                    </a>


                    {{-- EVIDENCE --}}

                    <a href="{{ route('vault.index') }}"
                       class="group bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-lg hover:-translate-y-1 transition duration-200">

                        <div class="flex items-center justify-between">

                            <div class="h-12 w-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">

                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2zM14 3v5h5M9 13h6m-6 4h6"/>
                                </svg>

                            </div>

                            <span class="text-xs font-semibold text-emerald-600 group-hover:translate-x-1 transition">
                                View →
                            </span>

                        </div>

                        <p class="mt-5 text-sm font-medium text-slate-500">
                            Evidence Records
                        </p>

                        <h3 class="mt-1 text-3xl font-bold text-slate-900 tabular-nums">
                            {{ number_format($totalEvidence) }}
                        </h3>

                        <p class="mt-2 text-xs text-slate-500">
                            Archived evidence records
                        </p>

                    </a>


                    {{-- CALENDAR --}}

                    <a href="{{ route('calendar.index') }}"
                       class="group bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-lg hover:-translate-y-1 transition duration-200">

                        <div class="flex items-center justify-between">

                            <div class="h-12 w-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">

                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>

                            </div>

                            <span class="text-xs font-semibold text-amber-600 group-hover:translate-x-1 transition">
                                View →
                            </span>

                        </div>

                        <p class="mt-5 text-sm font-medium text-slate-500">
                            Calendar Events
                        </p>

                        <h3 class="mt-1 text-3xl font-bold text-slate-900 tabular-nums">
                            {{ number_format($calendarEvents) }}
                        </h3>

                        <p class="mt-2 text-xs text-slate-500">
                            Internal calendar events
                        </p>

                    </a>

                </div>


                {{-- =================================================
                     AUDIT READINESS
                ================================================== --}}

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-8">

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">

                        <div>
                            <div class="flex items-center gap-2">

                                <div class="h-9 w-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">

                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.003 12.003 0 003 12c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.566-.3-3.064-.849-4.432z"/>
                                    </svg>

                                </div>

                                <h3 class="text-lg font-bold text-slate-900">
                                    Audit Readiness
                                </h3>

                            </div>

                            <p class="text-sm text-slate-500 mt-2">
                                Evidence, snapshots and recorded changes available for auditing.
                            </p>
                        </div>

                        <a href="{{ route('reports.index') }}"
                           class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                            Audit reports →
                        </a>

                    </div>


                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

                        {{-- VAULT ITEMS --}}

                        <a href="{{ route('vault.index') }}"
                           class="rounded-xl border border-slate-100 bg-slate-50 p-5 hover:bg-indigo-50 hover:border-indigo-100 transition">

                            <p class="text-sm text-slate-500">
                                Vault Items
                            </p>

                            <h4 class="mt-2 text-2xl font-bold text-slate-900">
                                {{ number_format($vaultItems) }}
                            </h4>

                            <p class="mt-2 text-xs text-slate-500">
                                {{ $totalEvidence }} files · {{ $archivedSnapshots }} snapshots
                            </p>

                        </a>


                        {{-- SNAPSHOTS --}}

                        <a href="{{ route('vault.index', ['tab' => 'archives']) }}"
                           class="rounded-xl border border-slate-100 bg-slate-50 p-5 hover:bg-indigo-50 hover:border-indigo-100 transition">

                            <p class="text-sm text-slate-500">
                                Archived Snapshots
                            </p>

                            <h4 class="mt-2 text-2xl font-bold text-indigo-600">
                                {{ number_format($archivedSnapshots) }}
                            </h4>

                            <p class="mt-2 text-xs text-slate-500">
                                Immutable copies in the vault
                            </p>

                        </a>


                        {{-- LINKS AT RISK --}}

                        <a href="{{ route('link-health.index') }}"
                           class="rounded-xl border border-slate-100 bg-slate-50 p-5 hover:bg-red-50 hover:border-red-100 transition">

                            <p class="text-sm text-slate-500">
                                Links at Risk
                            </p>

                            <h4 class="mt-2 text-2xl font-bold {{ $linksAtRisk > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                                {{ number_format($linksAtRisk) }}
                            </h4>

                            <p class="mt-2 text-xs text-slate-500">
                                Broken and never archived
                            </p>

                        </a>


                        {{-- RECORDED CHANGES --}}

                        <a href="{{ route('audit-trail.index') }}"
                           class="rounded-xl border border-slate-100 bg-slate-50 p-5 hover:bg-indigo-50 hover:border-indigo-100 transition">

                            <p class="text-sm text-slate-500">
                                Recorded Changes
                            </p>

                            <h4 class="mt-2 text-2xl font-bold text-slate-900">
                                {{ number_format($recordedChanges) }}
                            </h4>

                            <p class="mt-2 text-xs text-slate-500">
                                Versioned revisions on record
                            </p>

                        </a>

                    </div>

                </div>


                {{-- =================================================
                     CHARTS
                ================================================== --}}

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

                    {{-- LINK HEALTH CHART --}}

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

                        <div class="mb-5">

                            <h3 class="font-bold text-slate-900">
                                Link Health Distribution
                            </h3>

                            <p class="text-sm text-slate-500 mt-1">
                                Current status of monitored external links.
                            </p>

                        </div>

                        <div class="relative h-64">

                            <canvas id="linkHealthChart"></canvas>

                        </div>

                        <div class="grid grid-cols-2 gap-3 mt-5">

                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                Active
                            </div>

                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>
                                Broken
                            </div>

                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                Expired / Archived
                            </div>

                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                                Unknown
                            </div>

                        </div>

                    </div>


                    {{-- AUDIT CHART --}}

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

                        <div class="mb-5">

                            <h3 class="font-bold text-slate-900">
                                Audit Resources
                            </h3>

                            <p class="text-sm text-slate-500 mt-1">
                                Overview of stored evidence and audit records.
                            </p>

                        </div>

                        <div class="relative h-64">

                            <canvas id="auditChart"></canvas>

                        </div>

                    </div>

                </div>


                {{-- =================================================
                     LINK HEALTH SUMMARY
                ================================================== --}}

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-8">

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">

                        <div>
                            <h3 class="text-lg font-bold text-slate-900">
                                Link Health Monitoring
                            </h3>

                            <p class="text-sm text-slate-500 mt-1">
                                Status of external training evidence links.
                            </p>
                        </div>

                        <a href="{{ route('link-health.index') }}"
                           class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                            Manage links →
                        </a>

                    </div>


                    @php
                        $linkStats = [
                            [
                                'label' => 'Active',
                                'value' => $activeLinks,
                                'color' => 'bg-emerald-500',
                                'text' => 'text-emerald-600',
                                'bg' => 'bg-emerald-50',
                            ],
                            [
                                'label' => 'Broken',
                                'value' => $brokenLinks,
                                'color' => 'bg-red-500',
                                'text' => 'text-red-600',
                                'bg' => 'bg-red-50',
                            ],
                            [
                                'label' => 'Expired / Archived',
                                'value' => $expiredLinks,
                                'color' => 'bg-amber-500',
                                'text' => 'text-amber-600',
                                'bg' => 'bg-amber-50',
                            ],
                            [
                                'label' => 'Unknown',
                                'value' => $unknownLinks,
                                'color' => 'bg-slate-400',
                                'text' => 'text-slate-600',
                                'bg' => 'bg-slate-100',
                            ],
                        ];

                        $totalLinkCount = $activeLinks + $brokenLinks + $expiredLinks + $unknownLinks;
                    @endphp


                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">

                        @foreach ($linkStats as $stat)

                            <div class="rounded-xl {{ $stat['bg'] }} p-5">

                                <div class="flex items-center justify-between">

                                    <p class="text-xs font-semibold text-slate-500">
                                        {{ $stat['label'] }}
                                    </p>

                                    <span class="w-2.5 h-2.5 rounded-full {{ $stat['color'] }}"></span>

                                </div>

                                <p class="mt-3 text-3xl font-bold {{ $stat['text'] }}">
                                    {{ number_format($stat['value']) }}
                                </p>

                                <div class="mt-4 h-1.5 bg-white/80 rounded-full overflow-hidden">

                                    <div class="h-full {{ $stat['color'] }} rounded-full"
                                         style="width: {{ $totalLinkCount > 0 ? min(100, ($stat['value'] / $totalLinkCount) * 100) : 0 }}%">
                                    </div>

                                </div>

                                <p class="text-xs text-slate-400 mt-2">
                                    {{ $totalLinkCount > 0 ? number_format(($stat['value'] / $totalLinkCount) * 100, 1) : '0.0' }}% of monitored links
                                </p>

                            </div>

                        @endforeach

                    </div>

                </div>


                {{-- =================================================
                     UPCOMING TRAININGS + RECENT LINKS
                ================================================== --}}

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">


                    {{-- UPCOMING TRAININGS --}}

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

                        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">

                            <div>
                                <h3 class="font-bold text-slate-900">
                                    Upcoming Trainings
                                </h3>

                                <p class="text-xs text-slate-500 mt-1">
                                    Next scheduled training sessions.
                                </p>
                            </div>

                            <a href="{{ route('trainings.index') }}"
                               class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                View all →
                            </a>

                        </div>


                        <div class="px-6">

                            @forelse ($upcomingTrainingList as $training)

                                <div class="py-4 border-b border-slate-100 last:border-0">

                                    <div class="flex gap-4">

                                        <div class="flex-shrink-0 w-12 h-12 rounded-xl bg-indigo-50 flex flex-col items-center justify-center text-indigo-700">

                                            <span class="text-xs font-bold">
                                                {{ $training->training_date?->format('d') ?? '--' }}
                                            </span>

                                            <span class="text-[10px] font-semibold uppercase">
                                                {{ $training->training_date?->format('M') ?? 'TBA' }}
                                            </span>

                                        </div>


                                        <div class="min-w-0 flex-1">

                                            <a href="{{ route('trainings.show', $training) }}"
                                               class="block font-semibold text-sm text-slate-900 hover:text-indigo-600 truncate">

                                                {{ $training->title }}

                                            </a>

                                            <p class="text-xs text-slate-500 mt-1">

                                                {{ $training->training_date?->format('d M Y') ?? 'Date not set' }}

                                                @if ($training->start_time)
                                                    · {{ substr($training->start_time, 0, 5) }}
                                                @endif

                                            </p>

                                            @if ($training->organization)

                                                <p class="text-xs text-slate-400 mt-1">
                                                    {{ $training->organization->name }}
                                                </p>

                                            @endif

                                        </div>


                                        <div class="flex-shrink-0">

                                            @php
                                                $trainingStatusClasses = [
                                                    'completed' => 'bg-emerald-50 text-emerald-700',
                                                    'cancelled' => 'bg-red-50 text-red-700',
                                                    'ongoing' => 'bg-amber-50 text-amber-700',
                                                ];

                                                $statusClass = $trainingStatusClasses[$training->status]
                                                    ?? 'bg-indigo-50 text-indigo-700';
                                            @endphp

                                            <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $statusClass }}">
                                                {{ ucfirst($training->status) }}
                                            </span>

                                        </div>

                                    </div>

                                </div>

                            @empty

                                <div class="py-12 text-center">

                                    <p class="text-sm font-medium text-slate-600">
                                        No upcoming trainings
                                    </p>

                                    <p class="text-xs text-slate-400 mt-1">
                                        Scheduled sessions will appear here.
                                    </p>

                                </div>

                            @endforelse

                        </div>

                    </div>


                    {{-- RECENT LINK ACTIVITY --}}

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

                        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">

                            <div>
                                <h3 class="font-bold text-slate-900">
                                    Recent Link Activity
                                </h3>

                                <p class="text-xs text-slate-500 mt-1">
                                    Recently monitored external links.
                                </p>
                            </div>

                            <a href="{{ route('link-health.index') }}"
                               class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                View all →
                            </a>

                        </div>


                        <div class="px-6">

                            @forelse ($recentLinks as $link)

                                <div class="py-4 border-b border-slate-100 last:border-0">

                                    <div class="flex items-start justify-between gap-3">

                                        <div class="min-w-0">

                                            <p class="font-semibold text-sm text-slate-900">
                                                {{ $link->title }}
                                            </p>

                                            <p class="text-xs text-slate-500 mt-1 break-all">
                                                {{ $link->url }}
                                            </p>

                                            @if ($link->training)

                                                <p class="text-xs text-slate-400 mt-1">
                                                    Training: {{ $link->training->title }}
                                                </p>

                                            @endif

                                        </div>


                                        @php
                                            $linkStatusClasses = [
                                                'active' => 'bg-emerald-50 text-emerald-700',
                                                'broken' => 'bg-red-50 text-red-700',
                                                'expired_archived' => 'bg-amber-50 text-amber-700',
                                            ];

                                            $linkStatusClass = $linkStatusClasses[$link->status]
                                                ?? 'bg-slate-100 text-slate-700';
                                        @endphp

                                        <span class="flex-shrink-0 inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $linkStatusClass }}">
                                            {{ ucfirst(str_replace('_', ' ', $link->status)) }}
                                        </span>

                                    </div>

                                </div>

                            @empty

                                <div class="py-12 text-center">

                                    <p class="text-sm font-medium text-slate-600">
                                        No link activity yet
                                    </p>

                                    <p class="text-xs text-slate-400 mt-1">
                                        Monitored links will appear here.
                                    </p>

                                </div>

                            @endforelse

                        </div>

                    </div>

                </div>


                {{-- =================================================
                     RECENT AUDIT CHANGES
                ================================================== --}}

                @if ($recentVersions->isNotEmpty())

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-8">

                        <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

                            <div>

                                <h3 class="font-bold text-slate-900">
                                    Recent Recorded Changes
                                </h3>

                                <p class="text-xs text-slate-500 mt-1">
                                    Latest versioned changes across the system.
                                </p>

                            </div>

                            <a href="{{ route('audit-trail.index') }}"
                               class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                                Full audit trail →
                            </a>

                        </div>


                        <div class="divide-y divide-slate-100">

                            @foreach ($recentVersions as $version)

                                <div class="px-6 py-4 flex items-center gap-4 hover:bg-slate-50 transition">

                                    <div class="flex-shrink-0 h-10 w-10 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600">

                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>

                                    </div>


                                    <div class="min-w-0 flex-1">

                                        <p class="font-semibold text-sm text-slate-900">
                                            {{ $version->record_type_label }}
                                            · {{ $version->record_title ?? 'Record #'.$version->versionable_id }}
                                        </p>

                                        <div class="flex flex-wrap items-center gap-2 mt-1">

                                            <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                                {{ $version->event_label }}
                                            </span>

                                            <span class="text-xs text-slate-400">
                                                v{{ $version->version_number }}
                                            </span>

                                            <span class="text-xs text-slate-400">
                                                {{ $version->user_name ?? 'System' }}
                                            </span>

                                            <span class="text-xs text-slate-400">
                                                {{ $version->created_at?->diffForHumans() }}
                                            </span>

                                        </div>

                                    </div>


                                    <a href="{{ route('audit-trail.show', $version) }}"
                                       class="flex-shrink-0 text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                        Details →
                                    </a>

                                </div>

                            @endforeach

                        </div>

                    </div>

                @endif


                {{-- =================================================
                     QUICK ACTIONS
                ================================================== --}}

                @if ($managementUser)

                    <div class="bg-slate-950 rounded-2xl shadow-lg p-6 sm:p-8 mb-8">

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">

                            <div>

                                <p class="text-xs font-semibold uppercase tracking-widest text-indigo-300">
                                    Productivity
                                </p>

                                <h3 class="text-xl font-bold text-white mt-1">
                                    Quick Actions
                                </h3>

                                <p class="text-sm text-slate-400 mt-1">
                                    Access your frequently used management tools.
                                </p>

                            </div>

                        </div>


                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">


                            <a href="{{ route('trainings.create') }}"
                               class="group flex items-center gap-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 p-4 transition">

                                <div class="h-10 w-10 rounded-lg bg-white/15 flex items-center justify-center text-white text-xl">
                                    +
                                </div>

                                <div>
                                    <p class="text-sm font-bold text-white">
                                        Create Training
                                    </p>

                                    <p class="text-xs text-indigo-100">
                                        Add a new session
                                    </p>
                                </div>

                            </a>


                            <a href="{{ route('participants.create') }}"
                               class="group flex items-center gap-3 rounded-xl bg-white/10 hover:bg-white/20 p-4 transition">

                                <div class="h-10 w-10 rounded-lg bg-white/10 flex items-center justify-center text-white">

                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M18 9v6m3-3h-6m-2 5H5a2 2 0 01-2-2v-1a5 5 0 0110 0v1a2 2 0 01-2 2zm3-11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>

                                </div>

                                <div>
                                    <p class="text-sm font-bold text-white">
                                        Add Participant
                                    </p>

                                    <p class="text-xs text-slate-400">
                                        Register a participant
                                    </p>
                                </div>

                            </a>


                            <a href="{{ route('calendar.index') }}"
                               class="group flex items-center gap-3 rounded-xl bg-white/10 hover:bg-white/20 p-4 transition">

                                <div class="h-10 w-10 rounded-lg bg-white/10 flex items-center justify-center text-white">

                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>

                                </div>

                                <div>
                                    <p class="text-sm font-bold text-white">
                                        Open Calendar
                                    </p>

                                    <p class="text-xs text-slate-400">
                                        Manage training events
                                    </p>
                                </div>

                            </a>


                            <a href="{{ route('link-health.index') }}"
                               class="group flex items-center gap-3 rounded-xl bg-white/10 hover:bg-white/20 p-4 transition">

                                <div class="h-10 w-10 rounded-lg bg-white/10 flex items-center justify-center text-white">

                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>

                                </div>

                                <div>
                                    <p class="text-sm font-bold text-white">
                                        Check Link Health
                                    </p>

                                    <p class="text-xs text-slate-400">
                                        Monitor evidence links
                                    </p>
                                </div>

                            </a>

                        </div>

                    </div>

                @endif

            @endif


            {{-- =====================================================
                 FOOTER
            ====================================================== --}}

            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 py-5 border-t border-slate-200">

                <p class="text-xs text-slate-400">
                    Training Check · Training Management & Audit System
                </p>

                <p class="text-xs text-slate-400">
                    {{ now()->format('d M Y') }}
                </p>

            </div>

        </div>

    </div>


    {{-- =========================================================
         INTERACTIVE CHARTS
    ========================================================== --}}

    @unless ($isLearner)

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

        <script>
            document.addEventListener('DOMContentLoaded', function () {

                if (typeof Chart === 'undefined') {
                    console.warn('Chart.js could not be loaded.');
                    return;
                }

                Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
                Chart.defaults.color = '#64748b';

                const linkCanvas = document.getElementById('linkHealthChart');

                if (linkCanvas) {

                    new Chart(linkCanvas, {
                        type: 'doughnut',

                        data: {
                            labels: [
                                'Active',
                                'Broken',
                                'Expired / Archived',
                                'Unknown'
                            ],

                            datasets: [{
                                data: [
                                    @json((int) $activeLinks),
                                    @json((int) $brokenLinks),
                                    @json((int) $expiredLinks),
                                    @json((int) $unknownLinks)
                                ],

                                backgroundColor: [
                                    '#10b981',
                                    '#ef4444',
                                    '#f59e0b',
                                    '#94a3b8'
                                ],

                                borderWidth: 0,
                                hoverOffset: 8
                            }]
                        },

                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '72%',

                            plugins: {
                                legend: {
                                    display: false
                                },

                                tooltip: {
                                    enabled: true
                                }
                            }
                        }
                    });

                }


                const auditCanvas = document.getElementById('auditChart');

                if (auditCanvas) {

                    new Chart(auditCanvas, {
                        type: 'bar',

                        data: {
                            labels: [
                                'Evidence',
                                'Vault Items',
                                'Snapshots',
                                'Recorded Changes'
                            ],

                            datasets: [{
                                label: 'Records',

                                data: [
                                    @json((int) $totalEvidence),
                                    @json((int) $vaultItems),
                                    @json((int) $archivedSnapshots),
                                    @json((int) $recordedChanges)
                                ],

                                backgroundColor: [
                                    '#6366f1',
                                    '#0ea5e9',
                                    '#10b981',
                                    '#8b5cf6'
                                ],

                                borderRadius: 7,
                                maxBarThickness: 45
                            }]
                        },

                        options: {
                            responsive: true,
                            maintainAspectRatio: false,

                            plugins: {
                                legend: {
                                    display: false
                                }
                            },

                            scales: {
                                x: {
                                    grid: {
                                        display: false
                                    },

                                    border: {
                                        display: false
                                    }
                                },

                                y: {
                                    beginAtZero: true,

                                    ticks: {
                                        precision: 0
                                    },

                                    grid: {
                                        color: '#f1f5f9'
                                    },

                                    border: {
                                        display: false
                                    }
                                }
                            }
                        }
                    });

                }

            });
        </script>

    @endunless

</x-app-layout>
