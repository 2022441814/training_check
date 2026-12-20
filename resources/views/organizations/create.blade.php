<x-app-layout>

    <x-slot name="header">

        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Add Organization
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Register a tenant, then assign its users and trainings.
            </p>
        </div>

    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            @include('organizations._form', [
                'action' => route('organizations.store'),
                'method' => 'POST',
                'submitLabel' => 'Register Organization',
            ])

        </div>

    </div>

</x-app-layout>
