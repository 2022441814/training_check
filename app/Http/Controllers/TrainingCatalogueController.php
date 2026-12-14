<?php

namespace App\Http\Controllers;

use App\Models\Training;
use App\Support\RolePermissions;
use Illuminate\Http\Request;

/**
 * The self-service catalogue: the trainings the signed-in user is allowed
 * to join. It only lists programmes the user may see, and it keeps fully
 * booked sessions visible so the remaining places are explicit instead of
 * the session silently disappearing. This screen never widens record
 * visibility.
 */
class TrainingCatalogueController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user->can(RolePermissions::TRAININGS_ENROLL),
            403,
            'You are not authorized to browse the training catalogue.'
        );

        $trainings = Training::query()
            ->with('organization')
            ->withCount('participants')
            ->enrollableBy($user)
            ->orderBy('training_date')
            ->orderBy('start_time')
            ->paginate(12);

        $enrolledTrainingIds = $user->participant
            ? $user->participant->trainings()->pluck('trainings.id')->all()
            : [];

        return view('trainings.catalogue', compact(
            'trainings',
            'enrolledTrainingIds'
        ));
    }
}
