{{--
    Shared create / edit form for an organization.

    Expected variables: $organization, $action, $method, $submitLabel.
--}}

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

            <div class="md:col-span-2">
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">
                    Organization name <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $organization->name) }}"
                    required
                    autofocus
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500">

                <p class="mt-1 text-xs text-gray-500">
                    Shown to users when they are assigned to it.
                </p>
            </div>

            <div>
                <label for="registration_no" class="block text-sm font-medium text-gray-700 mb-1">
                    Registration number
                </label>

                <input
                    type="text"
                    id="registration_no"
                    name="registration_no"
                    value="{{ old('registration_no', $organization->registration_no) }}"
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500">

                <p class="mt-1 text-xs text-gray-500">
                    Company / SSM number, if the tenant has one.
                </p>
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">
                    Phone
                </label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="{{ old('phone', $organization->phone) }}"
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div class="md:col-span-2">
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                    Contact email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $organization->email) }}"
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div class="md:col-span-2">
                <label for="address" class="block text-sm font-medium text-gray-700 mb-1">
                    Address
                </label>

                <textarea
                    id="address"
                    name="address"
                    rows="3"
                    class="w-full rounded-lg border-gray-300
                           focus:border-indigo-500 focus:ring-indigo-500">{{ old('address', $organization->address) }}</textarea>
            </div>

        </div>

    </div>

    <div class="flex items-center justify-end gap-3">

        <a
            href="{{ route('organizations.index') }}"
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
