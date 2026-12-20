<x-app-layout>

    <x-slot name="header">

        <div class="flex items-center justify-between">

            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Participants
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Manage training participants.
                </p>
            </div>

            {{-- Only management roles can create participants --}}
            @if (
                Auth::user()->isAdmin() ||
                Auth::user()->isTrainingCoordinator()
            )
                <a
                    href="{{ route('participants.create') }}"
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
                           focus:ring-offset-2"
                >
                    + Add Participant
                </a>
            @endif

        </div>

    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- Success message --}}
            @if (session('success'))

                <div class="mb-6 bg-green-50 border border-green-200
                            text-green-700 px-4 py-3 rounded-lg">

                    {{ session('success') }}

                </div>

            @endif

            {{-- Participants card --}}
            <div class="bg-white rounded-xl shadow-sm
                        border border-gray-100 overflow-hidden">

                {{-- Card header --}}
                <div class="p-6 border-b border-gray-100">

                    <h3 class="text-lg font-semibold text-gray-800">
                        Participant Directory
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        All participants registered in Training Check.
                    </p>

                </div>

                {{-- Participant records --}}
                @if ($participants->count())

                    <div class="overflow-x-auto">

                        <table class="w-full text-sm">

                            <thead class="bg-gray-50 border-b border-gray-100">

                                <tr>

                                    <th class="text-left px-6 py-4
                                               font-semibold text-gray-600">
                                        Name
                                    </th>

                                    <th class="text-left px-6 py-4
                                               font-semibold text-gray-600">
                                        Employee ID
                                    </th>

                                    <th class="text-left px-6 py-4
                                               font-semibold text-gray-600">
                                        Email
                                    </th>

                                    <th class="text-left px-6 py-4
                                               font-semibold text-gray-600">
                                        Department
                                    </th>

                                    <th class="text-left px-6 py-4
                                               font-semibold text-gray-600">
                                        Position
                                    </th>

                                    <th class="text-right px-6 py-4
                                               font-semibold text-gray-600">
                                        Action
                                    </th>

                                </tr>

                            </thead>

                            <tbody class="divide-y divide-gray-100">

                                @foreach ($participants as $participant)

                                    <tr class="hover:bg-gray-50">

                                        {{-- Name --}}
                                        <td class="px-6 py-4">

                                            <div class="font-medium text-gray-900">
                                                {{ $participant->name }}
                                            </div>

                                        </td>

                                        {{-- Employee ID --}}
                                        <td class="px-6 py-4 text-gray-600">
                                            {{ $participant->employee_id ?: '—' }}
                                        </td>

                                        {{-- Email --}}
                                        <td class="px-6 py-4 text-gray-600">
                                            {{ $participant->email ?: '—' }}
                                        </td>

                                        {{-- Department --}}
                                        <td class="px-6 py-4 text-gray-600">
                                            {{ $participant->department ?: '—' }}
                                        </td>

                                        {{-- Position --}}
                                        <td class="px-6 py-4 text-gray-600">
                                            {{ $participant->position ?: '—' }}
                                        </td>

                                        {{-- Action --}}
                                        <td class="px-6 py-4 text-right">

                                            <a
                                                href="{{ route('participants.show', $participant) }}"
                                                class="text-indigo-600
                                                       hover:text-indigo-800
                                                       font-medium"
                                            >
                                                View
                                            </a>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                    {{-- Pagination --}}
                    <div class="p-6 border-t border-gray-100">

                        {{ $participants->links() }}

                    </div>

                @else

                    {{-- Empty state --}}
                    <div class="p-12 text-center">

                        <div class="text-gray-400 text-4xl mb-4">
                            👥
                        </div>

                        <h3 class="text-lg font-semibold text-gray-800">
                            No participants yet
                        </h3>

                        <p class="text-sm text-gray-500 mt-2">
                            There are currently no participants registered
                            in Training Check.
                        </p>

                        {{-- Only management roles can create participants --}}
                        @if (
                            Auth::user()->isAdmin() ||
                            Auth::user()->isTrainingCoordinator()
                        )

                            <a
                                href="{{ route('participants.create') }}"
                                class="inline-flex items-center mt-5
                                       px-5 py-2.5
                                       bg-indigo-600 text-white
                                       rounded-lg text-sm font-medium
                                       hover:bg-indigo-700"
                            >
                                + Add Participant
                            </a>

                        @endif

                    </div>

                @endif

            </div>

        </div>

    </div>

</x-app-layout>
