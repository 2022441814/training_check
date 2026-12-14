<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TrainingResource;
use App\Models\Training;
use App\Support\OrganizationScope;
use App\Support\TrainingRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * JSON API for training records.
 *
 * Every query runs through the same visibility scope as the web screens,
 * so the API can never become a side door around the organization
 * boundary or the individual workspace.
 */
class TrainingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:planned,ongoing,completed,cancelled'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Training::query()
            ->with('organization:id,name')
            ->withCount('participants')
            ->visibleTo($request->user());

        if (filled($filters['q'] ?? null)) {
            $term = $filters['q'];

            $query->where(function ($inner) use ($term) {
                $inner->where('trainings.title', 'like', "%{$term}%")
                    ->orWhere('trainings.trainer', 'like', "%{$term}%")
                    ->orWhere('trainings.department', 'like', "%{$term}%")
                    ->orWhere('trainings.location', 'like', "%{$term}%");
            });
        }

        if (! empty($filters['status'])) {
            $query->where('trainings.status', $filters['status']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('trainings.training_date', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('trainings.training_date', '<=', $filters['to']);
        }

        return TrainingResource::collection(
            $query->orderByDesc('training_date')
                ->paginate($request->integer('per_page', 15))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Training::class);

        $data = $request->validate(TrainingRules::rules());

        $data['organization_id'] = OrganizationScope::resolve(
            $request->user(),
            isset($data['organization_id']) ? (int) $data['organization_id'] : null
        );

        $data['open_for_enrolment'] = $request->boolean('open_for_enrolment');
        $data['capacity'] = filled($data['capacity'] ?? null)
            ? (int) $data['capacity']
            : null;
        $data['created_by'] = $request->user()->getKey();

        $training = Training::create($data);

        return (new TrainingResource(
            $training->load('organization:id,name')->loadCount('participants')
        ))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Training $training): TrainingResource
    {
        $this->authorize('view', $training);

        return new TrainingResource(
            $training->load('organization:id,name')->loadCount('participants')
        );
    }

    public function update(Request $request, Training $training): TrainingResource
    {
        $this->authorize('update', $training);

        $data = $request->validate(TrainingRules::rules());

        $requestedOrganization = array_key_exists('organization_id', $data)
            ? (int) $data['organization_id']
            : $training->organization_id;

        $data['organization_id'] = OrganizationScope::resolve(
            $request->user(),
            $requestedOrganization
        );

        $data['open_for_enrolment'] = $request->has('open_for_enrolment')
            ? $request->boolean('open_for_enrolment')
            : (bool) $training->open_for_enrolment;

        if (array_key_exists('capacity', $data)) {
            $data['capacity'] = filled($data['capacity'])
                ? (int) $data['capacity']
                : null;

            $this->guardCapacity($training, $data['capacity']);
        }

        $training->update($data);

        return new TrainingResource(
            $training->fresh()->load('organization:id,name')->loadCount('participants')
        );
    }

    public function destroy(Request $request, Training $training): JsonResponse
    {
        $this->authorize('delete', $training);

        $training->delete();

        return response()->json(['message' => 'Training deleted.']);
    }

    /**
     * A seat limit below the number of registered participants would put
     * the record straight into an overbooked state.
     */
    protected function guardCapacity(Training $training, ?int $capacity): void
    {
        if ($capacity === null) {
            return;
        }

        $enrolled = $training->enrolledCount();

        if ($capacity < $enrolled) {
            throw ValidationException::withMessages([
                'capacity' => sprintf(
                    'This training already has %d participant(s) registered, so the capacity cannot be lower than %d.',
                    $enrolled,
                    $enrolled
                ),
            ]);
        }
    }
}
