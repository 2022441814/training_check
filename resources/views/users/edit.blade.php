<x-app-layout>

    <x-slot name="header">

        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit User
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                {{ $user->name }} &middot; {{ $user->email }}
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

            {{-- Current state --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">

                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                            Role
                        </div>
                        <div class="mt-1 font-medium text-gray-800">
                            {{ $roles[$user->role] ?? $user->role }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                            Organization
                        </div>
                        <div class="mt-1 font-medium text-gray-800">
                            {{ $user->organization?->name ?? 'None' }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                            Added
                        </div>
                        <div class="mt-1 font-medium text-gray-800">
                            {{ $user->created_at?->format('d M Y') ?? '—' }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                            Last updated
                        </div>
                        <div class="mt-1 font-medium text-gray-800">
                            {{ $user->updated_at?->format('d M Y') ?? '—' }}
                        </div>
                    </div>

                </div>

            </div>

            @include('users._form', [
                'action' => route('users.update', $user),
                'method' => 'PUT',
                'submitLabel' => 'Save Changes',
            ])

            {{-- Danger zone --}}
            <div class="bg-white rounded-xl shadow-sm border border-red-100 p-6">

                <h3 class="text-sm font-semibold text-red-700">
                    Remove this user
                </h3>

                <p class="text-sm text-gray-500 mt-1">
                    The account can no longer sign in and disappears from the user
                    list. Trainings, evidence and audit history they created are
                    preserved, and the account can be restored later.
                </p>

                @if ($user->is(auth()->user()))

                    <p class="mt-4 text-sm text-gray-500 italic">
                        You cannot remove the account you are signed in with.
                    </p>

                @else

                    <form
                        method="POST"
                        action="{{ route('users.destroy', $user) }}"
                        class="mt-4"
                        onsubmit='return confirm(@js("Remove " . $user->name . "? They will no longer be able to sign in."))'
                    >
                        @csrf
                        @method('DELETE')

                        <button
                            type="submit"
                            class="px-5 py-2.5 bg-red-600 text-white rounded-lg
                                   text-sm font-semibold hover:bg-red-700"
                        >
                            Remove User
                        </button>

                    </form>

                @endif

            </div>

        </div>

    </div>

</x-app-layout>
