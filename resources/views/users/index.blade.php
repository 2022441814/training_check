<x-app-layout>

    <x-slot name="header">

        <div class="flex flex-wrap items-center justify-between gap-3">

            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Users
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Every login account on the platform, across all organizations.
                </p>
            </div>

            <div class="flex items-center gap-2">

                <a
                    href="{{ route('organizations.index') }}"
                    class="inline-flex items-center px-4 py-2.5
                           bg-white border border-gray-300
                           rounded-lg font-semibold text-xs text-gray-700
                           uppercase tracking-widest hover:bg-gray-50"
                >
                    Organizations
                </a>

                <a
                    href="{{ route('users.create') }}"
                    class="inline-flex items-center px-5 py-2.5
                           bg-indigo-600 border border-transparent
                           rounded-lg font-semibold text-xs text-white
                           uppercase tracking-widest
                           hover:bg-indigo-700 focus:outline-none
                           focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >
                    + Add User
                </a>

            </div>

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

            {{-- Account totals --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                        Active
                    </div>
                    <div class="mt-1 text-2xl font-bold text-gray-900">
                        {{ $counts['active'] }}
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                        Removed
                    </div>
                    <div class="mt-1 text-2xl font-bold text-gray-900">
                        {{ $counts['removed'] }}
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                        All accounts
                    </div>
                    <div class="mt-1 text-2xl font-bold text-gray-900">
                        {{ $counts['all'] }}
                    </div>
                </div>

            </div>

            {{-- Filters --}}
            <form
                method="GET"
                action="{{ route('users.index') }}"
                class="bg-white rounded-xl shadow-sm border border-gray-100 p-5"
            >

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">

                    <div class="md:col-span-2">

                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Search
                        </label>

                        <input
                            type="text"
                            name="q"
                            value="{{ $filters['q'] ?? '' }}"
                            placeholder="Name or email"
                            class="w-full rounded-lg border-gray-300
                                   focus:border-indigo-500 focus:ring-indigo-500">

                    </div>

                    <div>

                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Role
                        </label>

                        <select
                            name="role"
                            class="w-full rounded-lg border-gray-300
                                   focus:border-indigo-500 focus:ring-indigo-500">

                            <option value="">All roles</option>

                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    <div>

                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Organization
                        </label>

                        <select
                            name="organization_id"
                            class="w-full rounded-lg border-gray-300
                                   focus:border-indigo-500 focus:ring-indigo-500">

                            <option value="">All organizations</option>

                            @foreach ($organizations as $organization)
                                <option
                                    value="{{ $organization->id }}"
                                    @selected((string) ($filters['organization_id'] ?? '') === (string) $organization->id)
                                >
                                    {{ $organization->name }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">

                    <div class="inline-flex rounded-lg border border-gray-200 overflow-hidden">

                        @foreach (['active' => 'Active', 'removed' => 'Removed', 'all' => 'All'] as $value => $label)
                            <a
                                href="{{ route('users.index', array_filter(array_merge($filters, ['status' => $value]))) }}"
                                class="px-4 py-2 text-sm font-medium
                                       {{ $status === $value
                                            ? 'bg-indigo-600 text-white'
                                            : 'bg-white text-gray-600 hover:bg-gray-50' }}"
                            >
                                {{ $label }}
                            </a>
                        @endforeach

                    </div>

                    <div class="flex items-center gap-2">

                        <a
                            href="{{ route('users.index') }}"
                            class="px-4 py-2 text-sm font-medium text-gray-600
                                   hover:text-gray-900"
                        >
                            Reset
                        </a>

                        <button
                            type="submit"
                            class="px-5 py-2 bg-gray-800 text-white rounded-lg
                                   text-sm font-medium hover:bg-gray-900"
                        >
                            Apply
                        </button>

                    </div>

                </div>

            </form>

            {{-- User list --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

                <div class="p-6 border-b border-gray-100">

                    <h3 class="text-lg font-semibold text-gray-800">
                        {{ $status === 'removed' ? 'Removed accounts' : ($status === 'all' ? 'All accounts' : 'Active accounts') }}
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        {{ $users->total() }} {{ Str::plural('account', $users->total()) }}
                        @if (filled($filters['q'] ?? null) || filled($filters['role'] ?? null) || filled($filters['organization_id'] ?? null))
                            matching the current filters
                        @endif
                    </p>

                </div>

                @if ($users->count())

                    <div class="overflow-x-auto">

                        <table class="w-full text-sm">

                            <thead class="bg-gray-50 border-b border-gray-100">

                                <tr>
                                    <th class="text-left px-6 py-4 font-semibold text-gray-600">User</th>
                                    <th class="text-left px-6 py-4 font-semibold text-gray-600">Role</th>
                                    <th class="text-left px-6 py-4 font-semibold text-gray-600">Organization</th>
                                    <th class="text-left px-6 py-4 font-semibold text-gray-600">Added</th>
                                    <th class="text-right px-6 py-4 font-semibold text-gray-600">Actions</th>
                                </tr>

                            </thead>

                            <tbody class="divide-y divide-gray-100">

                                @foreach ($users as $user)

                                    @php
                                        $badge = match ($user->role) {
                                            \App\Enums\UserRoles::SUPER_ADMIN => 'bg-purple-100 text-purple-700',
                                            \App\Enums\UserRoles::ORGANIZATION_ADMIN => 'bg-indigo-100 text-indigo-700',
                                            \App\Enums\UserRoles::TRAINING_COORDINATOR => 'bg-sky-100 text-sky-700',
                                            \App\Enums\UserRoles::AUDITOR => 'bg-amber-100 text-amber-700',
                                            default => 'bg-gray-100 text-gray-600',
                                        };
                                    @endphp

                                    <tr class="hover:bg-gray-50 align-top">

                                        <td class="px-6 py-4">

                                            <div class="font-medium text-gray-900">
                                                {{ $user->name }}

                                                @if ($user->is(auth()->user()))
                                                    <span class="ml-1 text-xs font-normal text-gray-400">(you)</span>
                                                @endif
                                            </div>

                                            <div class="text-gray-500">{{ $user->email }}</div>

                                            @if ($user->trashed())
                                                <div class="mt-1 inline-flex items-center px-2 py-0.5
                                                            rounded text-xs font-medium
                                                            bg-red-50 text-red-600">
                                                    Removed {{ $user->deleted_at?->format('d M Y') }}
                                                </div>
                                            @endif

                                        </td>

                                        <td class="px-6 py-4">

                                            <span class="inline-flex items-center px-2.5 py-0.5
                                                         rounded-full text-xs font-medium {{ $badge }}">
                                                {{ $roles[$user->role] ?? $user->role }}
                                            </span>

                                        </td>

                                        <td class="px-6 py-4 text-gray-600">
                                            {{ $user->organization?->name ?? '—' }}
                                        </td>

                                        <td class="px-6 py-4 text-gray-600 whitespace-nowrap">
                                            {{ $user->created_at?->format('d M Y') ?? '—' }}
                                        </td>

                                        <td class="px-6 py-4 text-right whitespace-nowrap">

                                            @if ($user->trashed())

                                                <form
                                                    method="POST"
                                                    action="{{ route('users.restore', $user->id) }}"
                                                    class="inline"
                                                >
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="text-indigo-600 hover:text-indigo-800 font-medium"
                                                    >
                                                        Restore
                                                    </button>
                                                </form>

                                            @else

                                                <a
                                                    href="{{ route('users.edit', $user) }}"
                                                    class="text-indigo-600 hover:text-indigo-800 font-medium"
                                                >
                                                    Edit
                                                </a>

                                                @if (! $user->is(auth()->user()))

                                                    <form
                                                        method="POST"
                                                        action="{{ route('users.destroy', $user) }}"
                                                        class="inline ml-4"
                                                        onsubmit='return confirm(@js("Remove " . $user->name . "? They will no longer be able to sign in, but their records stay intact."))'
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

                                            @endif

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                    <div class="p-6 border-t border-gray-100">
                        {{ $users->links() }}
                    </div>

                @else

                    <div class="p-12 text-center">

                        <h3 class="text-lg font-semibold text-gray-800">
                            No accounts found
                        </h3>

                        <p class="text-sm text-gray-500 mt-2">
                            Try clearing the filters, or add the first user.
                        </p>

                        <a
                            href="{{ route('users.create') }}"
                            class="inline-flex items-center mt-5 px-5 py-2.5
                                   bg-indigo-600 text-white rounded-lg text-sm font-medium
                                   hover:bg-indigo-700"
                        >
                            + Add User
                        </a>

                    </div>

                @endif

            </div>

        </div>

    </div>

</x-app-layout>
