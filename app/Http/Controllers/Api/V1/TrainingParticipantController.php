<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ParticipantResource;
use App\Models\Participant;
use App\Models\Training;
use App\Support\OrganizationScope;
use App\Support\RolePermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Participants of a training.
 *
 * Reading is allowed to anyone who can see the training. Changing the
 * roster needs the participant-management capability, exactly like the
 * HTML screens.
 */
class TrainingParticipantController extends Controller
{
    public function index(Request $request, Training $training): AnonymousResourceCollection
    {
        $this->authorize('view', $training);

        return ParticipantResource::collection(
            $training->participants()
                ->orderBy('participants.name')
                ->paginate($request->integer('per_page', 25))
        );
    }

    public function store(Request $request, Training $training): JsonResponse
    {
        $this->authorize('update', $training);

        abort_unless(
            $request->user()->can(RolePermissions::PARTICIPANTS_MANAGE),
            403,
            'You are not authorized to manage participants.'
        );

        $data = $request->validate([
            'participant_id' => ['required', 'integer', 'exists:participants,id'],
            'attendance_status' => ['nullable', 'in:registered,present,absent,late'],
            'certificate_status' => ['nullable', 'in:pending,issued,not_required'],
        ]);

        abort_unless(
            Participant::query()
                ->visibleTo($request->user())
                ->whereKey($data['participant_id'])
                ->exists(),
            403,
            'That participant is outside your scope.'
        );

        $training->participants()->syncWithoutDetaching([
            $data['participant_id'] => [
                'attendance_status' => $data['attendance_status'] ?? 'registered',
                'certificate_status' => $data['certificate_status'] ?? 'pending',
            ],
        ]);

        $participant = $training->participants()
            ->whereKey($data['participant_id'])
            ->firstOrFail();

        return (new ParticipantResource($participant))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(Training $training, Participant $participant): JsonResponse
    {
        $this->authorize('update', $training);

        abort_unless(
            $training->participants()->whereKey($participant->getKey())->exists(),
            404,
            'That participant is not registered for this training.'
        );

        $training->participants()->detach($participant->getKey());

        return response()->json(['message' => 'Participant removed from training.']);
    }
}
