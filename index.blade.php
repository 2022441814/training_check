```blade
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Trainings
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    @if (Auth::user()->isUser())
                        The trainings you are registered for. Browse the catalogue to join a new one.
                    @else
                        Manage training programmes and audit records.
                    @endif
                </p>
            </div>

            @if (Auth::user()->isUser())
                <a href="{{ route('catalogue.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    Browse Catalogue
                </a>
            @endif

            @if (Auth::user()->isAdmin() || Auth::user()->isTrainingCoordinator())
                <a href="{{ route('trainings.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    + Create Training
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8 bg-gradient-to-b from-gray-50 to-gray-100 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Filters --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-6">
                <form method="GET" action="{{ route('trainings.index') }}">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">

                        <div class="lg:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Search
                            </label>

                            <input type="text" name="search" value="{{ request('search') }}"
                                placeholder="Training, trainer, department..."
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Date From
                            </label>

                            <input type="date" name="date_from" value="{{ request('date_from') }}"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Date To
                            </label>

                            <input type="date" name="date_to" value="{{ request('date_to') }}"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Status
                            </label>

                            <select name="status"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">

                                <option value="">All Statuses</option>

                                <option value="planned" @selected(request('status') === 'planned')>
                                    Planned
                                </option>

                                <option value="ongoing" @selected(request('status') === 'ongoing')>
                                    Ongoing
                                </option>

                                <option value="completed" @selected(request('status') === 'completed')>
                                    Completed
                                </option>

                                <option value="cancelled" @selected(request('status') === 'cancelled')>
                                    Cancelled
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 mt-4">
                        <button type="submit"
                            class="px-4 py-2 bg-gray-800 text-white rounded-lg text-sm font-medium hover:bg-gray-900">
                            Apply Filters
                        </button>

                        <a href="{{ route('trainings.index') }}"
                            class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            {{-- Training Table --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

                <div class="px-5 py-4 border-b border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-800">
                                Training Records
                            </h3>

                            <p class="text-sm text-gray-500">
                                {{ $trainings->total() }}
                                training record{{ $trainings->total() === 1 ? '' : 's' }}
                            </p>
                        </div>
                    </div>
                </div>

                @if ($trainings->count())

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">

                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Training
                                    </th>

                                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Date
                                    </th>

                                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Department
                                    </th>

                                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Trainer
                                    </th>

                                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Status
                                    </th>

                                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="bg-white divide-y divide-gray-100">

                                @foreach ($trainings as $training)
                                    <tr class="hover:bg-gray-50">

                                        <td class="px-5 py-4">
                                            <div class="font-medium text-gray-900">
                                                {{ $training->title }}
                                            </div>

                                            @if ($training->organization)
                                                <div class="text-xs text-gray-500 mt-1">
                                                    {{ $training->organization->name }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-5 py-4 text-sm text-gray-600">
                                            {{ $training->training_date?->format('d M Y') }}
                                        </td>

                                        <td class="px-5 py-4 text-sm text-gray-600">
                                            {{ $training->department ?: '—' }}
                                        </td>

                                        <td class="px-5 py-4 text-sm text-gray-600">
                                            {{ $training->trainer ?: '—' }}
                                        </td>

                                        <td class="px-5 py-4">
                                            @php
                                                $statusClasses = [
                                                    'planned' => 'bg-blue-100 text-blue-700',
                                                    'ongoing' => 'bg-yellow-100 text-yellow-700',
                                                    'completed' => 'bg-green-100 text-green-700',
                                                    'cancelled' => 'bg-red-100 text-red-700',
                                                ];
                                            @endphp

                                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $statusClasses[$training->status] ?? 'bg-gray-100 text-gray-700' }}">
                                                {{ ucfirst($training->status) }}
                                            </span>
                                        </td>

                                        {{-- Actions --}}
                                        <td class="px-5 py-4 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-3">

                                                <a href="{{ route('trainings.show', $training) }}"
                                                    class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">
                                                    View
                                                </a>

                                                @can('update', $training)
                                                    <a href="{{ route('trainings.edit', $training) }}"
                                                        class="text-amber-600 hover:text-amber-800 text-sm font-medium">
                                                        Edit
                                                    </a>
                                                @endcan

                                                @can('delete', $training)
                                                    <form method="POST"
                                                        action="{{ route('trainings.destroy', $training) }}"
                                                        onsubmit="return confirm('Are you sure you want to delete this training? This action may affect its associated records.');">
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="submit"
                                                            class="text-red-600 hover:text-red-800 text-sm font-semibold">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @endcan

                                            </div>
                                        </td>

                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="px-5 py-4 border-t border-gray-100">
                        {{ $trainings->links() }}
                    </div>

                @else

                    <div class="px-5 py-12 text-center">
                        <div class="text-4xl mb-3">
                            📚
                        </div>

                        <h3 class="font-semibold text-gray-800">
                            No training records found
                        </h3>

                        <p class="text-sm text-gray-500 mt-1">
                            @if (Auth::user()->isUser())
                                You are not registered for any training yet. Browse the catalogue to reserve your place.
                            @else
                                Create your first training programme to get started.
                            @endif
                        </p>

                        @if (Auth::user()->isUser())
                            <a href="{{ route('catalogue.index') }}"
                                class="inline-flex mt-4 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700">
                                Browse Catalogue
                            </a>
                        @endif

                        @if (Auth::user()->isAdmin() || Auth::user()->isTrainingCoordinator())
                            <a href="{{ route('trainings.create') }}"
                                class="inline-flex mt-4 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700">
                                Create Training
                            </a>
                        @endif
                    </div>

                @endif

            </div>
        </div>
    </div>
</x-app-layout>
```