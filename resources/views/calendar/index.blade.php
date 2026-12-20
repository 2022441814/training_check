<x-app-layout>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

            {{-- Header --}}
            <div class="mb-6 flex items-center justify-between">

                <div>
                    <h2 class="text-2xl font-bold text-gray-800">
                        Calendar
                    </h2>

                    <p class="mt-1 text-sm text-gray-600">
                        Training schedule and calendar integration events
                    </p>
                </div>

                <a
                    href="{{ route('trainings.create') }}"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    + Create Training
                </a>

            </div>


            {{-- Month Navigation --}}
            <div class="mb-6 flex items-center justify-between rounded-lg bg-white p-4 shadow">

                <a
                    href="{{ route('calendar.index', ['month' => $previousMonth]) }}"
                    class="rounded-lg border px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    ← Previous
                </a>

                <div class="text-lg font-semibold text-gray-800">
                    {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}
                </div>

                <a
                    href="{{ route('calendar.index', ['month' => $nextMonth]) }}"
                    class="rounded-lg border px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    Next →
                </a>

            </div>


            {{-- Summary Cards --}}
            <div
                class="mb-8 grid gap-6"
                style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));"
            >

                {{-- Trainings --}}
                <div class="rounded-lg bg-white p-6 shadow">

                    <p class="text-sm font-medium text-gray-500">
                        Trainings This Month
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ $trainings->count() }}
                    </p>

                </div>


                {{-- Calendar Events --}}
                <div class="rounded-lg bg-white p-6 shadow">

                    <p class="text-sm font-medium text-gray-500">
                        Calendar Events
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ $calendarEvents->count() }}
                    </p>

                </div>


                {{-- Integration --}}
                <div class="rounded-lg bg-white p-6 shadow">

                    <p class="text-sm font-medium text-gray-500">
                        Google / Microsoft
                    </p>

                    <p class="mt-2 text-sm font-semibold text-gray-600">
                        Integration Ready
                    </p>

                </div>

            </div>


            {{-- Training Schedule --}}
            <div class="overflow-hidden rounded-lg bg-white shadow">

                <div class="border-b px-6 py-4">

                    <h3 class="text-lg font-semibold text-gray-800">
                        Training Schedule
                    </h3>

                </div>


                @if ($trainings->isEmpty())

                    <div class="px-6 py-10 text-center text-gray-500">
                        No trainings scheduled for this month.
                    </div>

                @else

                    <div class="divide-y">

                        @foreach ($trainings as $training)

                            <div class="px-6 py-5 hover:bg-gray-50">

                                <div
                                    class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
                                >

                                    {{-- Training Information --}}
                                    <div>

                                        <div class="flex items-center gap-3">

                                            <h4 class="font-semibold text-gray-900">
                                                {{ $training->title }}
                                            </h4>

                                            <span
                                                class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-medium text-indigo-700"
                                            >
                                                {{ ucfirst($training->status) }}
                                            </span>

                                        </div>


                                        {{-- Date / Time / Location --}}
                                        <div class="mt-2 text-sm text-gray-600">

                                            <span>
                                                📅
                                                {{ $training->training_date->format('d M Y') }}
                                            </span>


                                            @if ($training->start_time)

                                                <span class="ml-4">
                                                    🕐
                                                    {{ substr($training->start_time, 0, 5) }}

                                                    @if ($training->end_time)
                                                        -
                                                        {{ substr($training->end_time, 0, 5) }}
                                                    @endif
                                                </span>

                                            @endif


                                            @if ($training->location)

                                                <span class="ml-4">
                                                    📍
                                                    {{ $training->location }}
                                                </span>

                                            @endif

                                        </div>


                                        {{-- Organization --}}
                                        @if ($training->organization)

                                            <p class="mt-1 text-sm text-gray-500">
                                                Organization:
                                                {{ $training->organization->name }}
                                            </p>

                                        @endif

                                    </div>


                                    {{-- Actions --}}
                                    <div class="flex flex-wrap gap-2">

                                        {{-- View Training --}}
                                        <a
                                            href="{{ route('trainings.show', $training) }}"
                                            class="inline-flex rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                                        >
                                            View Training
                                        </a>


                                        {{-- Add To Calendar --}}
                                        <form
                                            method="POST"
                                            action="{{ route('calendar.training.event', $training) }}"
                                        >

                                            @csrf

                                            <button
                                                type="submit"
                                                class="inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                                            >
                                                Add to Calendar
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </div>

                        @endforeach

                    </div>

                @endif

            </div>


            {{-- Calendar Integration Events --}}
            <div class="mt-8 overflow-hidden rounded-lg bg-white shadow">

                <div class="border-b px-6 py-4">

                    <h3 class="text-lg font-semibold text-gray-800">
                        Calendar Integration Events
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Events created or synchronized with external calendar providers.
                    </p>

                </div>


                @if ($calendarEvents->isEmpty())

                    <div class="px-6 py-10 text-center text-gray-500">
                        No external calendar events have been synchronized yet.
                    </div>

                @else

                    <div class="divide-y">

                        @foreach ($calendarEvents as $event)

                            <div class="px-6 py-5">

                                <div
                                    class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between"
                                >

                                    {{-- Event Information --}}
                                    <div>

                                        <h4 class="font-semibold text-gray-900">
                                            {{ $event->title }}
                                        </h4>


                                        <p class="mt-1 text-sm text-gray-600">

                                            {{ $event->event_date->format('d M Y') }}

                                            @if ($event->start_time)
                                                · {{ substr($event->start_time, 0, 5) }}
                                            @endif

                                            @if ($event->end_time)
                                                - {{ substr($event->end_time, 0, 5) }}
                                            @endif

                                        </p>


                                        @if ($event->location)

                                            <p class="mt-1 text-xs text-gray-500">
                                                📍 {{ $event->location }}
                                            </p>

                                        @endif


                                        @if ($event->provider)

                                            <p class="mt-1 text-xs text-gray-500">
                                                Provider:
                                                {{ ucfirst($event->provider) }}
                                            </p>

                                        @endif


                                        @if ($event->synced_at)

                                            <p class="mt-1 text-xs text-gray-500">
                                                Last synced:
                                                {{ $event->synced_at->format('d M Y H:i:s') }}
                                            </p>

                                        @endif


                                        @if ($event->sync_error)

                                            <p class="mt-2 text-sm text-red-600">
                                                Sync error:
                                                {{ $event->sync_error }}
                                            </p>

                                        @endif

                                    </div>


                                    {{-- Event Status --}}
                                    <div>

                                        @php
                                            $statusClasses = match ($event->status) {
                                                'synced' => 'bg-green-100 text-green-700',
                                                'failed' => 'bg-red-100 text-red-700',
                                                'cancelled' => 'bg-gray-200 text-gray-700',
                                                default => 'bg-yellow-100 text-yellow-700',
                                            };
                                        @endphp

                                        <span
                                            class="rounded-full px-3 py-1 text-xs font-medium {{ $statusClasses }}"
                                        >
                                            {{ ucfirst($event->status) }}
                                        </span>

                                    </div>

                                </div>

                            </div>

                        @endforeach

                    </div>

                @endif

            </div>

        </div>
    </div>

</x-app-layout>
