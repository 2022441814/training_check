<x-app-layout>

    <x-slot name="header">

        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit Training
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Update training information.
            </p>
        </div>

    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <form method="POST" action="{{ route('trainings.update', $training) }}">

                @csrf
                @method('PUT')

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">

                    {{-- Validation Errors --}}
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

                        {{-- Organization --}}
                        <div class="md:col-span-2">

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Organization
                            </label>

                            @if ($organizations->isEmpty())

                                {{-- Individual workspace: the record belongs
                                     to this account, not to an organization. --}}
                                <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3">
                                    <p class="text-sm font-medium text-gray-700">
                                        Personal workspace
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        This account is not attached to an organization.
                                        The training is stored as your own record and is
                                        only visible to you.
                                    </p>
                                </div>

                            @else

                            <select
                                name="organization_id"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                                <option value="">
                                    Select organization
                                </option>

                                @foreach ($organizations as $organization)

                                    <option
                                        value="{{ $organization->id }}"
                                        @selected(
                                            old(
                                                'organization_id',
                                                $training->organization_id
                                            ) == $organization->id
                                        )
                                    >
                                        {{ $organization->name }}
                                    </option>

                                @endforeach

                            </select>

                            @endif

                        </div>

                        {{-- Training Title --}}
                        <div class="md:col-span-2">

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Training Title *
                            </label>

                            <input
                                type="text"
                                name="title"
                                required
                                value="{{ old('title', $training->title) }}"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- Description --}}
                        <div class="md:col-span-2">

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Description
                            </label>

                            <textarea
                                name="description"
                                rows="4"
                                placeholder="Describe the training programme..."
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $training->description) }}</textarea>

                        </div>

                        {{-- Training Date --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Training Date *
                            </label>

                            <input
                                type="date"
                                name="training_date"
                                required
                                value="{{ old('training_date', $training->training_date?->format('Y-m-d')) }}"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- Status --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Status *
                            </label>

                            <select
                                name="status"
                                required
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                                @foreach ([
                                    'planned' => 'Planned',
                                    'ongoing' => 'Ongoing',
                                    'completed' => 'Completed',
                                    'cancelled' => 'Cancelled',
                                ] as $value => $label)

                                    <option
                                        value="{{ $value }}"
                                        @selected(
                                            old('status', $training->status) === $value
                                        )
                                    >
                                        {{ $label }}
                                    </option>

                                @endforeach

                            </select>

                        </div>

                        {{-- Self-enrolment --}}
                        <div class="md:col-span-2">

                            <label class="inline-flex items-start gap-3">

                                <input
                                    type="checkbox"
                                    name="open_for_enrolment"
                                    value="1"
                                    @checked(old('open_for_enrolment', $training->open_for_enrolment))
                                    class="mt-1 rounded border-gray-300 text-indigo-600
                                           focus:ring-indigo-500">

                                <span>
                                    <span class="block text-sm font-medium text-gray-700">
                                        Open for self-enrolment
                                    </span>

                                    <span class="block text-xs text-gray-500">
                                        Employees with a user account can reserve their own place
                                        until the training starts.
                                    </span>
                                </span>

                            </label>

                        </div>

                        {{-- Capacity --}}
                        <div class="md:col-span-2">

                            <label for="capacity" class="block text-sm font-medium text-gray-700 mb-1">
                                Participant capacity
                            </label>

                            <input
                                type="number"
                                id="capacity"
                                name="capacity"
                                min="1"
                                value="{{ old('capacity', $training->capacity) }}"
                                placeholder="Leave empty for unlimited places"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                            <p class="mt-1 text-xs text-gray-500">
                                How many people may hold a place at the same time.
                                Leave it empty to allow unlimited self-enrolment.

                                @if ($training->enrolledCount() > 0)
                                    {{ $training->enrolledCount() }} participant(s) are registered
                                    already, so the capacity cannot be lower than that.
                                @endif
                            </p>

                        </div>

                        {{-- Start Time --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Start Time
                            </label>

                            <input
                                type="time"
                                name="start_time"
                                value="{{ old('start_time', $training->start_time ? substr($training->start_time, 0, 5) : '') }}"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- End Time --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                End Time
                            </label>

                            <input
                                type="time"
                                name="end_time"
                                value="{{ old('end_time', $training->end_time ? substr($training->end_time, 0, 5) : '') }}"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- Location --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Location
                            </label>

                            <input
                                type="text"
                                name="location"
                                value="{{ old('location', $training->location) }}"
                                placeholder="Training room / online"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                        {{-- Trainer --}}
                        <div>

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Trainer
                            </label>

                            <input
                                type="text"
                                name="trainer"
                                value="{{ old('trainer', $training->trainer) }}"
                                placeholder="Trainer name"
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
                                value="{{ old('department', $training->department) }}"
                                placeholder="e.g. IT / HR / Finance"
                                class="w-full rounded-lg border-gray-300
                                       focus:border-indigo-500 focus:ring-indigo-500">

                        </div>

                    </div>

                    {{-- Buttons --}}
                    <div class="flex justify-end gap-3 mt-8">

                        <a
                            href="{{ route('trainings.show', $training) }}"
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
