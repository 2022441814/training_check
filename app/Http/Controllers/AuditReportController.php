<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Training;
use App\Services\AuditReportService;
use App\Support\RolePermissions;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AuditReportController extends Controller
{
    public function __construct(protected AuditReportService $reports)
    {
    }

    public function index(Request $request)
    {
        [$from, $to] = $this->resolvePeriod($request);

        $filters = $this->reportFilters($request);
        $filters['status_label'] = $filters['status'];

        $report = $this->reports->generate($from, $to, $filters);

        $organizations = $this->visibleOrganizations($request);

        $statuses = [
            'planned' => 'Planned',
            'ongoing' => 'Ongoing',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];

        return view('reports.index', [
            'report' => $report,
            'from' => $from,
            'to' => $to,
            'filters' => $filters,
            'organizations' => $organizations,
            'statuses' => $statuses,
            'preset' => $request->input('preset'),
        ]);
    }

    /**
     * Export the report as CSV.
     */
    public function export(Request $request)
    {
        [$from, $to] = $this->resolvePeriod($request);

        $report = $this->reports->generate($from, $to, $this->reportFilters($request));

        $filename = sprintf(
            'training-check-audit-%s-to-%s.csv',
            $from->format('Ymd'),
            $to->format('Ymd')
        );

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');

            /*
             * UTF-8 BOM so spreadsheet tools open the file correctly.
             */
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Reference',
                'Training',
                'Organization',
                'Date',
                'Status',
                'Department',
                'Trainer',
                'Participants',
                'Evidence Files',
                'External Links',
                'Archived Links',
                'Broken Links (No Archive)',
                'Audit Ready',
                'Audit Gaps',
            ]);

            foreach ($this->reports->exportRows($report) as $row) {
                fputcsv($handle, $row);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Summary']);
            fputcsv($handle, ['Total trainings', $report['trainings_total']]);
            fputcsv($handle, ['Completed trainings', $report['trainings_completed']]);
            fputcsv($handle, ['Participants', $report['participants_registered']]);
            fputcsv($handle, ['Attendance rate (%)', $report['attendance_rate']]);
            fputcsv($handle, ['Evidence files', $report['evidence_count']]);
            fputcsv($handle, ['External links', $report['links_total']]);
            fputcsv($handle, ['Archived links', $report['links_archived']]);
            fputcsv($handle, ['Archive coverage (%)', $report['archive_coverage']]);
            fputcsv($handle, ['Audit ready trainings', $report['audit_ready_count']]);
            fputcsv($handle, ['Audit readiness (%)', $report['audit_ready_rate']]);

            fclose($handle);
        }, $filename, $headers);
    }

    /**
     * Printable (PDF-ready) audit report.
     */
    public function print(Request $request)
    {
        [$from, $to] = $this->resolvePeriod($request);

        $report = $this->reports->generate($from, $to, $this->reportFilters($request));

        return view('reports.print', [
            'report' => $report,
            'from' => $from,
            'to' => $to,
            'generatedAt' => now(),
        ]);
    }

    /**
     * Staff may only report on their own organization; global roles may
     * filter freely.
     *
     * @return array<string, mixed>
     */
    protected function reportFilters(Request $request): array
    {
        $user = $request->user();

        $organizationId = $request->input('organization_id');

        if (! $user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            $organizationId = $user->organization_id;
        }

        return [
            'organization_id' => $organizationId,
            /*
             * An individual workspace has no organization to filter on, so
             * the report is narrowed to the records that account created.
             * Without this the report would aggregate every tenant.
             */
            'owner_id' => $organizationId === null
                && ! $user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)
                    ? $user->getKey()
                    : null,
            'status' => $request->input('status'),
        ];
    }

    protected function visibleOrganizations(Request $request)
    {
        $user = $request->user();

        if ($user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            return Organization::orderBy('name')->get(['id', 'name']);
        }

        return Organization::query()
            ->whereKey($user->organization_id)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Resolve either an explicit custom range or a quick preset.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolvePeriod(Request $request): array
    {
        $preset = $request->input('preset');

        if ($preset === 'quarter') {
            return [now()->startOfQuarter(), now()->endOfQuarter()];
        }

        if ($preset === 'year') {
            return [now()->startOfYear(), now()->endOfYear()];
        }

        if ($preset === 'last90') {
            return [now()->subDays(90)->startOfDay(), now()->endOfDay()];
        }

        /*
         * Default to year-to-date: an empty period would otherwise hide every
         * record and make the report look broken on first visit.
         */
        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->startOfYear();

        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfDay();

        if ($to->lessThan($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }
}
