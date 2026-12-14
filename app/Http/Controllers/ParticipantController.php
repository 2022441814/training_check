<?php

namespace App\Http\Controllers;

use App\Enums\UserRoles;
use App\Models\Participant;
use App\Models\Training;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ParticipantController extends Controller
{
    /**
     * Check whether the current user can manage participants.
     */
    private function authorizeParticipantManagement(): void
    {
        abort_unless(
            Auth::user()?->can(RolePermissions::PARTICIPANTS_MANAGE),
            403,
            'You are not authorized to manage participants.'
        );
    }

    /**
     * Display a listing of participants inside the user's scope.
     */
    public function index(Request $request)
    {
        $participants = Participant::query()
            ->visibleTo($request->user())
            ->orderBy('name')
            ->paginate(15);

        return view('participants.index', compact('participants'));
    }

    /**
     * Self-service accounts that can still be linked to a participant.
     *
     * Linking is optional: a coordinator can leave the record unlinked and
     * the user is matched by e-mail when they enrol themselves.
     */
    private function linkableUsers(User $user, ?Participant $participant = null)
    {
        $linked = Participant::query()
            ->whereNotNull('user_id')
            ->when(
                $participant,
                fn ($query) => $query->where('id', '!=', $participant->getKey())
            )
            ->pluck('user_id');

        return User::query()
            ->where('role', UserRoles::USER)
            ->whereNotIn('id', $linked)
            ->when(
                ! $user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS),
                fn ($query) => $query->where(
                    'organization_id',
                    $user->organization_id
                )
            )
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    /**
     * Show the form for creating a participant.
     */
    public function create(Request $request)
    {
        $this->authorizeParticipantManagement();

        $linkableUsers = $this->linkableUsers($request->user());

        return view('participants.create', compact('linkableUsers'));
    }

    /**
     * Store a newly created participant.
     */
    public function store(Request $request)
    {
        $this->authorizeParticipantManagement();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:50',
            ],

            'employee_id' => [
                'nullable',
                'string',
                'max:100',
            ],

            'department' => [
                'nullable',
                'string',
                'max:255',
            ],

            'position' => [
                'nullable',
                'string',
                'max:255',
            ],

            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                'unique:participants,user_id',
            ],
        ]);

        $user = $request->user();

        $validated['organization_id'] = $user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)
            ? ($request->integer('organization_id') ?: $user->organization_id)
            : $user->organization_id;

        // Owned by the creating account, which is what gives an individual
        // (no-organization) workspace access to its own people.
        $validated['created_by'] = $user->getKey();

        $validated['user_id'] = $this->resolveLinkedUserId(
            $request,
            $validated
        );

        Participant::create($validated);

        return redirect()
            ->route('participants.index')
            ->with(
                'success',
                'Participant created successfully.'
            );
    }

    /**
     * Display the specified participant.
     */
    public function show(Request $request, Participant $participant)
    {
        $this->authorize('view', $participant);

        $user = $request->user();

        $participant->load(['trainings' => function ($query) use ($user) {
            $query->whereIn(
                'trainings.id',
                Training::query()->visibleTo($user)->select('trainings.id')
            );
        }]);

        return view(
            'participants.show',
            compact('participant')
        );
    }

    /**
     * Show the form for editing a participant.
     */
    public function edit(Request $request, Participant $participant)
    {
        $this->authorize('update', $participant);

        $linkableUsers = $this->linkableUsers(
            $request->user(),
            $participant
        );

        return view(
            'participants.edit',
            compact('participant', 'linkableUsers')
        );
    }

    /**
     * Pick the login account to link: the submitted value wins, otherwise
     * an existing self-service account with the same e-mail is claimed.
     */
    private function resolveLinkedUserId(
        Request $request,
        array $validated,
        ?Participant $participant = null
    ): ?int {
        if ($request->filled('user_id')) {
            return (int) $request->input('user_id');
        }

        if ($participant !== null) {
            return $participant->user_id;
        }

        $email = $validated['email'] ?? null;

        if (blank($email)) {
            return null;
        }

        return User::query()
            ->where('role', UserRoles::USER)
            ->where('email', $email)
            ->whereNotIn(
                'id',
                Participant::query()
                    ->whereNotNull('user_id')
                    ->select('user_id')
            )
            ->value('id');
    }

    /**
     * Update the specified participant.
     */
    public function update(
        Request $request,
        Participant $participant
    ) {
        $this->authorize('update', $participant);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:50',
            ],

            'employee_id' => [
                'nullable',
                'string',
                'max:100',
            ],

            'department' => [
                'nullable',
                'string',
                'max:255',
            ],

            'position' => [
                'nullable',
                'string',
                'max:255',
            ],

            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('participants', 'user_id')
                    ->ignore($participant->getKey()),
            ],
        ]);

        $validated['user_id'] = $this->resolveLinkedUserId(
            $request,
            $validated,
            $participant
        );

        $participant->update($validated);

        return redirect()
            ->route(
                'participants.show',
                $participant
            )
            ->with(
                'success',
                'Participant updated successfully.'
            );
    }

    /**
     * Remove the specified participant.
     */
    public function destroy(Participant $participant)
    {
        $this->authorize('delete', $participant);

        $participant->delete();

        return redirect()
            ->route('participants.index')
            ->with(
                'success',
                'Participant deleted successfully.'
            );
    }

    /**
     * Attach a participant to a training.
     */
    public function attach(
        Request $request,
        Training $training
    ) {
        $this->authorize('update', $training);

        $validated = $request->validate([
            'participant_id' => [
                'required',
                'exists:participants,id',
            ],

            'attendance_status' => [
                'required',
                'in:registered,present,absent,late',
            ],

            'certificate_status' => [
                'required',
                'in:pending,issued,not_required',
            ],
        ]);

        abort_unless(
            Participant::query()
                ->visibleTo($request->user())
                ->whereKey($validated['participant_id'])
                ->exists(),
            403,
            'That participant is outside your organization.'
        );

        $training->participants()->syncWithoutDetaching([
            $validated['participant_id'] => [
                'attendance_status' =>
                    $validated['attendance_status'],

                'certificate_status' =>
                    $validated['certificate_status'],
            ],
        ]);

        return redirect()
            ->route('trainings.show', $training)
            ->with(
                'success',
                'Participant added successfully.'
            );
    }

    /**
     * Remove a participant from a training.
     */
    public function detach(
        Training $training,
        Participant $participant
    ) {
        $this->authorize('update', $training);

        $training->participants()->detach(
            $participant->id
        );

        return redirect()
            ->route('trainings.show', $training)
            ->with(
                'success',
                'Participant removed successfully.'
            );
    }

    /**
     * Update participant attendance/certificate status.
     */
    public function updateStatus(
        Request $request,
        Training $training,
        Participant $participant
    ) {
        $this->authorize('update', $training);

        $validated = $request->validate([
            'attendance_status' => [
                'required',
                'in:registered,present,absent,late',
            ],

            'certificate_status' => [
                'required',
                'in:pending,issued,not_required',
            ],
        ]);

        $training->participants()->updateExistingPivot(
            $participant->id,
            [
                'attendance_status' =>
                    $validated['attendance_status'],

                'certificate_status' =>
                    $validated['certificate_status'],
            ]
        );

        return redirect()
            ->route('trainings.show', $training)
            ->with(
                'success',
                'Participant status updated.'
            );
    }
}
