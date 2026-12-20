<?php

namespace App\Http\Controllers;

use App\Exceptions\TrainingFullException;
use App\Models\Training;
use App\Services\EnrolmentService;
use App\Support\RolePermissions;
use Illuminate\Http\Request;

/**
 * Reserve and release the signed-in user's own place on a training.
 *
 * Every action is bound to the authenticated account: there is no way to
 * name another participant, so this cannot be used to enrol someone else.
 */
class TrainingEnrolmentController extends Controller
{
    public function __construct(
        private readonly EnrolmentService $enrolments
    ) {
    }

    public function store(Request $request, Training $training)
    {
        $user = $request->user();

        abort_unless(
            $user->can(RolePermissions::TRAININGS_ENROLL),
            403,
            'You are not authorized to enrol in trainings.'
        );

        /*
         * A closed, past or foreign training is a plain 403. A training that
         * is open but full is not an authorization problem: the visitor is
         * told the room is booked out and put back on the page they came
         * from.
         */
        abort_unless(
            $training->isOpenTo($user),
            403,
            'This training is not open for self-enrolment.'
        );

        try {
            $this->enrolments->enrol($training, $user);
        } catch (TrainingFullException) {
            return redirect()
                ->back(fallback: route('catalogue.index'))
                ->with(
                    'error',
                    $training->hasCapacityLimit()
                        ? 'Sorry, this training is fully booked. All '
                            . $training->capacity
                            . ' places are taken, so no new place can be reserved.'
                        : 'Sorry, this training is fully booked. No new place can be reserved.'
                );
        }

        return redirect()
            ->route('trainings.show', $training)
            ->with(
                'success',
                'Your place is reserved. You can cancel it from this page until the training starts.'
            );
    }

    public function destroy(Request $request, Training $training)
    {
        $user = $request->user();

        abort_unless(
            $user->can(RolePermissions::TRAININGS_ENROLL),
            403,
            'You are not authorized to manage your enrolment.'
        );

        if (! $this->enrolments->cancel($training, $user)) {
            return redirect()
                ->route('catalogue.index')
                ->with(
                    'error',
                    'This enrolment can no longer be cancelled. Please contact the training coordinator.'
                );
        }

        return redirect()
            ->route('catalogue.index')
            ->with(
                'success',
                'Your place has been cancelled.'
            );
    }
}
