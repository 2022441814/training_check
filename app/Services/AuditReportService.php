<?php

namespace App\Services;

use App\Models\ExternalLink;
use App\Models\Training;
use App\Models\TrainingEvidence;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Builds audit-ready reporting for an arbitrary date range.
 *
 * The project proposal calls out the limitation of fixed monthly /
 * quarterly reporting: this service accepts any custom range so an
 * auditor can request e.g. "1 March to 12 May" without code changes.
 */
class AuditReportService
{
    /**
     * @return array<string, mixed>
     */
    public function build(Carbon $from, Carbon $to, array $filters = []): array
    {
        $trainings = $this->trainingQuery($from, $to, $filters)
            ->with(['organization', 'participants', 'evidence', 'externalLinks.archives'])
            ->orderBy('training_date')
            ->get();

        $trainingIds = $trainings->pluck('id');

        $evidenceQuery = TrainingEvidence::query()->whereIn('training_id', $trainingIds);
        $linkQuery = ExternalLink::query()->whereIn('training_id', $trainingIds);

        $links = (clone $linkQuery)
            ->with(['archives' => fn ($q) => $q->where('status', 'captured')])
            ->get();

        $linksTotal = $links->count();
        $linksArchived = $links->filter(fn (ExternalLink $link) => $link->archives->isNotEmpty())->count();
        $linksActive = $links->where('status', 'active')->count();
        $linksExpiredArchived = $links->where('status', 'expired_archived')->count();
        $linksBroken = $links->where('status', 'broken')->count();
        $linksAtRisk = $links->filter(
            fn (ExternalLink $link) => $link->status === 'broken' && $link->archives->isEmpty()
        )->count();

        $participantRows = $trainings->flatMap(fn (Training $training) => $training->participants);

        $registered = $participantRows->count();
        $attended = $participantRows
            ->filter(fn ($participant) => in_array($participant->pivot->attendance_status, ['present', 'late'], true))
            ->count();

        $auditReady = $trainings->filter(fn (Training $training) => $training->isAuditReady());
        $auditGaps = $trainings->mapWithKeys(function (Training $training) {
            $gaps = $training->auditGaps();

            return $gaps === [] ? [] : [$training->id => $gaps];
        });

        return [
            'from' => $from->copy()->startOfDay(),
            'to' => $to->copy()->endOfDay(),
            'trainings' => $trainings,
            'trainings_total' => $trainings->count(),
            'trainings_completed' => $trainings->where('status', 'completed')->count(),
            'trainings_planned' => $trainings->where('status', 'planned')->count(),
            'trainings_ongoing' => $trainings->where('status', 'ongoing')->count(),
            'trainings_cancelled' => $trainings->where('status', 'cancelled')->count(),
            'participants_registered' => $registered,
            'participants_attended' => $attended,
            'attendance_rate' => $registered > 0 ? round($attended / $registered * 100, 1) : 0.0,
            'evidence_count' => (clone $evidenceQuery)->count(),
            'evidence_bytes' => (int) (clone $evidenceQuery)->sum('file_size'),
            'links_total' => $linksTotal,
            'links_active' => $linksActive,
            'links_expired_archived' => $linksExpiredArchived,
            'links_broken' => $linksBroken,
            'links_archived' => $linksArchived,
            'links_at_risk' => $linksAtRisk,
            // Null means "not applicable" so an empty period is never
            // reported as 100% coverage.
            'archive_coverage' => $linksTotal > 0 ? round($linksArchived / $linksTotal * 100, 1) : null,
            'audit_ready_count' => $auditReady->count(),
            'audit_ready_rate' => $trainings->count() > 0
                ? round($auditReady->count() / $trainings->count() * 100, 1)
                : null,
            'audit_gaps' => $auditGaps,
            'by_department' => $this->groupByDepartment($trainings),
            'by_month' => $this->byMonth($trainings),
            'filters' => $filters,
        ];
    }

    /**
     * Alias used by the controller.
     *
     * @return array<string, mixed>
     */
    public function generate(Carbon $from, Carbon $to, array $filters = []): array
    {
        return $this->build($from, $to, $filters);
    }

    /**
     * Ordered rows for the CSV export.
     */
    public function exportRows(array $report): array
    {
        return array_map(
            fn (array $row) => array_values($row),
            $this->csvRows($report['trainings'])
        );
    }

    /**
     * Rows for the CSV export: one row per training with compliance flags.
     */
    public function csvRows(Collection $trainings): array
    {
        $rows = [];

        foreach ($trainings as $training) {
            $evidenceCount = $training->evidence->count();
            $links = $training->externalLinks;
            $archived = $links->filter(fn (ExternalLink $link) => $link->archives->where('status', 'captured')->isNotEmpty())->count();

            $gaps = $training->auditGaps();

            $rows[] = [
                'reference_code' => $training->reference_code,
                'title' => $training->title,
                'organization' => $training->organization?->name,
                'training_date' => $training->training_date?->toDateString(),
                'status' => $training->status,
                'department' => $training->department,
                'trainer' => $training->trainer,
                'participants' => $training->participants->count(),
                'evidence_files' => $evidenceCount,
                'external_links' => $links->count(),
                'archived_links' => $archived,
                'broken_links_without_archive' => $links->filter(
                    fn (ExternalLink $link) => $link->status === 'broken' && $link->archives->isEmpty()
                )->count(),
                'audit_ready' => $gaps === [] ? 'YES' : 'NO',
                'audit_gaps' => implode('; ', $gaps),
            ];
        }

        return $rows;
    }

    protected function trainingQuery(Carbon $from, Carbon $to, array $filters): Builder
    {
        return Training::query()
            ->whereDate('training_date', '>=', $from->toDateString())
            ->whereDate('training_date', '<=', $to->toDateString())
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['department'] ?? null, fn ($q, $department) => $q->where('department', $department))
            ->when($filters['organization_id'] ?? null, fn ($q, $id) => $q->where('organization_id', $id))
            ->when($filters['owner_id'] ?? null, fn ($q, $id) => $q->where('created_by', $id));
    }

    protected function groupByDepartment(Collection $trainings): array
    {
        return $trainings
            ->groupBy(fn (Training $training) => $training->department ?: 'Unassigned')
            ->map(fn (Collection $group) => [
                'trainings' => $group->count(),
                'participants' => $group->sum(fn (Training $training) => $training->participants->count()),
                'evidence' => $group->sum(fn (Training $training) => $training->evidence->count()),
            ])
            ->sortByDesc('trainings')
            ->all();
    }

    protected function byMonth(Collection $trainings): array
    {
        return $trainings
            ->groupBy(fn (Training $training) => $training->training_date?->format('Y-m'))
            ->map(fn (Collection $group) => $group->count())
            ->sortKeys()
            ->all();
    }
}
