{{--
    Shared create / edit form.

    Expected variables: $user, $roles, $organizations, $action, $method, $submitLabel.
--}}

@php
    $roleHints = [
        \App\Enums\UserRoles::SUPER_ADMIN => 'Full access to every organization and to this user list.',
        \App\Enums\UserRoles::ORGANIZATION_ADMIN => 'Runs one organization: trainings, participants, evidence and reports. An organization is required.',
        \App\Enums\UserRoles::TRAINING_COORDINATOR => 'Creates and edits trainings. Leave the organization empty for an individual workspace.',
        \App\Enums\UserRoles::AUDITOR => 'Read-only compliance access across every organization.',
        \App\Enums\UserRoles::USER => 'Signs in to enrol in the open training catalogue of their organization.',
    ];
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @method($method)

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
                <p class="font-semibold text-sm mb-1">Please fix the following:</p>
                <ul class="list-disc list-inside text-sm space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

            {{-- Name --}}
            <div class="md:col-span-2">

                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">
                    Full name <span class="text-red-500">*</span>
                </label>

                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $user->name) }}"
                    required
                    autofocus
                    autocomplete="name"
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500
                           @error('name') border-red-400 @enderror">

            </div>

            {{-- Email --}}
            <div class="md:col-span-2">

                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                    Email address *
                </label>

                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $user->email) }}"
                    required
                    autocomplete="email"
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500
                           @error('email') border-red-200 @enderror">

                <p class="mt-1 text-xs text-gray-500">
                    Used to sign in. Must be unique across every organization.
                </p>

            </div>

            {{-- Role --}}
            <div>

                <label for="role" class="block text-sm font-medium text-gray-700 mb-1">
                    Role *
                </label>

                <select
                    id="role"
                    name="role"
                    required
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500
                           @error('role') border-red-400 @enderror">

                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>
                            {{ $label }}
                        </option>
                    @endforeach

                </select>

                <div class="mt-3 space-y-1 text-xs text-gray-500">
                    @foreach ($roleHints as $value => $hint)
                        <p><span class="font-semibold text-gray-600">{{ $roles[$value] }}:</span> {{ $hint }}</p>
                    @endforeach
                </div>

            </div>

            {{-- Organization --}}
            <div>

                <label for="organization_id" class="block text-sm font-medium text-gray-700 mb-1">
                    Organization
                </label>

                <select
                    id="organization_id"
                    name="organization_id"
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500
                           @error('organization_id') border-red-400 @enderror">

                    <option value="">— No organization (personal workspace) —</option>

                    @foreach ($organizations as $organization)
                        <option
                            value="{{ $organization->id }}"
                            @selected((string) old('organization_id', $user->organization_id) === (string) $organization->id)
                        >
                            {{ $organization->name }}
                        </option>
                    @endforeach

                </select>

                <p class="mt-1 text-xs text-gray-500">
                    Required for an organization administrator. Super admins and
                    auditors normally sit outside any organization.
                </p>

                @if ($organizations->isEmpty())

                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                        <p class="font-semibold">No organizations registered yet.</p>
                        <p class="mt-1">
                            An organization administrator needs one, and trainings are
                            scoped to one.
                            <a
                                href="{{ route('organizations.create') }}"
                                class="font-semibold underline"
                            >
                                Register an organization
                            </a>
                            first.
                        </p>
                    </div>

                @else

                    <p class="mt-2 text-xs">
                        <a
                            href="{{ route('organizations.create') }}"
                            class="text-indigo-600 hover:text-indigo-800 font-medium"
                        >
                            + Register a new organization
                        </a>
                    </p>

                @endif

            </div>

        </div>

    </div>

    {{-- Credentials --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">

        <h3 class="text-sm font-semibold text-gray-800">
            {{ $user->exists ? 'Reset password' : 'Sign-in password' }}
        </h3>

        <p class="text-sm text-gray-500 mt-1 mb-5">
            @if ($user->exists)
                Leave both fields empty to keep the current password.
            @else
                The account is usable immediately; share the password with the user
                through a secure channel.
            @endif
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

            <div>

                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                    Password
                    @if (! $user->exists)
                        <span class="text-red-500">*</span>
                    @endif
                </label>

                <input
                    id="password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    @if (! $user->exists) required @endif
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500
                           @error('password') border-red-400 @enderror">

                <p class="mt-1 text-xs text-gray-500">At least 8 characters.</p>

            </div>

            <div>

                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">
                    Confirm password
                </label>

                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500">

            </div>

        </div>

    </div>

    <div class="flex items-center justify-end gap-3">

        <a
            href="{{ route('users.index') }}"
            class="px-5 py-2.5 rounded-lg text-sm font-medium text-gray-600
                   hover:bg-gray-100"
        >
            Cancel
        </a>

        <button
            type="submit"
            class="px-6 py-2.5 bg-indigo-600 text-white rounded-lg
                   text-sm font-semibold hover:bg-indigo-700
                   focus:outline-none focus:ring-2 focus:ring-indigo-500
                   focus:ring-offset-2"
        >
            {{ $submitLabel }}
        </button>

    </div>

</form>
