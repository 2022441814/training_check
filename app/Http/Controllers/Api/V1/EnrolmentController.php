<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\TrainingFullException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ParticipantResource;
use App\Models\Training;
use App\Services\EnrolmentService;
use App\Support\RolePermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Self-service place reservation over the API.
 *
 * The account can only ever reserve or release its own place: no user id
 * is accepted from the client.
 */
class EnrolmentController extends Controller
{
    public function __construct(private readonly EnrolmentService $enrolments)
    {
    }

    public function store(Request $request, Training $training): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->can(RolePermissions::TRAININGS_ENROLL),
            403,
            'You are not authorized to enrol in trainings.'
        );

        abort_unless(
            $training->isOpenTo($user),
            403,
            'This training is not open for enrolment, is already past, or is not available to your account.'
        );

        if ($training->isFull()) {
            return response()->json([
                'message' => 'This training is fully booked.',
                'error' => 'training_full',
                'capacity' => $training->capacity,
                'enrolled_count' => $training->enrolledCount(),
            ], Response::HTTP_CONFLICT);
        }

        try {
            $participant = $this->enrolments->enrol($training, $user);
        } catch (TrainingFullException $exception) {
            return response()->json([
                'message' => 'This training is fully booked.',
                'error' => 'training_full',
                'capacity' => $training->capacity,
                'enrolled_count' => $training->enrolledCount(),
            ], Response::HTTP_CONFLICT);
        }

        return (new ParticipantResource($participant))
            ->additional(['message' => 'Your place has been reserved.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(Request $request, Training $training): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->can(RolePermissions::TRAININGS_ENROLL),
            403,
            'You are not authorized to enrol in trainings.'
        );

        $cancelled = $this->enrolments->cancel($training, $user);

        if (! $cancelled) {
            return response()->json([
                'message' => 'There is no cancellable reservation for this account.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['message' => 'Your reservation has been released.']);
    }
}
