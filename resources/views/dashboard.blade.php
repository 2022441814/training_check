<x-app-layout>

    <x-slot name="header">

        <div class="flex flex-col gap-1">

            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Training Check Dashboard
            </h2>

            <p class="text-sm text-gray-500">
                Training records, evidence, calendar events, archive status and
                audit readiness at a glance.
            </p>

        </div>

    </x-slot>

    @if (auth()->user()->isUser())

        {{--
            Learners get a deliberately small dashboard: only their own
            participation records and the calendar feed. Showing staff
            metrics here would expose navigation they cannot use.
        --}}

        <div class="py-8">

            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                    <div class="p-6">

                        <h3 class="text-lg font-semibold text-gray-900">
                            My training records
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            You can see the trainings you are registered for and your own
                            attendance and certificate status.
                        </p>

                        @if ($recentTrainings->isEmpty())

                            <div class="mt-5 rounded-lg border border-dashed border-gray-200 bg-gray-50 p-6 text-sm text-gray-500">
                                You are not registered for any training yet.
                            </div>

                        @else

                            <div class="mt-5 overflow-x-auto">

                                <table class="min-w-full divide-y divide-gray-200 text-sm">

                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Training</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Date</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                                            <th class="px-4 py-3"></th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        @foreach ($recentTrainings as $training)
                                            <tr>
                                                <td class="px-4 py-3 font-medium text-gray-900">{{ $training->title }}</td>
                                                <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ $training->training_date?->format('d M Y') ?? '-' }}</td>
                                                <td class="px-4 py-3">
                                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                                        {{ ucfirst($training->status) }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-right">
                                                    <a href="{{ route('trainings.show', $training) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                                        View
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>

                                </table>

                            </div>

                        @endif

                    </div>

                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                    <div class="p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Calendar feed</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Subscribe to your training dates in Google Calendar, Outlook or Apple Calendar.
                            </p>
                        </div>

                        <a href="{{ route('calendar.settings') }}" class="inline-flex flex-shrink-0 items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Calendar settings
                        </a>

                    </div>

                </div>

            </div>

        </div>

    @else


    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">


            {{-- =========================================================
                 MAIN STATISTICS
            ========================================================== --}}

            <div
                class="grid gap-6 mb-8"
                style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));"
            >

                {{-- Total Trainings --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-lg p-6">

                    <p class="text-sm font-medium text-gray-500">
                        Total Trainings
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ $totalTrainings }}
                    </p>

                    <p class="mt-2 text-xs text-gray-500">
                        {{ $upcomingTrainings }} upcoming
                    </p>

                </div>


                {{-- Participants --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-lg p-6">

                    <p class="text-sm font-medium text-gray-500">
                        Participants
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ $totalParticipants }}
                    </p>

                    <p class="mt-2 text-xs text-gray-500">
                        Registered participants
                    </p>

                </div>


                {{-- Evidence --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-lg p-6">

                    <p class="text-sm font-medium text-gray-500">
                        Evidence
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ $totalEvidence }}
                    </p>

                    <p class="mt-2 text-xs text-gray-500">
                        Archived evidence records
                    </p>

                </div>


                {{-- Calendar --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-lg p-6">

                    <p class="text-sm font-medium text-gray-500">
                        Calendar Events
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ $calendarEvents }}
                    </p>

                    <p class="mt-2 text-xs text-gray-500">
                        Internal calendar events
                    </p>

                </div>

            </div>


            {{-- =========================================================
                 AUDIT READINESS
            ========================================================== --}}

            <div class="mb-8">

                <div class="flex items-center justify-between mb-4">

                    <div>

                        <h3 class="text-lg font-semibold text-gray-900">
                            Audit Readiness
                        </h3>

                        <p class="text-sm text-gray-500">
                            Evidence, snapshots and recorded changes available to an auditor.
                        </p>

                    </div>

                    <a
                        href="{{ route('reports.index') }}"
                        class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                    >
                        Audit reports
                    </a>

                </div>


                <div
                    class="grid gap-6"
                    style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));"
                >

                    {{-- Vault items --}}
                    <a
                        href="{{ route('vault.index') }}"
                        class="bg-white shadow-sm rounded-lg p-5 hover:shadow-md transition"
                    >
                        <p class="text-sm text-gray-500">
                            Vault Items
                        </p>

                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ $vaultItems }}
                        </p>

                        <p class="mt-2 text-xs text-gray-500">
                            {{ $totalEvidence }} {{ \Illuminate\Support\Str::plural('file', $totalEvidence) }} · {{ $archivedSnapshots }} {{ \Illuminate\Support\Str::plural('snapshot', $archivedSnapshots) }}
                        </p>

                    </a>


                    {{-- Snapshots --}}
                    <a
                        href="{{ route('vault.index', ['tab' => 'archives']) }}"
                        class="bg-white shadow-sm rounded-lg p-5 hover:shadow-md transition"
                    >
                        <p class="text-sm text-gray-500">
                            Archived Snapshots
                        </p>

                        <p class="mt-2 text-2xl font-bold text-indigo-600">
                            {{ $archivedSnapshots }}
                        </p>

                        <p class="mt-2 text-xs text-gray-500">
                            Immutable copies stored in the vault
                        </p>

                    </a>


                    {{-- Links at risk --}}
                    <a
                        href="{{ route('link-health.index') }}"
                        class="bg-white shadow-sm rounded-lg p-5 hover:shadow-md transition"
                    >
                        <p class="text-sm text-gray-500">
                            Links at Risk
                        </p>

                        <p class="mt-2 text-2xl font-bold {{ $linksAtRisk > 0 ? 'text-red-600' : 'text-green-600' }}">
                            {{ $linksAtRisk }}
                        </p>

                        <p class="mt-2 text-xs text-gray-500">
                            Broken and never archived
                        </p>

                    </a>


                    {{-- Recorded changes --}}
                    <a
                        href="{{ route('audit-trail.index') }}"
                        class="bg-white shadow-sm rounded-lg p-5 hover:shadow-md transition"
                    >
                        <p class="text-sm text-gray-500">
                            Recorded Changes
                        </p>

                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ $recordedChanges }}
                        </p>

                        <p class="mt-2 text-xs text-gray-500">
                            Versioned revisions on record
                        </p>

                    </a>

                </div>

            </div>


            {{-- =========================================================
                 RECENT CHANGES
            ========================================================== --}}

            @if ($recentVersions->isNotEmpty())

                <div class="bg-white shadow-sm rounded-lg mb-8">

                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">

                        <h3 class="text-lg font-semibold text-gray-900">
                            Recent Recorded Changes
                        </h3>

                        <a
                            href="{{ route('audit-trail.index') }}"
                            class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                        >
                            Full audit trail
                        </a>

                    </div>

                    <ul class="divide-y divide-gray-100">

                        @foreach ($recentVersions as $version)

                            <li class="px-6 py-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">

                                <span class="font-medium text-gray-900">
                                    {{ $version->record_type_label }}
                                    · {{ $version->record_title ?? 'Record #'.$version->versionable_id }}
                                </span>

                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                    {{ $version->event_label }}
                                </span>

                                <span class="text-xs text-gray-500">
                                    v{{ $version->version_number }}
                                    · {{ $version->user_name ?? 'System' }}
                                    · {{ $version->created_at?->diffForHumans() }}
                                </span>

                                <a
                                    href="{{ route('audit-trail.show', $version) }}"
                                    class="ml-auto text-xs font-medium text-indigo-600 hover:text-indigo-800"
                                >
                                    Details
                                </a>

                            </li>

                        @endforeach

                    </ul>

                </div>

            @endif


            {{-- =========================================================
                 LINK HEALTH
            ========================================================== --}}

            <div class="mb-8">

                <div class="flex items-center justify-between mb-4">

                    <div>

                        <h3 class="text-lg font-semibold text-gray-900">
                            Link Health
                        </h3>

                        <p class="text-sm text-gray-500">
                            Current status of monitored external evidence links.
                        </p>

                    </div>

                    <a
                        href="{{ route('link-health.index') }}"
                        class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                    >
                        View all
                    </a>

                </div>


                <div
                    class="grid gap-6"
                    style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));"
                >

                    {{-- Active --}}
                    <div class="bg-white shadow-sm rounded-lg p-5">

                        <p class="text-sm text-gray-500">
                            Active
                        </p>

                        <p class="mt-2 text-2xl font-bold text-green-600">
                            {{ $activeLinks }}
                        </p>

                    </div>


                    {{-- Broken --}}
                    <div class="bg-white shadow-sm rounded-lg p-5">

                        <p class="text-sm text-gray-500">
                            Broken
                        </p>

                        <p class="mt-2 text-2xl font-bold text-red-600">
                            {{ $brokenLinks }}
                        </p>

                    </div>


                    {{-- Expired --}}
                    <div class="bg-white shadow-sm rounded-lg p-5">

                        <p class="text-sm text-gray-500">
                            Expired / Archived
                        </p>

                        <p class="mt-2 text-2xl font-bold text-yellow-600">
                            {{ $expiredLinks }}
                        </p>

                    </div>


                    {{-- Unknown --}}
                    <div class="bg-white shadow-sm rounded-lg p-5">

                        <p class="text-sm text-gray-500">
                            Unknown
                        </p>

                        <p class="mt-2 text-2xl font-bold text-gray-600">
                            {{ $unknownLinks }}
                        </p>

                    </div>

                </div>

            </div>


            {{-- =========================================================
                 UPCOMING TRAININGS + RECENT LINKS
            ========================================================== --}}

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">


                {{-- Upcoming Trainings --}}
                <div class="bg-white shadow-sm rounded-lg p-6">

                    <div class="flex items-center justify-between mb-5">

                        <div>

                            <h3 class="text-lg font-semibold text-gray-900">
                                Upcoming Trainings
                            </h3>

                            <p class="text-sm text-gray-500">
                                Next scheduled training sessions.
                            </p>

                        </div>

                        <a
                            href="{{ route('trainings.index') }}"
                            class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                        >
                            View all
                        </a>

                    </div>


                    @forelse ($upcomingTrainingList as $training)

                        <div class="border-b last:border-b-0 py-4">

                            <div class="flex justify-between gap-4">

                                <div>

                                    <a
                                        href="{{ route('trainings.show', $training) }}"
                                        class="font-medium text-gray-900 hover:text-indigo-600"
                                    >
                                        {{ $training->title }}
                                    </a>

                                    <p class="text-sm text-gray-500 mt-1">

                                        {{ $training->training_date?->format('d M Y') }}

                                        @if ($training->start_time)
                                            · {{ substr($training->start_time, 0, 5) }}
                                        @endif

                                    </p>


                                    @if ($training->organization)

                                        <p class="text-xs text-gray-400 mt-1">
                                            {{ $training->organization->name }}
                                        </p>

                                    @endif

                                </div>


                                <span
                                    class="inline-flex h-fit px-2 py-1 rounded-full
                                           text-xs font-medium

                                    @if ($training->status === 'completed')
                                        bg-green-100 text-green-800

                                    @elseif ($training->status === 'cancelled')
                                        bg-red-100 text-red-800

                                    @elseif ($training->status === 'ongoing')
                                        bg-yellow-100 text-yellow-800

                                    @else
                                        bg-blue-100 text-blue-800
                                    @endif"
                                >
                                    {{ ucfirst($training->status) }}
                                </span>

                            </div>

                        </div>

                    @empty

                        <div class="py-8 text-center text-sm text-gray-500">
                            No upcoming trainings.
                        </div>

                    @endforelse

                </div>


                {{-- Recent Link Activity --}}
                <div class="bg-white shadow-sm rounded-lg p-6">

                    <div class="flex items-center justify-between mb-5">

                        <div>

                            <h3 class="text-lg font-semibold text-gray-900">
                                Recent Link Activity
                            </h3>

                            <p class="text-sm text-gray-500">
                                Recently monitored external links.
                            </p>

                        </div>

                        <a
                            href="{{ route('link-health.index') }}"
                            class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                        >
                            Link Health
                        </a>

                    </div>


                    @forelse ($recentLinks as $link)

                        <div class="border-b last:border-b-0 py-4">

                            <div class="flex justify-between gap-4">

                                <div>

                                    <p class="font-medium text-gray-900">
                                        {{ $link->title }}
                                    </p>

                                    <p class="text-sm text-gray-500 mt-1 break-all">
                                        {{ $link->url }}
                                    </p>

                                    @if ($link->training)

                                        <p class="text-xs text-gray-400 mt-1">
                                            {{ $link->training->title }}
                                        </p>

                                    @endif

                                </div>


                                <span
                                    class="inline-flex h-fit px-2 py-1 rounded-full
                                           text-xs font-medium whitespace-nowrap

                                    @if ($link->status === 'active')
                                        bg-green-100 text-green-800

                                    @elseif ($link->status === 'broken')
                                        bg-red-100 text-red-800

                                    @elseif ($link->status === 'expired_archived')
                                        bg-yellow-100 text-yellow-800

                                    @else
                                        bg-gray-100 text-gray-800
                                    @endif"
                                >
                                    {{ ucfirst(str_replace('_', ' ', $link->status)) }}
                                </span>

                            </div>

                        </div>

                    @empty

                        <div class="py-8 text-center text-sm text-gray-500">
                            No link activity yet.
                        </div>

                    @endforelse

                </div>

            </div>


            {{-- =========================================================
                 QUICK ACTIONS
                 ONLY MANAGEMENT ROLES CAN SEE THESE
            ========================================================== --}}

            @if (
                Auth::user()->isAdmin() ||
                Auth::user()->isTrainingCoordinator()
            )

                <div class="bg-white shadow-sm rounded-lg p-6 mb-8">

                    <div class="mb-5">

                        <h3 class="text-lg font-semibold text-gray-900">
                            Quick Actions
                        </h3>

                        <p class="text-sm text-gray-500 mt-1">
                            Common Training Check activities.
                        </p>

                    </div>


                    <div class="flex flex-wrap gap-3">


                        {{-- Create Training --}}
                        <a
                            href="{{ route('trainings.create') }}"
                            class="inline-flex items-center px-5 py-2.5
                                   bg-indigo-600 border border-transparent
                                   rounded-lg font-semibold text-xs text-white
                                   uppercase tracking-widest
                                   hover:bg-indigo-700
                                   focus:bg-indigo-700
                                   active:bg-indigo-800
                                   focus:outline-none
                                   focus:ring-2
                                   focus:ring-indigo-500
                                   focus:ring-offset-2
                                   transition"
                        >
                            Create Training
                        </a>


                        {{-- Add Participant --}}
                        <a
                            href="{{ route('participants.create') }}"
                            class="inline-flex items-center px-5 py-2.5
                                   bg-gray-800 border border-transparent
                                   rounded-lg font-semibold text-xs text-white
                                   uppercase tracking-widest
                                   hover:bg-gray-700
                                   focus:bg-gray-700
                                   active:bg-gray-900
                                   focus:outline-none
                                   focus:ring-2
                                   focus:ring-gray-500
                                   focus:ring-offset-2
                                   transition"
                        >
                            Add Participant
                        </a>


                        {{-- Calendar --}}
                        <a
                            href="{{ route('calendar.index') }}"
                            class="inline-flex items-center px-5 py-2.5
                                   bg-white border border-gray-300
                                   rounded-lg font-semibold text-xs text-gray-700
                                   uppercase tracking-widest
                                   hover:bg-gray-50
                                   focus:outline-none
                                   focus:ring-2
                                   focus:ring-indigo-500
                                   focus:ring-offset-2
                                   transition"
                        >
                            Open Calendar
                        </a>


                        {{-- Link Health --}}
                        <a
                            href="{{ route('link-health.index') }}"
                            class="inline-flex items-center px-5 py-2.5
                                   bg-white border border-gray-300
                                   rounded-lg font-semibold text-xs text-gray-700
                                   uppercase tracking-widest
                                   hover:bg-gray-50
                                   focus:outline-none
                                   focus:ring-2
                                   focus:ring-indigo-500
                                   focus:ring-offset-2
                                   transition"
                        >
                            Check Link Health
                        </a>

                    </div>

                </div>

            @endif


        </div>

    </div>

    @endif

</x-app-layout>
