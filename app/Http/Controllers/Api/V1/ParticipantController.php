<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Participant;
use App\Support\OrganizationScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use App\Http\Resources\ParticipantResource;
use App\Http\Controllers\Controller;

/**
 * Participant directory for API clients.
 */
class ParticipantController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Participant::class);

        return ParticipantResource::collection(
            Participant::query()
                ->visibleTo($request->user())
                ->orderBy('name')
                ->paginate($request->integer('per_page', 25))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Participant::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'employee_id' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
        ]);

        $data['organization_id'] = OrganizationScope::resolve(
            $request->user(),
            isset($data['organization_id']) ? (int) $data['organization_id'] : null
        );

        $data['created_by'] = $request->user()->getKey();

        $participant = Participant::create($data);

        return (new ParticipantResource($participant))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
