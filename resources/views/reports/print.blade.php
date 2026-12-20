<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Training Check audit report {{ $from->format('Ymd') }}-{{ $to->format('Ymd') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #111827;
            margin: 0;
            padding: 32px;
            font-size: 12px;
            line-height: 1.45;
        }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 13px; text-transform: uppercase; letter-spacing: .06em; color: #4b5563; margin: 24px 0 8px; }
        .muted { color: #6b7280; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #4f46e5; padding-bottom: 12px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 600; }
        .ok { background: #ecfdf5; color: #047857; }
        .warn { background: #fffbeb; color: #b45309; }
        .bad { background: #fef2f2; color: #b91c1c; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #e5e7eb; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f9fafb; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        .kpis { display: flex; gap: 12px; margin-top: 16px; }
        .kpi { flex: 1; border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px; }
        .kpi .label { font-size: 9px; text-transform: uppercase; letter-spacing: .06em; color: #6b7280; }
        .kpi .value { font-size: 18px; font-weight: 700; margin-top: 2px; }
        .footer { margin-top: 28px; border-top: 1px solid #e5e7eb; padding-top: 8px; font-size: 10px; color: #9ca3af; }
        .toolbar { margin-bottom: 12px; }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
            @page { margin: 14mm; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>Training Check &mdash; Audit Report</h1>
            <div class="muted">
                Reporting period: {{ $from->format('d M Y') }} &ndash; {{ $to->format('d M Y') }}
                &middot; Generated {{ $generatedAt->format('d M Y, H:i') }}
            </div>
        </div>
        <div style="text-align:right">
            <div class="badge {{ $report['audit_ready_rate'] === null ? 'warn' : ($report['audit_ready_rate'] >= 90 ? 'ok' : ($report['audit_ready_rate'] >= 60 ? 'warn' : 'bad')) }}">
                {{ $report['audit_ready_rate'] === null ? 'No records in period' : $report['audit_ready_rate'].'% audit ready' }}
            </div>
            <div class="muted" style="margin-top:6px;">{{ $report['trainings_total'] }} training record(s)</div>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="label">Trainings</div><div class="value">{{ $report['trainings_total'] }}</div></div>
        <div class="kpi"><div class="label">Completed</div><div class="value">{{ $report['trainings_completed'] }}</div></div>
        <div class="kpi"><div class="label">Participants</div><div class="value">{{ $report['participants_registered'] }}</div></div>
        <div class="kpi"><div class="label">Attendance</div><div class="value">{{ $report['attendance_rate'] }}%</div></div>
        <div class="kpi"><div class="label">Evidence files</div><div class="value">{{ $report['evidence_count'] }}</div></div>
        <div class="kpi"><div class="label">Archived links</div><div class="value">{{ $report['links_archived'] }}</div></div>
    </div>

    <h2>Evidence preservation</h2>
    <table>
        <thead>
            <tr>
                <th>Link status</th>
                <th>Count</th>
                <th>Meaning</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Active</td>
                <td>{{ $report['links_active'] }}</td>
                <td>The original source still resolves.</td>
            </tr>
            <tr>
                <td>Expired &middot; archived</td>
                <td>{{ $report['links_expired_archived'] }}</td>
                <td>The source no longer resolves; the stored snapshot is the audit copy.</td>
            </tr>
            <tr>
                <td>Broken</td>
                <td>{{ $report['links_broken'] }}</td>
                <td>The source no longer resolves.</td>
            </tr>
            <tr>
                <td>Broken &amp; never archived</td>
                <td>{{ $report['links_at_risk'] }}</td>
                <td>Evidence is at risk of permanent loss and needs attention.</td>
            </tr>
        </tbody>
    </table>

    <h2>Training records</h2>
    <table>
        <thead>
            <tr>
                <th>Reference</th>
                <th>Training</th>
                <th>Date</th>
                <th>Status</th>
                <th>Participants</th>
                <th>Evidence</th>
                <th>Archived links</th>
                <th>Audit readiness</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['trainings'] as $training)
                @php($gaps = $report['audit_gaps'][$training->id] ?? [])
                <tr>
                    <td>{{ $training->reference_code }}</td>
                    <td>
                        {{ $training->title }}
                        @if ($training->department)
                            <div class="muted">{{ $training->department }}</div>
                        @endif
                    </td>
                    <td>{{ $training->training_date?->format('d M Y') }}</td>
                    <td>{{ ucfirst($training->status) }}</td>
                    <td>{{ $training->participants->count() }}</td>
                    <td>{{ $training->evidence->count() }}</td>
                    <td>
                        {{ $training->externalLinks->filter(fn ($link) => $link->archives->where('status', 'captured')->isNotEmpty())->count() }}
                        / {{ $training->externalLinks->count() }}
                    </td>
                    <td>
                        @if (empty($gaps))
                            <span class="badge ok">Ready</span>
                        @else
                            <span class="badge warn">Gaps</span>
                            <div class="muted">{{ implode('; ', $gaps) }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="muted">No trainings recorded in this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>Department summary</h2>
    <table>
        <thead>
            <tr>
                <th>Department</th>
                <th>Trainings</th>
                <th>Participants</th>
                <th>Evidence files</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['by_department'] as $department => $row)
                <tr>
                    <td>{{ $department }}</td>
                    <td>{{ $row['trainings'] }}</td>
                    <td>{{ $row['participants'] }}</td>
                    <td>{{ $row['evidence'] }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Training Check &mdash; web-based link rot prevention and audit-ready training management system.
        All figures are derived from records stored in the system; archived evidence is held in organisation-owned storage with SHA-256 integrity checks.
    </div>

    <div class="toolbar no-print" style="margin-top:20px;">
        <button onclick="window.print()"
            style="padding:8px 16px;background:#4f46e5;color:#fff;border:0;border-radius:6px;font-size:12px;cursor:pointer;">
            Print / Save as PDF
        </button>
        <a href="{{ route('reports.index', request()->query()) }}" style="margin-left:8px;font-size:12px;">Back to report</a>
    </div>
</body>
</html>
