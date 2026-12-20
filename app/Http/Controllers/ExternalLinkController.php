<?php

namespace App\Http\Controllers;

use App\Models\ExternalLink;
use App\Models\Training;
use App\Services\ExternalLinkRegistrar;
use App\Support\RolePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExternalLinkController extends Controller
{
    public function __construct(
        protected ExternalLinkRegistrar $registrar
    ) {
    }

    /**
     * Store a new external link for a training.
     *
     * The referenced content is archived immediately (link rot
     * prevention) and the live URL is checked once so the coordinator
     * sees its current health straight away. The work itself lives in
     * ExternalLinkRegistrar so the Link Health page can reuse it.
     */
    public function store(Request $request, Training $training)
    {
        $this->authorize('update', $training);
        Gate::authorize(RolePermissions::LINKS_MANAGE);

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'url' => [
                'required',
                'url',
                'max:2048',
            ],

            'link_type' => [
                'required',
                'in:Google Drive,Google Docs,Google Sheets,YouTube,SharePoint,Website,Other',
            ],

            'expires_at' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],
        ]);

        $result = $this->registrar->register(
            $training,
            $validated,
            $request->user()
        );

        /*
         * A form posted from the Link Health page asks to come back there
         * instead of landing on the training detail page.
         */
        $destination = $request->input('return_to') === 'link-health'
            ? route('link-health.index')
            : route('trainings.show', $training);

        return redirect()
            ->to($destination)
            ->with('success', $result['message']);
    }

    /**
     * Delete an external link.
     */
    public function destroy(
        Training $training,
        ExternalLink $externalLink
    ) {
        $this->authorize('update', $training);
        Gate::authorize(RolePermissions::LINKS_MANAGE);

        abort_unless(
            $externalLink->training_id === $training->id,
            404
        );

        $externalLink->delete();

        return redirect()
            ->route('trainings.show', $training)
            ->with('success', 'External link deleted successfully.');
    }
}
