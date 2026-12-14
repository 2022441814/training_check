<x-app-layout>

    <x-slot name="header">

        <div>

            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit Participant
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Update the record for {{ $participant->name }}.
            </p>

        </div>

    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            <form
                method="POST"
                action="{{ route('participants.update', $participant) }}"
            >

                @csrf
                @method('PUT')

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">

                    @if ($errors->any())

                        <div class="mb-6 bg-red-50 border border-red-200
                                    text-red-700 px-4 py-3 rounded-lg">

                            <ul class="list-disc list-inside text-sm">

                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach

                            </ul>

                        </div>

                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Name --}}
                        <div class="md:col-span-2">

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Full Name *
                            </label>

                            <input
                                type="text"
                                name="name"
                                value="{{ old('name', $participant->name) }}"
                                required
                                placeholder="e.g. Ahmad bin Ali"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- Email --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Email
                            </label>

                            <input
                                type="email"
                                name="email"
                                value="{{ old('email', $participant->email) }}"
                                placeholder="participant@example.com"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- Linked login account --}}
                        <div class="md:col-span-2">

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Linked Login Account
                            </label>

                            <select
                                name="user_id"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                                <option value="">
                                    Keep current link / match by email
                                </option>

                                @foreach ($linkableUsers as $user)
                                    <option
                                        value="{{ $user->id }}"
                                        @selected(old('user_id', $participant->user_id) == $user->id)>
                                        {{ $user->name }} ({{ $user->email }})
                                    </option>
                                @endforeach

                            </select>

                            <p class="mt-1 text-xs text-gray-500">
                                Optional. A linked account is reused when the person enrols
                                from the catalogue.
                            </p>

                        </div>

                        {{-- Phone --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Phone
                            </label>

                            <input
                                type="text"
                                name="phone"
                                value="{{ old('phone', $participant->phone) }}"
                                placeholder="+60 12-345 6789"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- Employee ID --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Employee ID
                            </label>

                            <input
                                type="text"
                                name="employee_id"
                                value="{{ old('employee_id', $participant->employee_id) }}"
                                placeholder="e.g. EMP001"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- Department --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Department
                            </label>

                            <input
                                type="text"
                                name="department"
                                value="{{ old('department', $participant->department) }}"
                                placeholder="e.g. IT"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- Position --}}
                        <div class="md:col-span-2">

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Position
                            </label>

                            <input
                                type="text"
                                name="position"
                                value="{{ old('position', $participant->position) }}"
                                placeholder="e.g. Software Engineer"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                    </div>

                    <div class="flex justify-end gap-3 mt-8">

                        <a
                            href="{{ route('participants.show', $participant) }}"
                            class="px-4 py-2 bg-gray-100 text-gray-700
                                   rounded-lg text-sm font-medium
                                   hover:bg-gray-200">
                            Cancel
                        </a>

                        <button
                            type="submit"
                            class="px-5 py-2 bg-indigo-600 text-white
                                   rounded-lg text-sm font-medium
                                   hover:bg-indigo-700">
                            Save Changes
                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

</x-app-layout>
