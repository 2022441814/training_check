<x-app-layout>

    <x-slot name="header">

        <div class="flex flex-wrap items-center justify-between gap-3">

            <div>

                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $participant->name }}
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Participant profile, training attendance and certification record.
                </p>

            </div>

            <div class="flex flex-wrap items-center gap-2">

                @if (
                    Auth::user()->isAdmin() ||
                    Auth::user()->isTrainingCoordinator()
                )
                    <a
                        href="{{ route('participants.edit', $participant) }}"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent
                               rounded-lg font-semibold text-xs text-white uppercase tracking-widest
                               hover:bg-indigo-700 focus:outline-none focus:ring-2
                               focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Edit Participant
                    </a>
                @endif

                <a
                    href="{{ route('participants.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-100 border border-transparent
                           rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest
                           hover:bg-gray-200"
                >
                    Back
                </a>

            </div>

        </div>

    </x-slot>


    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Success message --}}
            @if (session('success'))

                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                    {{ session('success') }}
                </div>

            @endif


            @php
                $trainings = $participant->trainings;

                $totalTrainings = $trainings->count();

                $attended = $trainings
                    ->filter(fn ($training) => in_array(
                        $training->pivot->attendance_status,
                        ['present', 'late'],
                        true
                    ))
                    ->count();

                $absent = $trainings
                    ->filter(fn ($training) => $training->pivot->attendance_status === 'absent')
                    ->count();

                /*
                 * Attendance can only be measured once it has been recorded.
                 * Participants still marked "present/absent" pending (registered)
                 * are excluded so they do not read as an absence.
                 */
                $recorded = $trainings
                    ->filter(fn ($training) => in_array(
                        $training->pivot->attendance_status,
                        ['present', 'late', 'absent'],
                        true
                    ))
                    ->count();

                $certificatesIssued = $trainings
                    ->filter(fn ($training) => $training->pivot->certificate_status === 'issued')
                    ->count();

                $certificatesPending = $trainings
                    ->filter(fn ($training) => $training->pivot->certificate_status === 'pending')
                    ->count();

                $attendanceRate = $recorded > 0
                    ? round($attended / $recorded * 100)
                    : null;

                $attendanceStyles = [
                    'present' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                    'late' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
                    'absent' => 'bg-red-50 text-red-700 ring-red-600/20',
                    'registered' => 'bg-gray-100 text-gray-700 ring-gray-500/20',
                ];

                $certificateStyles = [
                    'issued' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                    'pending' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
                    'not_required' => 'bg-gray-100 text-gray-600 ring-gray-500/20',
                ];
            @endphp


            {{-- Summary --}}
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">

                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                        Trainings
                    </p>

                    <p class="mt-2 text-2xl font-semibold text-gray-900">
                        {{ $totalTrainings }}
                    </p>

                    <p class="text-xs text-gray-500 mt-1">
                        {{ $absent }} recorded absence(s)
                    </p>

                </div>


                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">

                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                        Attendance
                    </p>

                    <p class="mt-2 text-2xl font-semibold
                              {{ $attendanceRate === null ? 'text-gray-400' : ($attendanceRate >= 80 ? 'text-emerald-600' : 'text-amber-600') }}">
                        {{ $attendanceRate === null ? '—' : $attendanceRate . '%' }}
                    </p>

                    <p class="text-xs text-gray-500 mt-1">
                        @if ($recorded === 0)
                            No attendance recorded yet
                        @else
                            {{ $attended }} of {{ $recorded }} recorded session(s) attended
                        @endif
                    </p>

                </div>


                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">

                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                        Certificates issued
                    </p>

                    <p class="mt-2 text-2xl font-semibold text-gray-900">
                        {{ $certificatesIssued }}
                    </p>

                    <p class="text-xs text-gray-500 mt-1">
                        {{ $certificatesPending }} still pending
                    </p>

                </div>


                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">

                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                        Participant since
                    </p>

                    <p class="mt-2 text-2xl font-semibold text-gray-900">
                        {{ $participant->created_at?->format('M Y') ?? '—' }}
                    </p>

                    <p class="text-xs text-gray-500 mt-1">
                        Record created {{ $participant->created_at?->format('d M Y') }}
                    </p>

                </div>

            </div>


            <div class="grid gap-6 lg:grid-cols-3">

                {{-- Profile --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden lg:col-span-1">

                    <div class="p-6 border-b border-gray-100">

                        <div class="flex items-center gap-4">

                            <div class="h-12 w-12 rounded-full bg-indigo-50 text-indigo-600
                                        flex items-center justify-center font-semibold">
                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($participant->name, 0, 2)) }}
                            </div>

                            <div class="min-w-0">

                                <h3 class="text-base font-semibold text-gray-800 truncate">
                                    {{ $participant->name }}
                                </h3>

                                <p class="text-sm text-gray-500 truncate">
                                    {{ $participant->position ?: 'Position not recorded' }}
                                </p>

                            </div>

                        </div>

                    </div>

                    <dl class="divide-y divide-gray-100 text-sm">

                        <div class="px-6 py-3 flex gap-3">
                            <dt class="w-28 shrink-0 text-gray-500">Employee ID</dt>
                            <dd class="text-gray-800">{{ $participant->employee_id ?: '—' }}</dd>
                        </div>

                        <div class="px-6 py-3 flex gap-3">
                            <dt class="w-28 shrink-0 text-gray-500">Email</dt>
                            <dd class="text-gray-800 break-all">
                                @if ($participant->email)
                                    <a href="mailto:{{ $participant->email }}" class="text-indigo-600 hover:text-indigo-800">
                                        {{ $participant->email }}
                                    </a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>

                        <div class="px-6 py-3 flex gap-3">
                            <dt class="w-28 shrink-0 text-gray-500">Phone</dt>
                            <dd class="text-gray-800">{{ $participant->phone ?: '—' }}</dd>
                        </div>

                        <div class="px-6 py-3 flex gap-3">
                            <dt class="w-28 shrink-0 text-gray-500">Department</dt>
                            <dd class="text-gray-800">{{ $participant->department ?: '—' }}</dd>
                        </div>

                        <div class="px-6 py-3 flex gap-3">
                            <dt class="w-28 shrink-0 text-gray-500">Position</dt>
                            <dd class="text-gray-800">{{ $participant->position ?: '—' }}</dd>
                        </div>

                        <div class="px-6 py-3 flex gap-3">
                            <dt class="w-28 shrink-0 text-gray-500">Last updated</dt>
                            <dd class="text-gray-800">
                                {{ $participant->updated_at?->format('d M Y, H:i') ?? '—' }}
                            </dd>
                        </div>

                    </dl>

                    @if (
                        Auth::user()->isAdmin() ||
                        Auth::user()->isTrainingCoordinator()
                    )
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">

                            <form
                                method="POST"
                                action="{{ route('participants.destroy', $participant) }}"
                                onsubmit="return confirm('Delete this participant? Their training attendance links will also be removed.');"
                            >
                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="w-full inline-flex justify-center items-center px-4 py-2
                                           bg-white border border-red-200 text-red-600 rounded-lg
                                           text-sm font-medium hover:bg-red-50"
                                >
                                    Delete Participant
                                </button>

                            </form>

                        </div>
                    @endif

                </div>


                {{-- Training participation history --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden lg:col-span-2">

                    <div class="p-6 border-b border-gray-100">

                        <h3 class="text-lg font-semibold text-gray-800">
                            Training Participation
                        </h3>

                        <p class="text-sm text-gray-500 mt-1">
                            Every training this participant is registered for, with attendance
                            and certificate status.
                        </p>

                    </div>

                    @if ($trainings->isNotEmpty())

                        <div class="overflow-x-auto">

                            <table class="w-full text-sm">

                                <thead class="bg-gray-50 border-b border-gray-100">

                                    <tr>

                                        <th class="text-left px-6 py-4 font-semibold text-gray-600">
                                            Training
                                        </th>

                                        <th class="text-left px-6 py-4 font-semibold text-gray-600">
                                            Date
                                        </th>

                                        <th class="text-left px-6 py-4 font-semibold text-gray-600">
                                            Attendance
                                        </th>

                                        <th class="text-left px-6 py-4 font-semibold text-gray-600">
                                            Certificate
                                        </th>

                                    </tr>

                                </thead>

                                <tbody class="divide-y divide-gray-100">

                                    @foreach ($trainings->sortByDesc(fn ($training) => $training->training_date) as $training)

                                        <tr class="hover:bg-gray-50">

                                            <td class="px-6 py-4">

                                                <a
                                                    href="{{ route('trainings.show', $training) }}"
                                                    class="font-medium text-gray-900 hover:text-indigo-600"
                                                >
                                                    {{ $training->title }}
                                                </a>

                                                <div class="text-xs text-gray-400 mt-1">
                                                    {{ $training->reference_code }}
                                                    @if ($training->department)
                                                        · {{ $training->department }}
                                                    @endif
                                                </div>

                                            </td>

                                            <td class="px-6 py-4 text-gray-600 whitespace-nowrap">
                                                {{ $training->training_date?->format('d M Y') ?? '—' }}
                                            </td>

                                            <td class="px-6 py-4">

                                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset
                                                             {{ $attendanceStyles[$training->pivot->attendance_status] ?? $attendanceStyles['registered'] }}">
                                                    {{ ucfirst(str_replace('_', ' ', $training->pivot->attendance_status)) }}
                                                </span>

                                            </td>

                                            <td class="px-6 py-4">

                                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset
                                                             {{ $certificateStyles[$training->pivot->certificate_status] ?? $certificateStyles['not_required'] }}">
                                                    {{ ucfirst(str_replace('_', ' ', $training->pivot->certificate_status)) }}
                                                </span>

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    @else

                        <div class="p-12 text-center">

                            <div class="text-gray-400 text-4xl mb-4">
                                🎓
                            </div>

                            <h3 class="text-lg font-semibold text-gray-800">
                                Not registered for any training
                            </h3>

                            <p class="text-sm text-gray-500 mt-2">
                                Add this participant from a training record to start
                                tracking attendance and certification.
                            </p>

                            <a
                                href="{{ route('trainings.index') }}"
                                class="inline-flex items-center mt-5 px-5 py-2.5
                                       bg-indigo-600 text-white rounded-lg text-sm font-medium
                                       hover:bg-indigo-700"
                            >
                                Go to Trainings
                            </a>

                        </div>

                    @endif

                </div>

            </div>

        </div>

    </div>

</x-app-layout>
