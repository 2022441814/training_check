<?php

namespace App\Http\Controllers;

use App\Jobs\CheckExternalLink;
use App\Models\ExternalLink;
use App\Models\Training;
use App\Models\User;
use App\Services\ExternalLinkRegistrar;
use App\Support\RolePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LinkHealthController extends Controller
{
    /**
     * Link types accepted when registering a new monitored link. Kept in
     * sync with ExternalLinkController.
     */
    public const LINK_TYPES = [
        'Google Drive',
        'Google Docs',
        'Google Sheets',
        'YouTube',
        'SharePoint',
        'Website',
        'Other',
    ];

    public function __construct(
        protected ExternalLinkRegistrar $registrar
    ) {
    }

    /**
     * Display the Link Health Monitoring dashboard.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        /*
         * Only links belonging to trainings inside the user's scope are
         * listed, counted or offered as filter values.
         */
        $scoped = fn () => ExternalLink::query()->whereHas(
            'training',
            fn ($training) => $training->visibleTo($user)
        );

        $query = $scoped()
            ->with(['training', 'creator', 'currentArchive'])
            ->withCount('checks');

        /*
         * Search by:
         * - Link title
         * - URL
         * - Training title
         */
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%")
                    ->orWhereHas('training', function ($trainingQuery) use ($search) {
                        $trainingQuery->where(
                            'title',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }

        /*
         * Filter by health status.
         */
        if ($request->filled('status')) {
            $query->where(
                'status',
                $request->string('status')->toString()
            );
        }

        /*
         * Filter by link type.
         */
        if ($request->filled('link_type')) {
            $query->where(
                'link_type',
                $request->string('link_type')->toString()
            );
        }

        $links = $query
            ->latest('last_checked_at')
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        /*
         * Summary counts.
         */
        $counts = [
            'active' => $scoped()->where('status', 'active')->count(),
            'broken' => $scoped()->where('status', 'broken')->count(),
            'expired_archived' => $scoped()->where('status', 'expired_archived')->count(),
            'unknown' => $scoped()->where('status', 'unknown')->count(),
        ];

        /*
         * Available link types for the filter.
         */
        $linkTypes = $scoped()
            ->whereNotNull('link_type')
            ->distinct()
            ->orderBy('link_type')
            ->pluck('link_type');

        /*
         * Only roles that may manage links and that actually own at least
         * one training can register a new link from this page.
         */
        $canAddLinks = Gate::allows(RolePermissions::LINKS_MANAGE)
            && Training::query()->visibleTo($user)->exists();

        return view('link-health.index', compact(
            'links',
            'counts',
            'linkTypes',
            'canAddLinks'
        ));
    }

    /**
     * Show the form for registering a new monitored external link.
     */
    public function create(Request $request)
    {
        Gate::authorize(RolePermissions::LINKS_MANAGE);

        $trainings = $this->assignableTrainings($request->user());

        return view('link-health.create', [
            'trainings' => $trainings,
            'linkTypes' => self::LINK_TYPES,
            'preselectedTraining' => $request->integer('training'),
        ]);
    }

    /**
     * Register a new external link and queue its first health check.
     */
    public function store(Request $request)
    {
        Gate::authorize(RolePermissions::LINKS_MANAGE);

        $validated = $request->validate([
            'training_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'link_type' => ['required', 'in:' . implode(',', self::LINK_TYPES)],
            'expires_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $training = Training::query()
            ->visibleTo($request->user())
            ->findOrFail($validated['training_id']);

        $this->authorize('update', $training);

        $result = $this->registrar->register(
            $training,
            $validated,
            $request->user()
        );

        return redirect()
            ->route('link-health.index')
            ->with('success', $result['message']);
    }

    /**
     * Trainings the given user may attach a link to.
     */
    protected function assignableTrainings(User $user)
    {
        return Training::query()
            ->visibleTo($user)
            ->orderByDesc('training_date')
            ->orderBy('title')
            ->get()
            ->filter(fn (Training $training) => $user->can('update', $training))
            ->values();
    }

    /**
     * Display health check history for a specific external link.
     */
    public function history(ExternalLink $externalLink)
    {
        $externalLink->load(['training', 'creator']);

        $this->authorize('view', $externalLink->training);

        $checks = $externalLink->checks()
            ->latest('checked_at')
            ->paginate(20);

        return view('link-health.history', compact(
            'externalLink',
            'checks'
        ));
    }

    /**
     * Queue a manual health check for a specific external link.
     */
    public function check(ExternalLink $externalLink)
    {
        $this->authorize('update', $externalLink->training);
        Gate::authorize(RolePermissions::LINKS_MANAGE);

        CheckExternalLink::dispatch($externalLink);

        return redirect()
            ->route('link-health.index')
            ->with(
                'success',
                "Health check queued for {$externalLink->title}."
            );
    }
}
