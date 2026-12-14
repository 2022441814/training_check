<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Your access') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            What your account can see and do in Training Check.
        </p>
    </header>

    <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">
                Role
            </dt>
            <dd class="mt-1 text-sm font-semibold text-gray-900">
                {{ \App\Enums\UserRoles::label($user->role) }}
            </dd>
        </div>

        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">
                Organization
            </dt>
            <dd class="mt-1 text-sm font-semibold text-gray-900">
                @if ($user->organization)
                    {{ $user->organization->name }}
                @elseif ($user->can(\App\Support\RolePermissions::VIEW_ALL_ORGANIZATIONS))
                    All organizations
                @else
                    Not assigned
                @endif
            </dd>
        </div>
    </dl>

    <div class="mt-5">
        <h3 class="text-sm font-semibold text-gray-800">
            Permissions
        </h3>

        <ul class="mt-3 space-y-2">
            @foreach (\App\Support\RolePermissions::labels() as $ability => $label)
                @if ($user->can($ability))
                    <li class="flex items-start gap-2 text-sm text-gray-700">
                        <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.704 5.296a1 1 0 010 1.408l-7.5 7.5a1 1 0 01-1.408 0l-3.5-3.5a1 1 0 111.408-1.408l2.796 2.796 6.796-6.796a1 1 0 011.408 0z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ $label }}</span>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
</section>
