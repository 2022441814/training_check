<x-app-layout>

    <x-slot name="header">

        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Add User
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Create a login account and assign its role and organization.
            </p>
        </div>

    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            @include('users._form', [
                'action' => route('users.store'),
                'method' => 'POST',
                'submitLabel' => 'Create User',
            ])

        </div>

    </div>

</x-app-layout>
