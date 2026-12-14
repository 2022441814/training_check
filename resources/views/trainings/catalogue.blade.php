<x-app-layout>

    <x-slot name="header">

        <div class="flex items-center justify-between">

            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Training Catalogue
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Upcoming trainings that are open for self-enrolment. Sessions that
                    are already full stay listed so you can see when a place frees up.
                </p>
            </div>

            <a href="{{ route('trainings.index') }}"
                class="inline-flex items-center px-4 py-2 bg-white border border-gray-200
                       rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest
                       hover:bg-gray-50">
                My Trainings
            </a>

        </div>

    </x-slot>

    <div class="py-8 bg-gradient-to-b from-gray-50 to-gray-100 min-h-screen">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-6 bg-green-50 border border-green-200 text-green-700
                            px-4 py-3 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 bg-red-50 border border-red-200 text-red-700
                            px-4 py-3 rounded-lg">
                    {{ session('error') }}
                </div>
            @endif

            @if (auth()->user()->organization === null)
                <div class="mb-6 bg-amber-50 border border-amber-200 text-amber-800
                            px-4 py-3 rounded-lg text-sm">
                    Your account is not assigned to an organization yet, so only shared
                    programmes are listed. Ask an administrator to assign your organization
                    to see its full catalogue.
                </div>
            @endif

            @if ($trainings->count())

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

                    @foreach ($trainings as $training)

                        @php
                            $isEnrolled = in_array($training->id, $enrolledTrainingIds);
                            $own = $isEnrolled ? $training->participantFor(auth()->user()) : null;
                        @endphp

                        <div class="bg-white rounded-xl shadow-sm border border-gray-100
                                    flex flex-col overflow-hidden">

                            <div class="p-5 border-b border-gray-100">

                                <div class="flex items-center justify-between gap-3">

                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                        {{ $training->status === 'ongoing' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800' }}">
                                        {{ ucfirst($training->status) }}
                                    </span>

                                    @if ($isEnrolled)
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                                     bg-emerald-100 text-emerald-800">
                                            Registered
                                        </span>
                                    @elseif ($training->isFull())
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                                     bg-rose-100 text-rose-800">
                                            Fully booked
                                        </span>
                                    @endif

                                </div>

                                <h3 class="mt-3 font-semibold text-gray-900 leading-snug">
                                    {{ $training->title }}
                                </h3>

                                <p class="mt-1 text-xs text-gray-500">
                                    {{ $training->organization?->name ?? 'Shared programme' }}
                                    @if ($training->reference_code)
                                        &middot; {{ $training->reference_code }}
                                    @endif
                                </p>

                            </div>

                            <div class="p-5 flex-1">

                                <dl class="space-y-2 text-sm text-gray-700">

                                    <div class="flex items-start gap-2">
                                        <dt class="w-24 shrink-0 text-xs uppercase tracking-wide text-gray-500 pt-0.5">
                                            Date
                                        </dt>
                                        <dd class="font-medium">
                                            {{ $training->training_date?->format('d M Y') }}
                                            @if ($training->start_time)
                                                <span class="text-gray-500 font-normal">
                                                    {{ substr((string) $training->start_time, 0, 5) }}
                                                    @if ($training->end_time)
                                                        &ndash; {{ substr((string) $training->end_time, 0, 5) }}
                                                    @endif
                                                </span>
                                            @endif
                                        </dd>
                                    </div>

                                    @if ($training->location)
                                        <div class="flex items-start gap-2">
                                            <dt class="w-24 shrink-0 text-xs uppercase tracking-wide text-gray-500 pt-0.5">
                                                Location
                                            </dt>
                                            <dd>{{ $training->location }}</dd>
                                        </div>
                                    @endif

                                    @if ($training->trainer)
                                        <div class="flex items-start gap-2">
                                            <dt class="w-24 shrink-0 text-xs uppercase tracking-wide text-gray-500 pt-0.5">
                                                Trainer
                                            </dt>
                                            <dd>{{ $training->trainer }}</dd>
                                        </div>
                                    @endif

                                    @if ($training->department)
                                        <div class="flex items-start gap-2">
                                            <dt class="w-24 shrink-0 text-xs uppercase tracking-wide text-gray-500 pt-0.5">
                                                Department
                                            </dt>
                                            <dd>{{ $training->department }}</dd>
                                        </div>
                                    @endif

                                    <div class="flex items-start gap-2">
                                        <dt class="w-24 shrink-0 text-xs uppercase tracking-wide text-gray-500 pt-0.5">
                                            Places
                                        </dt>
                                        <dd class="font-medium {{ $training->isFull() && ! $isEnrolled ? 'text-rose-700' : '' }}">
                                            @if (! $training->hasCapacityLimit())
                                                Unlimited
                                            @elseif ($training->remainingPlaces() === 0)
                                                Fully booked
                                                <span class="block text-xs font-normal text-gray-500">
                                                    {{ $training->capacity }} of {{ $training->capacity }} places taken
                                                </span>
                                            @else
                                                {{ $training->remainingPlaces() }} of {{ $training->capacity }} places left
                                            @endif
                                        </dd>
                                    </div>

                                </dl>

                                @if ($training->description)
                                    <p class="mt-4 text-sm text-gray-600">
                                        {{ \Illuminate\Support\Str::limit($training->description, 160) }}
                                    </p>
                                @endif

                            </div>

                            <div class="px-5 py-4 bg-gray-50 border-t border-gray-100">

                                @if ($isEnrolled)

                                    <div class="flex items-center justify-between gap-3">

                                        <a href="{{ route('trainings.show', $training) }}"
                                            class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                            View details
                                        </a>

                                        @if ($own && $own->pivot->attendance_status === 'registered' && ! $training->hasStarted())
                                            <form method="POST"
                                                action="{{ route('trainings.cancel-enrolment', $training) }}">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                    class="inline-flex items-center px-3 py-2 bg-white border border-red-200
                                                           text-red-700 rounded-lg text-xs font-semibold uppercase
                                                           tracking-widest hover:bg-red-50">
                                                    Cancel place
                                                </button>
                                            </form>
                                        @endif

                                    </div>

                                @elseif ($training->isFull())

                                    <div class="flex items-center justify-between gap-3">
                                        <a href="{{ route('trainings.show', $training) }}"
                                            class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                            View details
                                        </a>

                                        <button type="button" disabled
                                            aria-disabled="true"
                                            class="inline-flex items-center px-3 py-2 bg-gray-100 text-gray-500
                                                   border border-gray-200 rounded-lg text-xs font-semibold uppercase
                                                   tracking-widest cursor-not-allowed">
                                            Fully booked
                                        </button>
                                    </div>

                                    <p class="mt-2 text-xs text-gray-500">
                                        All places are taken. A place can open up again if someone cancels.
                                    </p>

                                @else

                                    <form method="POST"
                                        action="{{ route('trainings.enrol', $training) }}">
                                        @csrf

                                        <button type="submit"
                                            class="w-full inline-flex items-center justify-center px-4 py-2
                                                   bg-indigo-600 text-white rounded-lg text-sm font-semibold
                                                   hover:bg-indigo-700">
                                            Reserve my place
                                        </button>
                                    </form>

                                @endif

                            </div>

                        </div>

                    @endforeach

                </div>

                <div class="mt-6">
                    {{ $trainings->links() }}
                </div>

            @else

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">

                    <div class="text-4xl mb-3">
                        🗓️
                    </div>

                    <h3 class="font-semibold text-gray-800">
                        No open trainings right now
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        New sessions appear here as soon as a coordinator opens registration.
                    </p>

                </div>

            @endif

        </div>

    </div>

</x-app-layout>
