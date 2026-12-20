<x-app-layout>

    <x-slot name="header">

        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Add Monitored Link
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Register an external training link; it is snapshotted and checked immediately,
                then re-checked hourly.
            </p>
        </div>

    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">

        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

            <a
                href="{{ route('link-health.index') }}"
                class="mb-4 inline-flex items-center text-sm font-medium text-gray-600 hover:text-gray-900"
            >
                &larr; Back to Link Health Monitoring
            </a>

            <form method="POST" action="{{ route('link-health.store') }}">

                @csrf

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">

                    @if ($errors->any())

                        <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">

                            <ul class="list-disc list-inside text-sm">

                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach

                            </ul>

                        </div>

                    @endif

                    @if ($trainings->isEmpty())

                        <div class="rounded-lg bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800">
                            There is no training you are allowed to add links to. Create a training first,
                            then register its evidence links here.
                        </div>

                    @else

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                            {{-- Training --}}
                            <div class="md:col-span-2">

                                <label for="training_id" class="block text-sm font-medium text-gray-700 mb-1">
                                    Training *
                                </label>

                                <select
                                    id="training_id"
                                    name="training_id"
                                    required
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Select the training this link is evidence for</option>

                                    @foreach ($trainings as $training)

                                        <option
                                            value="{{ $training->id }}"
                                            @selected((string) old('training_id', $preselectedTraining) === (string) $training->id)
                                        >
                                            {{ $training->title }}
                                            @if ($training->training_date)
                                                · {{ $training->training_date->format('d M Y') }}
                                            @endif
                                        </option>

                                    @endforeach

                                </select>

                            </div>


                            {{-- Title --}}
                            <div>

                                <label for="title" class="block text-sm font-medium text-gray-700 mb-1">
                                    Link Title *
                                </label>

                                <input
                                    type="text"
                                    id="title"
                                    name="title"
                                    value="{{ old('title') }}"
                                    required
                                    maxlength="255"
                                    placeholder="e.g. Completion certificate"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                            </div>


                            {{-- Type --}}
                            <div>

                                <label for="link_type" class="block text-sm font-medium text-gray-700 mb-1">
                                    Link Type *
                                </label>

                                <select
                                    id="link_type"
                                    name="link_type"
                                    required
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Select link type</option>

                                    @foreach ($linkTypes as $type)

                                        <option value="{{ $type }}" @selected(old('link_type') === $type)>
                                            {{ $type }}
                                        </option>

                                    @endforeach

                                </select>

                            </div>


                            {{-- URL --}}
                            <div class="md:col-span-2">

                                <label for="url" class="block text-sm font-medium text-gray-700 mb-1">
                                    URL *
                                </label>

                                <input
                                    type="url"
                                    id="url"
                                    name="url"
                                    value="{{ old('url') }}"
                                    required
                                    maxlength="2048"
                                    placeholder="https://example.com/materials"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                <p class="mt-1 text-xs text-gray-500">
                                    Publicly reachable http(s) address. It is fetched once for the snapshot
                                    and then hourly for its health status.
                                </p>

                            </div>


                            {{-- Expiry --}}
                            <div>

                                <label for="expires_at" class="block text-sm font-medium text-gray-700 mb-1">
                                    Expires On <span class="text-gray-400">(optional)</span>
                                </label>

                                <input
                                    type="date"
                                    id="expires_at"
                                    name="expires_at"
                                    value="{{ old('expires_at') }}"
                                    class="w-full border-gray-300 rounded-md shadow-sm [color-scheme:light] focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                <p class="mt-1 text-xs text-gray-500">
                                    After this date the link is treated as expired even if it still resolves.
                                </p>

                            </div>

                        </div>


                        <div class="flex justify-end gap-3 mt-8">

                            <a
                                href="{{ route('link-health.index') }}"
                                class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200"
                            >
                                Cancel
                            </a>

                            <button
                                type="submit"
                                class="px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700"
                            >
                                Add &amp; check link
                            </button>

                        </div>

                    @endif

                </div>

            </form>

        </div>

    </div>

</x-app-layout>
