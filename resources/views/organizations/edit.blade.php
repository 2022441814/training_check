<x-app-layout>

    <x-slot name="header">

        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit Organization
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                {{ $organization->name }}
            </p>
        </div>

    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('error'))

                <div class="bg-red-50 border border-red-200 text-red-700
                            px-4 py-3 rounded-lg">
                    {{ session('error') }}
                </div>

            @endif

            {{-- What depends on this organization --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">

                <div class="grid grid-cols-3 gap-4 text-sm">

                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                            User accounts
                        </div>
                        <div class="mt-1 font-medium text-gray-800">
                            @if ($counts['users'] > 0)
                                <a
                                    href="{{ route('users.index', ['organization_id' => $organization->id]) }}"
                                    class="text-indigo-600 hover:text-indigo-800"
                                >
                                    {{ $counts['users'] }}
                                </a>
                            @else
                                0
                            @endif
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                            Trainings
                        </div>
                        <div class="mt-1 font-medium text-gray-800">
                            {{ $counts['trainings'] }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                            Participants
                        </div>
                        <div class="mt-1 font-medium text-gray-800">
                            {{ $counts['participants'] }}
                        </div>
                    </div>

                </div>

                @if ($counts['users'] === 0 && $counts['trainings'] === 0 && $counts['participants'] === 0)

                    <p class="mt-4 text-sm text-gray-500">
                        Nothing depends on this organization yet, so it can be removed.
                    </p>

                @else

                    <p class="mt-4 text-sm text-gray-500">
                        Removing it is blocked while these records exist: they would lose
                        their tenant instead of being deleted with it.
                    </p>

                @endif

            </div>

            @include('organizations._form', [
                'action' => route('organizations.update', $organization),
                'method' => 'PUT',
                'submitLabel' => 'Save Changes',
            ])

            {{-- Danger zone --}}
            <div class="bg-white rounded-xl shadow-sm border border-red-100 p-6">

                <h3 class="text-sm font-semibold text-red-700">
                    Remove this organization
                </h3>

                <p class="text-sm text-gray-500 mt-1">
                    Only possible when no user account, training or participant still
                    belongs to it.
                </p>

                @if ($counts['users'] > 0 || $counts['trainings'] > 0 || $counts['participants'] > 0)

                    <p class="mt-4 text-sm text-gray-500 italic">
                        Move the {{ $counts['users'] }} account(s) and
                        {{ $counts['trainings'] }} training(s) to another organization first.
                    </p>

                @else

                    <form
                        method="POST"
                        action="{{ route('organizations.destroy', $organization) }}"
                        class="mt-4"
                        onsubmit='return confirm(@js("Remove " . $organization->name . "? This cannot be undone."))'
                    >
                        @csrf
                        @method('DELETE')

                        <button
                            type="submit"
                            class="px-5 py-2.5 bg-red-600 text-white rounded-lg
                                   text-sm font-semibold hover:bg-red-700"
                        >
                            Remove Organization
                        </button>

                    </form>

                @endif

            </div>

        </div>

    </div>

</x-app-layout>
