<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExternalLinkResource;
use App\Models\ExternalLink;
use App\Models\Training;
use App\Services\ExternalLinkRegistrar;
use App\Support\RolePermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * External evidence links attached to a training.
 *
 * New links go through ExternalLinkRegistrar, so an API client gets the
 * same automatic evidence snapshot and first health check as the UI.
 */
class ExternalLinkController extends Controller
{
    public function __construct(protected ExternalLinkRegistrar $registrar)
    {
    }

    public function index(Request $request, Training $training): AnonymousResourceCollection
    {
        $this->authorize('view', $training);

        return ExternalLinkResource::collection(
            $training->externalLinks()
                ->withCount('archives')
                ->orderByDesc('id')
                ->paginate($request->integer('per_page', 25))
        );
    }

    public function store(Request $request, Training $training): JsonResponse
    {
        $this->authorize('update', $training);
        Gate::authorize(RolePermissions::LINKS_MANAGE);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'link_type' => ['required', 'in:Google Drive,Google Docs,Google Sheets,YouTube,SharePoint,Website,Other'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $result = $this->registrar->register($training, $data, $request->user());

        return (new ExternalLinkResource($result['link']->loadCount('archives')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(Training $training, ExternalLink $link): JsonResponse
    {
        $this->authorize('update', $training);
        Gate::authorize(RolePermissions::LINKS_MANAGE);

        abort_unless((int) $link->training_id === (int) $training->getKey(), 404);

        $link->delete();

        return response()->json(['message' => 'External link deleted.']);
    }
}
