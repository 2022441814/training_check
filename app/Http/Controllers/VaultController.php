<?php

namespace App\Http\Controllers;

use App\Models\ExternalLink;
use App\Models\LinkArchive;
use App\Models\Training;
use App\Models\TrainingEvidence;
use App\Models\User;
use App\Services\VaultIntegrityService;
use App\Support\RolePermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VaultController extends Controller
{
    public function __construct(protected VaultIntegrityService $integrity)
    {
    }

    /**
     * The Audit-Ready Media Vault.
     *
     * Every stored audit artefact is listed with its checksum, limited to
     * the records the signed-in role is allowed to see.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $tab = $request->string('tab')->toString() === 'evidence'
            ? 'evidence'
            : 'archives';

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'training' => $request->query('training'),
            'type' => $request->query('type'),
            'from' => $request->query('from'),
            'to' => $request->query('to'),
        ];

        $trainings = Training::query()
            ->visibleTo($user)
            ->orderBy('title')
            ->get(['id', 'title', 'reference_code']);

        $items = $tab === 'evidence'
            ? $this->evidenceQuery($filters, $user)->paginate(15)->withQueryString()
            : $this->archiveQuery($filters, $user)->paginate(15)->withQueryString();

        $types = $tab === 'evidence'
            ? TrainingEvidence::query()
                ->whereHas('training', fn (Builder $q) => $q->visibleTo($user))
                ->distinct()
                ->orderBy('evidence_type')
                ->pluck('evidence_type')
            : LinkArchive::query()
                ->whereHas('externalLink.training', fn (Builder $q) => $q->visibleTo($user))
                ->whereNotNull('content_type')
                ->distinct()
                ->orderBy('content_type')
                ->pluck('content_type');

        $visibleEvidence = fn () => TrainingEvidence::query()
            ->whereHas('training', fn (Builder $q) => $q->visibleTo($user));

        $visibleArchives = fn () => LinkArchive::query()
            ->whereHas('externalLink.training', fn (Builder $q) => $q->visibleTo($user));

        $visibleLinks = fn () => ExternalLink::query()
            ->whereHas('training', fn (Builder $q) => $q->visibleTo($user));

        $stats = [
            'evidence_count' => (clone $visibleEvidence())->count(),
            'evidence_bytes' => (int) (clone $visibleEvidence())->sum('file_size'),
            'archive_count' => (clone $visibleArchives())->where('status', 'captured')->count(),
            'archive_bytes' => (int) (clone $visibleArchives())->where('status', 'captured')->sum('file_size'),
            'links_total' => (clone $visibleLinks())->count(),
            'links_archived' => (clone $visibleLinks())->withArchive()->count(),
            'links_at_risk' => (clone $visibleLinks())->where('status', 'broken')->withoutArchive()->count(),
            'last_verified_at' => (clone $visibleEvidence())->max('verified_at'),
        ];

        $stats['coverage'] = $stats['links_total'] > 0
            ? round($stats['links_archived'] / $stats['links_total'] * 100)
            : null;

        return view('vault.index', compact('tab', 'items', 'trainings', 'types', 'filters', 'stats'));
    }

    /**
     * Run a full integrity verification of the vault (own records only
     * unless the role can see every organization).
     */
    public function verify(Request $request)
    {
        $user = $request->user();

        if (! $user->can(RolePermissions::VAULT_VERIFY)) {
            abort(403);
        }

        $trainingIds = $user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)
            ? null
            : Training::query()->visibleTo($user)->pluck('id')->all();

        $summary = $this->integrity->verifyAll($trainingIds);

        $level = ($summary['tampered'] > 0 || $summary['missing'] > 0) ? 'error' : 'success';

        $message = sprintf(
            'Integrity check complete: %d artefact(s) checked, %d verified, %d tampered, %d missing.',
            $summary['checked'],
            $summary['verified'],
            $summary['tampered'],
            $summary['missing']
        );

        return redirect()
            ->route('vault.index')
            ->with($level, $message);
    }

    /**
     * Download a vault artefact (evidence or archived snapshot).
     */
    public function downloadEvidence(TrainingEvidence $evidence)
    {
        $this->authorize('view', $evidence->training);

        abort_unless(
            $evidence->file_path && Storage::disk('local')->exists($evidence->file_path),
            404
        );

        return Storage::disk('local')->download($evidence->file_path, $evidence->file_name);
    }

    protected function evidenceQuery(array $filters, User $user): Builder
    {
        return TrainingEvidence::query()
            ->whereHas('training', fn (Builder $q) => $q->visibleTo($user))
            ->with(['training', 'uploader'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $search = $filters['q'];

                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('file_name', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->when($filters['type'], fn (Builder $q, $type) => $q->where('evidence_type', $type))
            ->when($filters['training'], fn (Builder $q, $id) => $q->where('training_id', $id))
            ->when($filters['from'], fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'], fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))
            ->latest();
    }

    protected function archiveQuery(array $filters, User $user): Builder
    {
        return LinkArchive::query()
            ->whereHas('externalLink.training', fn (Builder $q) => $q->visibleTo($user))
            ->with(['externalLink.training', 'capturer'])
            ->where('status', 'captured')
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $search = $filters['q'];

                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('file_name', 'like', "%{$search}%")
                        ->orWhere('final_url', 'like', "%{$search}%")
                        ->orWhereHas('externalLink', function (Builder $link) use ($search) {
                            $link->where('title', 'like', "%{$search}%")
                                ->orWhere('url', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['type'], fn (Builder $q, $type) => $q->where('content_type', $type))
            ->when($filters['training'], fn (Builder $q, $id) => $q->whereHas(
                'externalLink',
                fn (Builder $link) => $link->where('training_id', $id)
            ))
            ->when($filters['from'], fn (Builder $q, $date) => $q->whereDate('captured_at', '>=', $date))
            ->when($filters['to'], fn (Builder $q, $date) => $q->whereDate('captured_at', '<=', $date))
            ->latest('captured_at');
    }
}
