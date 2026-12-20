<x-app-layout>

    <x-slot name="header">

        <div class="flex flex-wrap items-center justify-between gap-3">

            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Organizations
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Every tenant on the platform. User accounts and trainings are scoped to one of these.
                </p>
            </div>

            <a
                href="{{ route('organizations.create') }}"
                class="inline-flex items-center px-5 py-2.5
                       bg-indigo-600 border border-transparent
                       rounded-lg font-semibold text-xs text-white
                       uppercase tracking-widest
                       hover:bg-indigo-700 focus:outline-none
                       focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            >
                + Add Organization
            </a>

        </div>

    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))

                <div class="bg-green-50 border border-green-200 text-green-700
                            px-4 py-3 rounded-lg">
                    {{ session('status') }}
                </div>

            @endif

            @if (session('error'))

                <div class="bg-red-50 border border-red-200 text-red-700
                            px-4 py-3 rounded-lg">
                    {{ session('error') }}
                </div>

            @endif

            {{-- Platform totals --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                        Organizations
                    </div>
                    <div class="mt-1 text-2xl font-bold text-gray-900">
                        {{ $totals['organizations'] }}
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                        Scoped accounts
                    </div>
                    <div class="mt-1 text-2xl font-bold text-gray-900">
                        {{ $totals['users'] }}
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                        Tenant trainings
                    </div>
                    <div class="mt-1 text-2xl font-bold text-gray-900">
                        {{ $totals['trainings'] }}
                    </div>
                </div>

            </div>

            {{-- Search --}}
            <form
                method="GET"
                action="{{ route('organizations.index') }}"
                class="bg-white rounded-xl shadow-sm border border-gray-100 p-5"
            >

                <div class="flex flex-wrap items-end gap-3">

                    <div class="flex-1 min-w-[240px]">

                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Search
                        </label>

                        <input
                            type="text"
                            name="q"
                            value="{{ $filters['q'] ?? '' }}"
                            placeholder="Name, registration number or email"
                            class="w-full rounded-lg border-gray-300
                                   focus:border-indigo-500 focus:ring-indigo-500">

                    </div>

                    <a
                        href="{{ route('organizations.index') }}"
                        class="px-4 py-2.5 text-sm font-medium text-gray-600 hover:text-gray-900"
                    >
                        Reset
                    </a>

                    <button
                        type="submit"
                        class="px-5 py-2.5 bg-gray-800 text-white rounded-lg
                               text-sm font-medium hover:bg-gray-900"
                    >
                        Apply
                    </button>

                </div>

            </form>

            {{-- Registry --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

                <div class="p-6 border-b border-gray-100">

                    <h3 class="text-lg font-semibold text-gray-800">
                        Registered organizations
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        {{ $organizations->total() }}
                        {{ Str::plural('organization', $organizations->total()) }}
                        @if (filled($filters['q'] ?? null))
                            matching “{{ $filters['q'] }}”
                        @endif
                    </p>

                </div>

                @if ($organizations->count())

                    <div class="overflow-x-auto">

                        <table class="w-full text-sm">

                            <thead class="bg-gray-50 border-b border-gray-100">

                                <tr>
                                    <th class="text-left px-6 py-4 font-semibold text-gray-600">Organization</th>
                                    <th class="text-left px-6 py-4 font-semibold text-gray-600">Contact</th>
                                    <th class="text-center px-6 py-4 font-semibold text-gray-600">Users</th>
                                    <th class="text-center px-6 py-4 font-semibold text-gray-600">Trainings</th>
                                    <th class="text-center px-6 py-4 font-semibold text-gray-600">Participants</th>
                                    <th class="text-right px-6 py-4 font-semibold text-gray-600">Actions</th>
                                </tr>

                            </thead>

                            <tbody class="divide-y divide-gray-100">

                                @foreach ($organizations as $organization)

                                    @php
                                        $inUse = $organization->users_count > 0
                                            || $organization->trainings_count > 0
                                            || $organization->participants_count > 0;
                                    @endphp

                                    <tr class="hover:bg-gray-50 align-top">

                                        <td class="px-6 py-4">

                                            <div class="font-medium text-gray-900">
                                                {{ $organization->name }}
                                            </div>

                                            <div class="text-gray-500">
                                                {{ $organization->registration_no ?: 'No registration number' }}
                                            </div>

                                        </td>

                                        <td class="px-6 py-4 text-gray-600">

                                            <div>{{ $organization->email ?: '—' }}</div>

                                            @if ($organization->phone)
                                                <div class="text-gray-500">{{ $organization->phone }}</div>
                                            @endif

                                        </td>

                                        <td class="px-6 py-4 text-center">
                                            @if ($organization->users_count > 0)
                                                <a
                                                    href="{{ route('users.index', ['organization_id' => $organization->id]) }}"
                                                    class="text-indigo-600 hover:text-indigo-800 font-medium"
                                                >
                                                    {{ $organization->users_count }}
                                                </a>
                                            @else
                                                <span class="text-gray-400">0</span>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 text-center text-gray-600">
                                            {{ $organization->trainings_count }}
                                        </td>

                                        <td class="px-6 py-4 text-center text-gray-600">
                                            {{ $organization->participants_count }}
                                        </td>

                                        <td class="px-6 py-4 text-right whitespace-nowrap">

                                            <a
                                                href="{{ route('organizations.edit', $organization) }}"
                                                class="text-indigo-600 hover:text-indigo-800 font-medium"
                                            >
                                                Edit
                                            </a>

                                            @if ($inUse)

                                                <span
                                                    class="ml-4 text-gray-400 cursor-not-allowed"
                                                    title="Still has users or records. Move them to another organization first."
                                                >
                                                    Remove
                                                </span>

                                            @else

                                                <form
                                                    method="POST"
                                                    action="{{ route('organizations.destroy', $organization) }}"
                                                    class="inline ml-4"
                                                    onsubmit='return confirm(@js("Remove " . $organization->name . "? This cannot be undone."))'
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="text-red-600 hover:text-red-800 font-medium"
                                                    >
                                                        Remove
                                                    </button>

                                                </form>

                                            @endif

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                    <div class="p-6 border-t border-gray-100">
                        {{ $organizations->links() }}
                    </div>

                @else

                    <div class="p-10 text-center">

                        <h3 class="text-lg font-semibold text-gray-800">
                            @if (filled($filters['q'] ?? null))
                                No organizations match that search
                            @else
                                No organizations yet
                            @endif
                        </h3>

                        <p class="text-sm text-gray-500 mt-2">
                            Accounts and trainings need an organisation to belong to.
                            Create one first, then add its users.
                        </p>

                        <a
                            href="{{ route('organizations.create') }}"
                            class="inline-block mt-5 px-5 py-2.5 bg-indigo-600 text-white
                                   rounded-lg text-sm font-medium hover:bg-indigo-700"
                        >
                            + Add Organization
                        </a>

                    </div>

                @endif

            </div>

        </div>

    </div>

</x-app-layout>
