<x-app-layout>

    <x-slot name="header">
        <div class="flex items-center justify-between">

            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Training Details
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    View training information, participants and audit evidence.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">

                <a
                    href="{{ route('trainings.history', $training) }}"
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300
                           rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest
                           hover:bg-gray-50"
                >
                    Version History
                </a>

                @if (
                    Auth::user()->isAdmin() ||
                    Auth::user()->isTrainingCoordinator()
                )
                    <a
                        href="{{ route('trainings.edit', $training) }}"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent
                               rounded-md font-semibold text-xs text-white uppercase tracking-widest
                               hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900
                               focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Edit Training
                    </a>
                @endif


                @can('delete', $training)
                    <form
                        method="POST"
                        action="{{ route('trainings.destroy', $training) }}"
                        onsubmit="return confirm('Are you sure you want to delete this training? This action cannot be undone.');"
                    >
                        @csrf
                        @method('DELETE')

                        <button
                            type="submit"
                            class="inline-flex items-center px-4 py-2 bg-red-600
                                   border border-transparent rounded-md font-semibold
                                   text-xs text-white uppercase tracking-widest
                                   hover:bg-red-700 focus:outline-none
                                   focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                        >
                            Delete Training
                        </button>
                    </form>
                @endcan

                <a
                    href="{{ route('trainings.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-200 border border-transparent
                           rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest
                           hover:bg-gray-300"
                >
                    Back
                </a>

            </div>

        </div>
    </x-slot>


    <div class="py-8">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">


            {{-- Success Message --}}
            @if (session('success'))

                <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">
                    {{ session('success') }}
                </div>

            @endif


            {{-- Validation Errors --}}
            @if ($errors->any())

                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg">

                    <div class="font-semibold mb-2">
                        Please correct the following errors:
                    </div>

                    <ul class="list-disc list-inside text-sm">

                        @foreach ($errors->all() as $error)

                            <li>
                                {{ $error }}
                            </li>

                        @endforeach

                    </ul>

                </div>

            @endif


            {{-- ========================================================= --}}
            {{-- Training Information --}}
            {{-- ========================================================= --}}

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                <div class="p-6">

                    <div class="flex items-center justify-between mb-6">

                        <div>

                            <h1 class="text-2xl font-bold text-gray-900">
                                {{ $training->title }}
                            </h1>

                            @if ($training->organization)

                                <p class="text-sm text-gray-500 mt-1">
                                    {{ $training->organization->name }}
                                </p>

                            @endif

                        </div>


                        @php

                            $statusClasses = [
                                'planned' => 'bg-blue-100 text-blue-800',
                                'ongoing' => 'bg-yellow-100 text-yellow-800',
                                'completed' => 'bg-green-100 text-green-800',
                                'cancelled' => 'bg-red-100 text-red-800',
                            ];

                        @endphp


                        <span
                            class="px-3 py-1 rounded-full text-xs font-semibold
                            {{ $statusClasses[$training->status] ?? 'bg-gray-100 text-gray-800' }}"
                        >
                            {{ ucfirst($training->status) }}
                        </span>

                    </div>


                    @if ($training->description)

                        <div class="mb-6">

                            <h3 class="text-sm font-semibold text-gray-700 mb-1">
                                Description
                            </h3>

                            <p class="text-gray-600 whitespace-pre-line">
                                {{ $training->description }}
                            </p>

                        </div>

                    @endif


                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">


                        {{-- Training Date --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                Training Date
                            </div>

                            <div class="mt-1 font-medium text-gray-900">
                                {{ $training->training_date?->format('d M Y') ?? '-' }}
                            </div>

                        </div>


                        {{-- Time --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                Time
                            </div>

                            <div class="mt-1 font-medium text-gray-900">

                                @if ($training->start_time || $training->end_time)

                                    {{ $training->start_time ? substr($training->start_time, 0, 5) : '-' }}
                                    -
                                    {{ $training->end_time ? substr($training->end_time, 0, 5) : '-' }}

                                @else

                                    -

                                @endif

                            </div>

                        </div>


                        {{-- Location --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                Location
                            </div>

                            <div class="mt-1 font-medium text-gray-900">
                                {{ $training->location ?: '-' }}
                            </div>

                        </div>


                        {{-- Trainer --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                Trainer
                            </div>

                            <div class="mt-1 font-medium text-gray-900">
                                {{ $training->trainer ?: '-' }}
                            </div>

                        </div>


                        {{-- Department --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                Department
                            </div>

                            <div class="mt-1 font-medium text-gray-900">
                                {{ $training->department ?: '-' }}
                            </div>

                        </div>


                        {{-- Created By --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                Created By
                            </div>

                            <div class="mt-1 font-medium text-gray-900">
                                {{ $training->creator?->name ?? '-' }}
                            </div>

                        </div>


                        {{-- Participants --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                Participants
                            </div>

                            <div class="mt-1 font-medium text-gray-900">
                                {{ $training->participants->count() }}
                            </div>

                        </div>


                        {{-- Seats --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                Places
                            </div>

                            <div class="mt-1 font-medium text-gray-900">

                                @if (! $training->hasCapacityLimit())

                                    {{ $training->enrolledCount() }} registered
                                    <span class="block text-xs font-normal text-gray-500">
                                        No seat limit
                                    </span>

                                @else

                                    {{ $training->enrolledCount() }} of {{ $training->capacity }}

                                    @if ($training->isFull())
                                        <span class="ml-1 inline-flex rounded-full bg-rose-100 px-2 py-0.5
                                                     text-xs font-semibold text-rose-800">
                                            Fully booked
                                        </span>
                                    @else
                                        <span class="block text-xs font-normal text-gray-500">
                                            {{ $training->remainingPlaces() }} places still open
                                        </span>
                                    @endif

                                @endif

                            </div>

                        </div>


                        {{-- Evidence --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                Evidence Files
                            </div>

                            <div class="mt-1 font-medium text-gray-900">
                                {{ $training->evidence->count() }}
                            </div>

                        </div>


                        {{-- External Links --}}
                        <div>

                            <div class="text-xs text-gray-500 uppercase tracking-wide">
                                External Links
                            </div>

                            <div class="mt-1 font-medium text-gray-900">
                                {{ $training->externalLinks->count() }}
                            </div>

                        </div>


                    </div>

                </div>

            </div>


            {{-- ========================================================= --}}
            {{-- Your participation (self-service view) --}}
            {{-- ========================================================= --}}
            @if (Auth::user()->isUser())

                @php
                    $own = $training->participants->first();
                @endphp

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                    <div class="p-6">

                        <h2 class="text-lg font-semibold text-gray-900">
                            Your participation
                        </h2>

                        <p class="text-sm text-gray-500">
                            Your registration and attendance status for this training.
                        </p>

                        @if ($own)
                            <p class="mt-4 text-sm text-gray-700">
                                Registered as
                                <span class="font-semibold">{{ $own->name }}</span>
                                @if ($own->employee_id)
                                    <span class="text-gray-500">({{ $own->employee_id }})</span>
                                @endif
                            </p>
                        @endif

                        @if ($own)

                            <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">

                                <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Attendance</dt>
                                    <dd class="mt-2">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                            {{ $own->pivot->attendance_status === 'present' ? 'bg-emerald-100 text-emerald-800' : ($own->pivot->attendance_status === 'absent' ? 'bg-red-100 text-red-800' : ($own->pivot->attendance_status === 'late' ? 'bg-amber-100 text-amber-800' : 'bg-gray-200 text-gray-700')) }}">
                                            {{ ucfirst($own->pivot->attendance_status) }}
                                        </span>
                                    </dd>
                                </div>

                                <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Certificate</dt>
                                    <dd class="mt-2">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                            {{ $own->pivot->certificate_status === 'issued' ? 'bg-emerald-100 text-emerald-800' : ($own->pivot->certificate_status === 'not_required' ? 'bg-gray-200 text-gray-700' : 'bg-amber-100 text-amber-800') }}">
                                            {{ str_replace('_', ' ', ucfirst($own->pivot->certificate_status)) }}
                                        </span>
                                    </dd>
                                </div>

                                <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Registered</dt>
                                    <dd class="mt-2 text-sm font-semibold text-gray-800">
                                        {{ $own->pivot->created_at?->format('d M Y') ?? 'Not recorded' }}
                                    </dd>
                                </div>

                            </dl>

                            @if ($own->pivot->attendance_status === 'registered' && ! $training->hasStarted())

                                <form method="POST"
                                    action="{{ route('trainings.cancel-enrolment', $training) }}"
                                    class="mt-5">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                        class="inline-flex items-center px-4 py-2 bg-white border border-red-200
                                               text-red-700 rounded-lg text-xs font-medium uppercase tracking-wide">
                                        Cancel my place
                                    </button>
                                </form>

                            @endif

                        @else

                            <div class="mt-5 rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6">
                                <p class="text-sm text-gray-600">You are not registered for this training.</p>

                                @if ($training->isEnrollableBy(auth()->user()))

                                    @if ($training->hasCapacityLimit())
                                        <p class="mt-2 text-xs text-gray-500">
                                            {{ $training->remainingPlaces() }} of
                                            {{ $training->capacity }} places are still open.
                                        </p>
                                    @endif

                                    <form method="POST" action="{{ route('trainings.enrol', $training) }}" class="mt-4">
                                        @csrf
                                        <button type="submit"
                                            class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white
                                                   rounded-lg text-sm font-medium hover:bg-indigo-700">
                                            Reserve my place
                                        </button>
                                    </form>

                                @elseif ($training->isFull() && $training->isOpenTo(auth()->user()))

                                    <p class="mt-3 text-sm font-medium text-rose-700">
                                        This training is fully booked: all
                                        {{ $training->capacity }} places are taken.
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        A place can open up again if someone cancels, so check
                                        back later.
                                    </p>

                                @endif
                            </div>

                        @endif

                    </div>

                </div>

            @endif

            {{-- ========================================================= --}}
            {{-- Participants --}}
            @if (!Auth::user()->isUser())

            {{-- ========================================================= --}}

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                <div class="p-6">

                    <div class="flex items-center justify-between mb-6">

    <div>
        <h2 class="text-lg font-semibold text-gray-900">
            Participants
        </h2>

        <p class="text-sm text-gray-500">
            Manage participants and attendance records.
        </p>
    </div>

    <a
        href="{{ route('participants.create') }}"
        class="inline-flex items-center px-4 py-2 bg-indigo-600
               text-white rounded-md hover:bg-indigo-700
               font-semibold text-sm"
    >
        + Add New Participant
    </a>

</div>


                    {{-- Add Participant --}}

                    @if ($availableParticipants->count() > 0)
<form
    method="POST"
    action="{{ route('trainings.participants.attach', $training) }}"
    class="mb-6"
>
    @csrf

    <div class="flex flex-col md:flex-row gap-3">

        {{-- Select Participant --}}
        <select
            name="participant_id"
            required
            class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500
                   focus:ring-indigo-500 flex-1"
        >
            <option value="">Select participant</option>

            @foreach ($availableParticipants as $participant)
                <option value="{{ $participant->id }}">
                    {{ $participant->name }}
                    @if ($participant->employee_id)
                        - {{ $participant->employee_id }}
                    @endif
                </option>
            @endforeach
        </select>

        {{-- Attendance Status --}}
        <select
            name="attendance_status"
            required
            class="border-gray-300 rounded-md shadow-sm"
        >
            <option value="registered" selected>Registered</option>
            <option value="present">Present</option>
            <option value="absent">Absent</option>
            <option value="late">Late</option>
        </select>

        {{-- Certificate Status --}}
        <select
            name="certificate_status"
            required
            class="border-gray-300 rounded-md shadow-sm"
        >
            <option value="pending" selected>Pending</option>
            <option value="issued">Issued</option>
            <option value="not_required">Not Required</option>
        </select>

        <button
            type="submit"
            class="px-4 py-2 bg-indigo-600 text-white rounded-md
                   hover:bg-indigo-700 font-semibold text-sm"
        >
            Existing Participant
        </button>

    </div>
</form>

                    @else

                        <div class="mb-6 text-sm text-gray-500">
                            No additional participants are available.
                        </div>

                    @endif


                    {{-- Participant Table --}}

                    @if ($training->participants->count() > 0)

                        <div class="overflow-x-auto">

                            <table class="min-w-full divide-y divide-gray-200">

                                <thead class="bg-gray-50">

                                    <tr>

                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Participant
                                        </th>

                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Employee ID
                                        </th>

                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Department
                                        </th>

                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Attendance
                                        </th>

                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Certificate
                                        </th>

                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            Action
                                        </th>

                                    </tr>

                                </thead>


                                <tbody class="bg-white divide-y divide-gray-200">

                                    @foreach ($training->participants as $participant)

                                        <tr>

                                            <td class="px-6 py-4 whitespace-nowrap">

                                                <div class="font-medium text-gray-900">
                                                    {{ $participant->name }}
                                                </div>

                                                @if ($participant->email)

                                                    <div class="text-sm text-gray-500">
                                                        {{ $participant->email }}
                                                    </div>

                                                @endif

                                            </td>


                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                {{ $participant->employee_id ?: '-' }}
                                            </td>


                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                {{ $participant->department ?: '-' }}
                                            </td>


                                            {{-- Attendance --}}

                                            <td class="px-6 py-4 whitespace-nowrap">

                                                <form
                                                    method="POST"
                                                    action="{{ route(
                                                        'trainings.participants.update',
                                                        [$training, $participant]
                                                    ) }}"
                                                >

                                                    @csrf

                                                    @method('PUT')

                                                    <input
                                                        type="hidden"
                                                        name="certificate_status"
                                                        value="{{ $participant->pivot->certificate_status }}"
                                                    >

                                                    <select
                                                        name="attendance_status"
                                                        onchange="this.form.submit()"
                                                        class="text-sm border-gray-300 rounded-md"
                                                    >

                                                        <option
                                                            value="registered"
                                                            @selected($participant->pivot->attendance_status === 'registered')
                                                        >
                                                            Registered
                                                        </option>

                                                        <option
                                                            value="present"
                                                            @selected($participant->pivot->attendance_status === 'present')
                                                        >
                                                            Present
                                                        </option>

                                                        <option
                                                            value="absent"
                                                            @selected($participant->pivot->attendance_status === 'absent')
                                                        >
                                                            Absent
                                                        </option>

                                                        <option
                                                            value="late"
                                                            @selected($participant->pivot->attendance_status === 'late')
                                                        >
                                                            Late
                                                        </option>

                                                    </select>

                                                </form>

                                            </td>


                                            {{-- Certificate --}}

                                            <td class="px-6 py-4 whitespace-nowrap">

                                                <form
                                                    method="POST"
                                                    action="{{ route(
                                                        'trainings.participants.update',
                                                        [$training, $participant]
                                                    ) }}"
                                                >

                                                    @csrf

                                                    @method('PUT')

                                                    <input
                                                        type="hidden"
                                                        name="attendance_status"
                                                        value="{{ $participant->pivot->attendance_status }}"
                                                    >

                                                    <select
                                                        name="certificate_status"
                                                        onchange="this.form.submit()"
                                                        class="text-sm border-gray-300 rounded-md"
                                                    >

                                                        <option
                                                            value="pending"
                                                            @selected($participant->pivot->certificate_status === 'pending')
                                                        >
                                                            Pending
                                                        </option>

                                                        <option
                                                            value="issued"
                                                            @selected($participant->pivot->certificate_status === 'issued')
                                                        >
                                                            Issued
                                                        </option>

                                                        <option
                                                            value="not_required"
                                                            @selected($participant->pivot->certificate_status === 'not_required')
                                                        >
                                                            Not Required
                                                        </option>

                                                    </select>

                                                </form>

                                            </td>


                                            {{-- Remove Participant --}}

                                            <td class="px-6 py-4 whitespace-nowrap text-right">

                                                <form
                                                    method="POST"
                                                    action="{{ route(
                                                        'trainings.participants.detach',
                                                        [$training, $participant]
                                                    ) }}"
                                                    onsubmit="return confirm('Remove this participant from the training?');"
                                                >

                                                    @csrf

                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="text-red-600 hover:text-red-900 text-sm font-medium"
                                                    >
                                                        Remove
                                                    </button>

                                                </form>

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    @else

                        <div class="text-center py-8 text-gray-500">
                            No participants have been added to this training yet.
                        </div>

                    @endif

                </div>

            </div>


            {{-- ========================================================= --}}
            {{-- Evidence / Media Vault --}}
            {{-- ========================================================= --}}

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                <div class="p-6">

                    <div class="flex items-center justify-between mb-6">

                        <div>

                            <h2 class="text-lg font-semibold text-gray-900">
                                Evidence / Media Vault
                            </h2>

                            <p class="text-sm text-gray-500 mt-1">
                                Store audit evidence and training-related files securely.
                            </p>

                        </div>

                        <div class="text-sm text-gray-500">
                            {{ $training->evidence->count() }} file(s)
                        </div>

                    </div>


                    {{-- Upload Evidence --}}

                    <div class="border border-gray-200 rounded-lg p-5 mb-6 bg-gray-50">

                        <h3 class="font-semibold text-gray-900 mb-4">
                            Upload Evidence
                        </h3>


                        <form
                            method="POST"
                            action="{{ route('trainings.evidence.store', $training) }}"
                            enctype="multipart/form-data"
                        >

                            @csrf


                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">


                                {{-- Evidence Title --}}

                                <div>

                                    <label
                                        for="title"
                                        class="block text-sm font-medium text-gray-700 mb-1"
                                    >
                                        Evidence Title
                                    </label>

                                    <input
                                        type="text"
                                        id="title"
                                        name="title"
                                        value="{{ old('title') }}"
                                        required
                                        placeholder="e.g. Attendance Sheet - September 2026"
                                        class="w-full border-gray-300 rounded-md shadow-sm
                                               focus:border-indigo-500 focus:ring-indigo-500"
                                    >

                                </div>


                                {{-- Evidence Type --}}

                                <div>

                                    <label
                                        for="evidence_type"
                                        class="block text-sm font-medium text-gray-700 mb-1"
                                    >
                                        Evidence Type
                                    </label>

                                    <select
                                        id="evidence_type"
                                        name="evidence_type"
                                        required
                                        class="w-full border-gray-300 rounded-md shadow-sm
                                               focus:border-indigo-500 focus:ring-indigo-500"
                                    >

                                        <option value="">
                                            Select evidence type
                                        </option>

                                        <option value="Certificate">
                                            Certificate
                                        </option>

                                        <option value="Attendance Sheet">
                                            Attendance Sheet
                                        </option>

                                        <option value="Training Material">
                                            Training Material
                                        </option>

                                        <option value="Presentation">
                                            Presentation
                                        </option>

                                        <option value="Photograph">
                                            Photograph
                                        </option>

                                        <option value="Video">
                                            Video
                                        </option>

                                        <option value="Assessment">
                                            Assessment
                                        </option>

                                        <option value="Feedback">
                                            Feedback
                                        </option>

                                        <option value="Other">
                                            Other
                                        </option>

                                    </select>

                                </div>

                            </div>


                            {{-- File --}}

                            <div class="mt-5">

                                <label
                                    for="file"
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                >
                                    Evidence File
                                </label>

                                <input
                                    type="file"
                                    id="file"
                                    name="file"
                                    required
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.avi,.txt,.csv"
                                    class="w-full border border-gray-300 rounded-md bg-white
                                           p-2 text-sm"
                                >

                                <p class="text-xs text-gray-500 mt-1">
                                    Maximum file size: 50 MB.
                                    Supported: PDF, Office documents, images, videos, TXT and CSV.
                                </p>

                            </div>


                            {{-- Submit --}}

                            <div class="mt-5">

                                <button
                                    type="submit"
                                    class="inline-flex items-center px-5 py-2.5 bg-indigo-600
                                           border border-transparent rounded-md font-semibold
                                           text-sm text-white hover:bg-indigo-700
                                           focus:outline-none focus:ring-2 focus:ring-indigo-500
                                           focus:ring-offset-2"
                                >
                                    Upload Evidence
                                </button>

                            </div>

                        </form>

                    </div>


                    {{-- Evidence List --}}

                    <div>

                        <h3 class="font-semibold text-gray-900 mb-4">
                            Stored Evidence
                        </h3>


                        @if ($training->evidence->count() > 0)

                            <div class="overflow-x-auto border border-gray-200 rounded-lg">

                                <table class="min-w-full divide-y divide-gray-200">

                                    <thead class="bg-gray-50">

                                        <tr>

                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Evidence
                                            </th>

                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Type
                                            </th>

                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                File
                                            </th>

                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Uploaded By
                                            </th>

                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Uploaded
                                            </th>

                                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                                Actions
                                            </th>

                                        </tr>

                                    </thead>


                                    <tbody class="bg-white divide-y divide-gray-200">

                                        @foreach ($training->evidence as $evidence)

                                            <tr>

                                                <td class="px-6 py-4">

                                                    <div class="font-medium text-gray-900">
                                                        {{ $evidence->title }}
                                                    </div>

                                                </td>


                                                <td class="px-6 py-4 whitespace-nowrap">

                                                    <span
                                                        class="inline-flex px-2.5 py-1 rounded-full
                                                               text-xs font-medium bg-indigo-100 text-indigo-800"
                                                    >
                                                        {{ $evidence->evidence_type }}
                                                    </span>

                                                </td>


                                                <td class="px-6 py-4">

                                                    <div class="text-sm text-gray-900">
                                                        {{ $evidence->file_name }}
                                                    </div>

                                                    <div class="text-xs text-gray-500">

                                                        @if ($evidence->file_size)

                                                            {{ $evidence->human_size }}

                                                        @else

                                                            -

                                                        @endif


                                                        @if ($evidence->file_type)

                                                            · {{ $evidence->file_type }}

                                                        @endif

                                                    </div>

                                                </td>


                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                    {{ $evidence->uploader?->name ?? 'Unknown' }}
                                                </td>


                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                    {{ $evidence->created_at?->format('d M Y H:i') ?? '-' }}
                                                </td>


                                                <td class="px-6 py-4 whitespace-nowrap text-right">

                                                    <div class="flex justify-end items-center gap-3">


                                                        {{-- Download --}}

                                                        <a
                                                            href="{{ route(
                                                                'trainings.evidence.download',
                                                                [$training, $evidence]
                                                            ) }}"
                                                            class="text-indigo-600 hover:text-indigo-900
                                                                   text-sm font-medium"
                                                        >
                                                            Download
                                                        </a>


                                                        {{-- Delete --}}

                                                        <form
                                                            method="POST"
                                                            action="{{ route(
                                                                'trainings.evidence.destroy',
                                                                [$training, $evidence]
                                                            ) }}"
                                                            onsubmit="return confirm('Delete this evidence file permanently?');"
                                                        >

                                                            @csrf

                                                            @method('DELETE')

                                                            <button
                                                                type="submit"
                                                                class="text-red-600 hover:text-red-900
                                                                       text-sm font-medium"
                                                            >
                                                                Delete
                                                            </button>

                                                        </form>

                                                    </div>

                                                </td>

                                            </tr>

                                        @endforeach

                                    </tbody>

                                </table>

                            </div>

                        @else

                            <div class="border border-dashed border-gray-300 rounded-lg p-8 text-center">

                                <div class="text-gray-400 mb-2">
                                    No evidence uploaded yet.
                                </div>

                                <p class="text-sm text-gray-500">
                                    Upload attendance sheets, certificates, training materials,
                                    photographs or other audit evidence above.
                                </p>

                            </div>

                        @endif

                    </div>

                </div>

            </div>


            {{-- ========================================================= --}}
            {{-- External Links / Link Archive --}}
            {{-- ========================================================= --}}

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                <div class="p-6">


                    {{-- Header --}}

                    <div class="flex items-center justify-between mb-6">

                        <div>

                            <h2 class="text-lg font-semibold text-gray-900">
                                External Links
                            </h2>

                            <p class="text-sm text-gray-500 mt-1">
                                Archive and manage links to external training resources and evidence.
                            </p>

                        </div>


                        <div class="text-sm text-gray-500">
                            {{ $training->externalLinks->count() }} link(s)
                        </div>

                    </div>


                    {{-- ================================================= --}}
                    {{-- Add External Link --}}
                    {{-- ================================================= --}}

                    <div class="border border-gray-200 rounded-lg p-5 mb-6 bg-gray-50">

                        <h3 class="font-semibold text-gray-900 mb-4">
                            Add External Link
                        </h3>


                        <form
                            method="POST"
                            action="{{ route('trainings.external-links.store', $training) }}"
                        >

                            @csrf


                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">


                                {{-- Link Title --}}

                                <div>

                                    <label
                                        for="link_title"
                                        class="block text-sm font-medium text-gray-700 mb-1"
                                    >
                                        Link Title
                                    </label>

                                    <input
                                        type="text"
                                        id="link_title"
                                        name="title"
                                        value="{{ old('title') }}"
                                        required
                                        maxlength="255"
                                        placeholder="e.g. Training Materials"
                                        class="w-full border-gray-300 rounded-md shadow-sm
                                               focus:border-indigo-500 focus:ring-indigo-500"
                                    >

                                    @error('title')

                                        <p class="mt-1 text-sm text-red-600">
                                            {{ $message }}
                                        </p>

                                    @enderror

                                </div>


                                {{-- Link Type --}}

                                <div>

                                    <label
                                        for="link_type"
                                        class="block text-sm font-medium text-gray-700 mb-1"
                                    >
                                        Link Type
                                    </label>

                                    <select
                                        id="link_type"
                                        name="link_type"
                                        required
                                        class="w-full border-gray-300 rounded-md shadow-sm
                                               focus:border-indigo-500 focus:ring-indigo-500"
                                    >

                                        <option value="">
                                            Select link type
                                        </option>

                                        <option
                                            value="Google Drive"
                                            @selected(old('link_type') === 'Google Drive')
                                        >
                                            Google Drive
                                        </option>

                                        <option
                                            value="Google Docs"
                                            @selected(old('link_type') === 'Google Docs')
                                        >
                                            Google Docs
                                        </option>

                                        <option
                                            value="Google Sheets"
                                            @selected(old('link_type') === 'Google Sheets')
                                        >
                                            Google Sheets
                                        </option>

                                        <option
                                            value="YouTube"
                                            @selected(old('link_type') === 'YouTube')
                                        >
                                            YouTube
                                        </option>

                                        <option
                                            value="SharePoint"
                                            @selected(old('link_type') === 'SharePoint')
                                        >
                                            SharePoint
                                        </option>

                                        <option
                                            value="Website"
                                            @selected(old('link_type') === 'Website')
                                        >
                                            Website
                                        </option>

                                        <option
                                            value="Other"
                                            @selected(old('link_type') === 'Other')
                                        >
                                            Other
                                        </option>

                                    </select>

                                    @error('link_type')

                                        <p class="mt-1 text-sm text-red-600">
                                            {{ $message }}
                                        </p>

                                    @enderror

                                </div>


                                {{-- URL --}}

                                <div class="md:col-span-2">

                                    <label
                                        for="link_url"
                                        class="block text-sm font-medium text-gray-700 mb-1"
                                    >
                                        URL
                                    </label>

                                    <input
                                        type="url"
                                        id="link_url"
                                        name="url"
                                        value="{{ old('url') }}"
                                        required
                                        maxlength="2048"
                                        placeholder="https://example.com/training-material"
                                        class="w-full border-gray-300 rounded-md shadow-sm
                                               focus:border-indigo-500 focus:ring-indigo-500"
                                    >

                                    @error('url')

                                        <p class="mt-1 text-sm text-red-600">
                                            {{ $message }}
                                        </p>

                                    @enderror

                                </div>

                            </div>


                            {{-- Information --}}

                            <div class="mt-4 text-xs text-gray-500">

                                <p>
                                    Links are initially recorded as
                                    <strong>Unknown</strong> until the Link Health Monitor checks them.
                                </p>

                            </div>


                            {{-- Submit --}}

                            <div class="mt-5">

                                <button
                                    type="submit"
                                    class="inline-flex items-center px-5 py-2.5 bg-indigo-600
                                           border border-transparent rounded-md font-semibold
                                           text-sm text-white hover:bg-indigo-700
                                           focus:outline-none focus:ring-2 focus:ring-indigo-500
                                           focus:ring-offset-2"
                                >
                                    Add External Link
                                </button>

                            </div>

                        </form>

                    </div>


                    {{-- ================================================= --}}
                    {{-- External Link List --}}
                    {{-- ================================================= --}}

                    @if ($training->externalLinks->count() > 0)

                        <div class="space-y-4">

                            @foreach ($training->externalLinks as $link)

                                @php

                                    $linkStatusClasses = [
                                        'active' => 'bg-green-100 text-green-800',
                                        'broken' => 'bg-red-100 text-red-800',
                                        'expired_archived' => 'bg-gray-200 text-gray-800',
                                        'unknown' => 'bg-yellow-100 text-yellow-800',
                                    ];

                                    $statusClass =
                                        $linkStatusClasses[$link->status]
                                        ?? 'bg-gray-100 text-gray-800';

                                @endphp


                                <div class="border border-gray-200 rounded-lg p-5">

                                    <div class="flex flex-col lg:flex-row lg:items-start
                                                lg:justify-between gap-5">


                                        {{-- Link Information --}}

                                        <div class="flex-1 min-w-0">


                                            {{-- Title and Type --}}

                                            <div class="flex flex-wrap items-center gap-2">

                                                <h3 class="font-semibold text-gray-900">
                                                    {{ $link->title }}
                                                </h3>


                                                <span
                                                    class="inline-flex px-2.5 py-1 rounded-full
                                                           text-xs font-medium bg-indigo-100 text-indigo-800"
                                                >
                                                    {{ $link->link_type }}
                                                </span>


                                                <span
                                                    class="inline-flex px-2.5 py-1 rounded-full
                                                           text-xs font-medium {{ $statusClass }}"
                                                >
                                                    {{ ucfirst(str_replace('_', ' ', $link->status)) }}
                                                </span>

                                                @if ($link->currentArchive)
                                                    <a
                                                        href="{{ route('archives.show', $link->currentArchive) }}"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1
                                                               rounded-full text-xs font-medium
                                                               bg-emerald-50 text-emerald-700
                                                               hover:bg-emerald-100"
                                                        title="Archived {{ $link->currentArchive->captured_at?->format('d M Y H:i') }}"
                                                    >
                                                        Archived v{{ $link->currentArchive->version }}
                                                    </a>
                                                @else
                                                    <span
                                                        class="inline-flex items-center gap-1 px-2.5 py-1
                                                               rounded-full text-xs font-medium
                                                               bg-amber-50 text-amber-700"
                                                    >
                                                        Not archived
                                                    </span>
                                                @endif

                                            </div>


                                            {{-- URL --}}

                                            <div class="mt-3">

                                                <a
                                                    href="{{ $link->url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="text-sm text-indigo-600 hover:text-indigo-900
                                                           hover:underline break-all"
                                                >
                                                    {{ $link->url }}
                                                </a>

                                            </div>


                                            {{-- Metadata --}}

                                            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2
                                                        text-xs text-gray-500">


                                                {{-- HTTP Status --}}

                                                <span>

                                                    HTTP:
                                                    <strong class="text-gray-700">
                                                        {{ $link->http_status ?? 'Not checked' }}
                                                    </strong>

                                                </span>


                                                {{-- Response Time --}}

                                                <span>

                                                    Response:
                                                    <strong class="text-gray-700">

                                                        @if ($link->response_time !== null)

                                                            {{ $link->response_time }} ms

                                                        @else

                                                            Not checked

                                                        @endif

                                                    </strong>

                                                </span>


                                                {{-- First Seen --}}

                                                <span>

                                                    Added:
                                                    <strong class="text-gray-700">

                                                        {{ $link->first_seen_at?->format('d M Y H:i') ?? '-' }}

                                                    </strong>

                                                </span>


                                                {{-- Last Checked --}}

                                                <span>

                                                    Last Checked:
                                                    <strong class="text-gray-700">

                                                        {{ $link->last_checked_at?->format('d M Y H:i') ?? 'Never' }}

                                                    </strong>

                                                </span>


                                                {{-- Creator --}}

                                                @if ($link->creator)

                                                    <span>

                                                        Added By:
                                                        <strong class="text-gray-700">
                                                            {{ $link->creator->name }}
                                                        </strong>

                                                    </span>

                                                @endif


                                            </div>


                                            {{-- Error Message --}}

                                            @if ($link->error_message)

                                                <div
                                                    class="mt-3 p-3 bg-red-50 border border-red-200
                                                           rounded-md text-sm text-red-700"
                                                >

                                                    <strong>
                                                        Health Check Error:
                                                    </strong>

                                                    {{ $link->error_message }}

                                                </div>

                                            @endif


                                        </div>


                                        {{-- Actions --}}

                                        <div class="flex flex-wrap items-center gap-2 lg:flex-shrink-0">


                                            {{-- Open --}}

                                            <a
                                                href="{{ $link->url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center px-3 py-2
                                                       bg-gray-100 text-gray-700 rounded-md
                                                       text-sm font-medium hover:bg-gray-200"
                                            >
                                                Open
                                            </a>


                                            {{-- Archived snapshot --}}
                                            @if ($link->currentArchive)
                                                <a
                                                    href="{{ route('archives.show', $link->currentArchive) }}"
                                                    class="inline-flex items-center px-3 py-2
                                                           bg-emerald-50 text-emerald-700 rounded-md
                                                           text-sm font-medium hover:bg-emerald-100"
                                                >
                                                    View Snapshot
                                                </a>
                                            @endif


                                            {{-- Archive now --}}
                                            @if (
                                                Auth::user()->isAdmin() ||
                                                Auth::user()->isTrainingCoordinator()
                                            )
                                                <form
                                                    method="POST"
                                                    action="{{ route('external-links.archive', $link) }}"
                                                >

                                                    @csrf
                                                    <input type="hidden" name="redirect" value="{{ route('vault.index', ['tab' => 'archives']) }}">

                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center px-3 py-2
                                                               bg-indigo-50 text-indigo-700 rounded-md
                                                               text-sm font-medium hover:bg-indigo-100"
                                                    >
                                                        {{ $link->currentArchive ? 'Re-archive' : 'Archive now' }}
                                                    </button>

                                                </form>
                                            @endif


                                            {{-- Delete --}}

                                            <form
                                                method="POST"
                                                action="{{ route(
                                                    'trainings.external-links.destroy',
                                                    [$training, $link]
                                                ) }}"
                                                onsubmit="return confirm('Delete this external link?');"
                                            >

                                                @csrf

                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center px-3 py-2
                                                           bg-red-600 text-white rounded-md
                                                           text-sm font-medium hover:bg-red-700"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    </div>

                                </div>

                            @endforeach

                        </div>


                    @else

                        {{-- No Links --}}

                        <div
                            class="border border-dashed border-gray-300 rounded-lg
                                   p-8 text-center"
                        >

                            <div class="text-gray-400 mb-2">

                                No external links added yet.

                            </div>

                            <p class="text-sm text-gray-500">

                                Add links to training materials, shared documents,
                                videos, websites or other external evidence above.

                            </p>

                        </div>

                    @endif

                </div>

            </div>


            {{-- ========================================================= --}}
            {{-- Version History --}}
            {{-- ========================================================= --}}

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">

                <div class="p-6">

                    <h2 class="text-lg font-semibold text-gray-900">
                        Version History
                    </h2>

                    <p class="text-sm text-gray-500 mt-1">
                        Immutable record of every change made to this training and its links.
                    </p>

                    <div
                        class="mt-4 flex flex-col sm:flex-row sm:items-center
                               sm:justify-between gap-4 rounded-lg border border-gray-200
                               bg-gray-50 p-6"
                    >

                        <p class="text-sm text-gray-600">
                            Every edit is recorded as an immutable revision with the
                            previous values, the editor and the timestamp. Open the
                            history to compare revisions or restore an earlier version.
                        </p>

                        <a
                            href="{{ route('trainings.history', $training) }}"
                            class="inline-flex flex-shrink-0 items-center px-4 py-2
                                   bg-indigo-600 text-white rounded-md text-sm font-medium
                                   hover:bg-indigo-700"
                        >
                            Open Version History
                        </a>

                    </div>

                </div>

            </div>


            @endif

        </div>

    </div>

</x-app-layout>
