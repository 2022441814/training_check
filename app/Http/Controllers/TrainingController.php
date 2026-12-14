<?php

namespace App\Http\Controllers;

use App\Support\OrganizationScope;
use App\Support\TrainingRules;
use App\Models\Participant;
use App\Models\Training;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TrainingController extends Controller
{
    /**
     * Check whether the current user can manage training records.
     */
    private function authorizeTrainingManagement(): void
    {
        abort_unless(
            Auth::user()?->can(RolePermissions::TRAININGS_MANAGE),
            403,
            'You are not authorized to manage training records.'
        );
    }

    /**
     * Organizations a user may assign a training to.
     */
    private function availableOrganizations(User $user)
    {
        return OrganizationScope::options($user);
    }

    /**
     * Staff can only file records under their own organization; a super
     * administrator may choose any organization explicitly.
     */
    private function resolveOrganizationId(User $user, ?int $requested): ?int
    {
        return OrganizationScope::resolve($user, $requested);
    }

    /**
     * Display a listing of trainings.
     */
    public function index(Request $request)
    {
        $query = Training::with('organization')
            ->visibleTo($request->user());

        // Search
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('trainer', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        // Date filtering
        if ($request->filled('date_from')) {
            $query->whereDate(
                'training_date',
                '>=',
                $request->date_from
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'training_date',
                '<=',
                $request->date_to
            );
        }

        // Department filter
        if ($request->filled('department')) {
            $query->where(
                'department',
                $request->department
            );
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where(
                'status',
                $request->status
            );
        }

        $trainings = $query
            ->orderBy('training_date', 'desc')
            ->paginate(10)
            ->withQueryString();

        $departments = Training::query()
            ->visibleTo($request->user())
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        return view('trainings.index', compact(
            'trainings',
            'departments'
        ));
    }

    /**
     * Show the form for creating a new training.
     */
    public function create(Request $request)
    {
        $this->authorizeTrainingManagement();

        $organizations = $this->availableOrganizations($request->user());

        return view(
            'trainings.create',
            compact('organizations')
        );
    }

    /**
     * Store a newly created training.
     */
    public function store(Request $request)
    {
        $this->authorizeTrainingManagement();

        $validated = $request->validate(TrainingRules::rules());

        $validated['organization_id'] = $this->resolveOrganizationId(
            $request->user(),
            isset($validated['organization_id']) ? (int) $validated['organization_id'] : null
        );

        $validated['open_for_enrolment'] = $request->boolean('open_for_enrolment');

        $validated['capacity'] = filled($validated['capacity'] ?? null)
            ? (int) $validated['capacity']
            : null;

        $validated['created_by'] = Auth::id();

        $training = Training::create($validated);

        return redirect()
            ->route('trainings.show', $training)
            ->with(
                'success',
                'Training created successfully.'
            );
    }

    /**
     * Refuse a seat limit that is below the number of people already
     * registered, which would put the record straight into an overbooked
     * state that no user could resolve from the catalogue.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    private function guardCapacityAgainstEnrolments(
        Training $training,
        ?int $capacity
    ): void {
        if ($capacity === null) {
            return;
        }

        $enrolled = $training->enrolledCount();

        if ($capacity < $enrolled) {
            throw ValidationException::withMessages([
                'capacity' => sprintf(
                    'This training already has %d participant(s) registered, so the capacity cannot be lower than %d. Remove participants first, or leave the capacity empty for unlimited places.',
                    $enrolled,
                    $enrolled
                ),
            ]);
        }
    }

    /**
     * Display the specified training.
     */
    public function show(Request $request, Training $training)
    {
        $this->authorize('view', $training);

        $user = $request->user();

        $training->load([
            'organization',
            'creator',
            'participants' => fn ($query) => $user->isUser()
                ? $query->where('participants.user_id', $user->getKey())
                : $query,
            'evidence.uploader',
            'externalLinks.creator',
        ]);

        /*
         * Only managers may pick more participants, and only from the
         * records inside their own visibility scope.
         */
        $availableParticipants = $user->can(RolePermissions::PARTICIPANTS_MANAGE)
            ? Participant::query()
                ->visibleTo($user)
                ->whereNotIn('id', $training->participants->pluck('id'))
                ->orderBy('name')
                ->get()
            : collect();

        return view('trainings.show', compact(
            'training',
            'availableParticipants'
        ));
    }

    /**
     * Show the form for editing the specified training.
     */
    public function edit(Request $request, Training $training)
    {
        $this->authorize('update', $training);

        $organizations = $this->availableOrganizations($request->user());

        return view(
            'trainings.edit',
            compact(
                'training',
                'organizations'
            )
        );
    }

    /**
     * Update the specified training.
     */
    public function update(
        Request $request,
        Training $training
    ) {
        $this->authorize('update', $training);

        $validated = $request->validate(TrainingRules::rules());

        $validated['organization_id'] = $this->resolveOrganizationId(
            $request->user(),
            isset($validated['organization_id']) ? (int) $validated['organization_id'] : null
        );

        $validated['open_for_enrolment'] = $request->boolean('open_for_enrolment');

        if (array_key_exists('capacity', $validated)) {
            $validated['capacity'] = filled($validated['capacity'])
                ? (int) $validated['capacity']
                : null;

            $this->guardCapacityAgainstEnrolments(
                $training,
                $validated['capacity']
            );
        }

        $training->update($validated);

        return redirect()
            ->route('trainings.show', $training)
            ->with(
                'success',
                'Training updated successfully.'
            );
    }

    /**
     * Remove the specified training.
     */
    public function destroy(Training $training)
    {
        $this->authorize('delete', $training);

        $training->delete();

        return redirect()
            ->route('trainings.index')
            ->with(
                'success',
                'Training deleted successfully.'
            );
    }
}
