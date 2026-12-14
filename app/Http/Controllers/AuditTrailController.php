<?php

namespace App\Http\Controllers;

use App\Models\ExternalLink;
use App\Models\RecordVersion;
use App\Models\Training;
use App\Models\TrainingEvidence;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Http\Request;

class AuditTrailController extends Controller
{
    /**
     * Global, immutable change trail across every auditable record.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = RecordVersion::query()->with(['user', 'versionable']);

        /*
         * Organization staff only read the trail of their own records.
         * Auditors and super administrators read everything.
         */
        $seesEveryOrganization = $user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS);

        if (! $seesEveryOrganization) {
            $trainingIds = Training::query()->visibleTo($user)->pluck('id')->all();
            $linkIds = ExternalLink::query()->whereIn('training_id', $trainingIds)->pluck('id')->all();
            $evidenceIds = TrainingEvidence::query()->whereIn('training_id', $trainingIds)->pluck('id')->all();

            $query->where(function ($scope) use ($trainingIds, $linkIds, $evidenceIds) {
                $scope->where(function ($training) use ($trainingIds) {
                    $training->where('versionable_type', Training::class)
                        ->whereIn('versionable_id', $trainingIds);
                })->orWhere(function ($link) use ($linkIds) {
                    $link->where('versionable_type', ExternalLink::class)
                        ->whereIn('versionable_id', $linkIds);
                })->orWhere(function ($evidence) use ($evidenceIds) {
                    $evidence->where('versionable_type', TrainingEvidence::class)
                        ->whereIn('versionable_id', $evidenceIds);
                });
            });
        }

        if ($request->filled('type')) {
            $types = [
                'training' => \App\Models\Training::class,
                'external_link' => \App\Models\ExternalLink::class,
                'evidence' => \App\Models\TrainingEvidence::class,
            ];

            if (isset($types[$request->input('type')])) {
                $query->where('versionable_type', $types[$request->input('type')]);
            }
        }

        if ($request->filled('event')) {
            $query->where('event', $request->input('event'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        if ($request->filled('q')) {
            $search = $request->input('q');

            $query->where(function ($inner) use ($search) {
                $inner->where('note', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('snapshot', 'like', "%{$search}%");
            });
        }

        $versions = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $users = $seesEveryOrganization
            ? User::orderBy('name')->get(['id', 'name'])
            : User::query()
                ->where('organization_id', $user->organization_id)
                ->orderBy('name')
                ->get(['id', 'name']);

        $events = [
            RecordVersion::EVENT_CREATED => 'Created',
            RecordVersion::EVENT_UPDATED => 'Updated',
            RecordVersion::EVENT_ARCHIVED => 'Archived',
            RecordVersion::EVENT_RESTORED => 'Restored',
            RecordVersion::EVENT_DELETED => 'Deleted',
        ];

        $scopeLabel = $seesEveryOrganization
            ? 'All organizations'
            : ($user->organization->name ?? 'Your organization');

        return view('audit-trail.index', compact(
            'versions',
            'users',
            'events',
            'seesEveryOrganization',
            'scopeLabel'
        ));
    }

    public function show(RecordVersion $version)
    {
        $version->load(['user', 'versionable']);

        $user = request()->user();
        $target = $version->versionable;

        if ($target instanceof Training) {
            $this->authorize('view', $target);
        } elseif ($target instanceof ExternalLink && $target->training) {
            $this->authorize('view', $target->training);
        } elseif ($target instanceof TrainingEvidence && $target->training) {
            $this->authorize('view', $target->training);
        } elseif (! $user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            /*
             * Deleted records have no resolvable owner, so only global
             * roles may inspect their snapshot.
             */
            abort(403, 'This audit entry belongs to a deleted record outside your organization.');
        }

        return view('audit-trail.show', compact('version'));
    }
}
