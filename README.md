# Training Check

**Web-based link rot prevention and audit-ready training management system.**

Training Check keeps the evidence trail behind every training record intact and
retrievable years after the event. External evidence links are archived the
moment they are registered, files are checksummed, every edit is versioned, and
an auditor can pull a report for any date range without asking an administrator
to build one.

Built with Laravel 12, PHP 8.4, Blade, Tailwind CSS and SQLite.

---

## 1. Scope (project proposal mapping)

| Proposal requirement | Implementation |
| --- | --- |
| Replace fragile external evidence links with stored copies | `LinkArchiveService` fetches and stores a snapshot on link creation, on demand and on a nightly sweep (`links:archive --missing`) |
| Link health monitoring | `links:check` command stores HTTP status per link (`active`, `broken`, `expired_archived`, `unknown`) and surfaces it in **Link Health** |
| Audit-ready media vault | `/vault` lists every evidence file and archived snapshot with SHA-256 checksums, size, uploader, storage path and live integrity verification |
| Integrity verification | `vault:verify` recomputes checksums, backfills missing ones and exits non-zero when tampering or loss is detected |
| Version history for training records | `RecordVersion` stores an immutable snapshot, changed fields, actor and timestamp for every create/update/restore; `/trainings/{training}/history` allows one-click restore (RBAC restricted) |
| Change audit trail | `/audit-trail` is a filterable, paginated log of every recorded change across all versioned models |
| Dynamic audit reporting (not fixed quarters) | `/reports` accepts any `from`/`to` range plus organization/status filters, exports CSV and renders a print/PDF view |
| Calendar integration | `/settings/calendar` holds Google/Outlook OAuth connections and a token-protected ICS subscription feed at `/calendar/feed/{token}.ics` |
| Role-based access | `super_admin`, `organization_admin`, `training_coordinator`, `auditor`, `user` via `role` middleware |

---

## 2. Feature overview

### Training records
- Full CRUD for trainings with reference codes (`TC-YYYY-#####`), organization,
  department, trainer, location, schedule and status.
- Participants with attendance status, evidence uploads (private storage,
  SHA-256 checksum, uploader, MIME type, size) and external evidence links.

### Link rot prevention
- Each external link keeps a snapshot history (`link_archives`) with version
  number, final URL, HTTP status, content type, byte size, SHA-256 checksum and
  a plain-text excerpt.
- A failed capture is still recorded, so “we tried and the source was already
  gone” is auditable instead of invisible.
- Snapshots are served from organization-owned storage
  (`storage/app/external-evidence/...`), never from the third-party site.

### Versioning and audit trail
- `HasVersionHistory` trait records `created`, `updated`, `restored` and
  `archived` events with field-level before/after values.
- Restoring an old revision writes a new revision (history is append-only).
- The audit trail exposes record type, event, field changes, actor and time.

### Reporting
- KPI cards: audit readiness, trainings, participants, archive coverage.
- Link health breakdown, monthly distribution, department breakdown and a
  per-training readiness table with explicit gap reasons.
- CSV export (UTF-8 BOM for spreadsheet compatibility) and a print stylesheet.
- Empty periods report “—” instead of a misleading 100%.

### Calendar
- Internal calendar events per training.
- ICS subscription feed for Google Calendar / Outlook (per-user token,
  regenerate from settings).
- Google and Microsoft OAuth connect/disconnect scaffolding; tokens are stored
  per user and per provider, and events can be pushed with `calendar.sync-all`.

---

## 3. Requirements

- PHP 8.3+ with `pdo_sqlite`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`, `intl`
- Composer 2
- Node.js 20+ and npm
- SQLite (default) or MySQL/PostgreSQL

---

## 4. Installation

```bash
composer install
cp .env.example .env
php artisan key:generate

# SQLite (default)
touch database/database.sqlite

php artisan migrate --seed
npm install
npm run build
php artisan serve
```

The application is then available at <http://127.0.0.1:8000>.

> `npm run build` uses Vite 7. If the `vite` binary in `node_modules/.bin` is
> broken on your platform, run `node node_modules/vite/bin/vite.js build`.

### Demo accounts

`php artisan migrate --seed` creates one account per role. All use the password
`password`.

| Role | Email |
| --- | --- |
| Super Admin | `superadmin@example.com` |
| Organization Admin | `orgadmin@example.com` |
| Training Coordinator | `coordinator@example.com` |
| Auditor | `auditor@example.com` |
| User | `user@example.com` |

---

## 5. Configuration

Key `.env` values:

```dotenv
APP_NAME="Training Check"

# Storage / database
DB_CONNECTION=sqlite
FILESYSTEM_DISK=local

# Archiving
TRAINING_CHECK_ARCHIVE_ENABLED=true
TRAINING_CHECK_ARCHIVE_DISK=local
TRAINING_CHECK_ARCHIVE_MAX_BYTES=5242880
TRAINING_CHECK_ARCHIVE_TIMEOUT=25

# Google Calendar OAuth
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/calendar/callback/google"

# Microsoft (Outlook) Calendar OAuth
MICROSOFT_CLIENT_ID=
MICROSOFT_CLIENT_SECRET=
MICROSOFT_TENANT_ID=common
MICROSOFT_REDIRECT_URI="${APP_URL}/calendar/callback/microsoft"
```

Without OAuth credentials the calendar screen still works: the ICS feed and
internal events are fully functional, and the connect buttons explain that
credentials are missing.

Redis is **not** required. The original template booted Horizon, Telescope and a
Redis cache/queue; those providers are disabled so the system runs on the file
cache and synchronous queue. Enable them again only if you deploy Redis.

---

## 6. Scheduled maintenance

`routes/console.php`:

```php
Schedule::command('links:archive --missing')->dailyAt('02:30');
Schedule::command('vault:verify')->dailyAt('03:00');
```

Run the scheduler in production:

```bash
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

Useful commands:

| Command | Purpose |
| --- | --- |
| `php artisan links:check` | Probe every external link and update health status |
| `php artisan links:archive --missing` | Snapshot every link that has no successful archive yet |
| `php artisan links:archive --link=ID` | Archive one link on demand |
| `php artisan vault:verify` | Recompute checksums, backfill and report tampering |

`vault:verify` exits with status `1` when an artefact is tampered with or
missing, so CI and monitoring can alert on it.

---

## 7. Data model (new tables)

| Table | Purpose |
| --- | --- |
| `link_archives` | Immutable snapshots of external links (version, checksum, bytes, excerpt) |
| `record_versions` | Polymorphic version history (`snapshot`, `changes`, `event`, `user_id`) |
| `calendar_integrations` | Per-user Google/Outlook OAuth connections and feed tokens |

Existing tables gained audit columns: `training_evidence.checksum`,
`training_evidence.verified_at`, `external_links.archive_status`,
`external_links.archive_version`.

---

## 8. Testing

```bash
php artisan test
```

`tests/Feature/AuditModulesTest.php` covers:

- version creation and restore (including RBAC denial),
- manual archive capture with checksum, viewer and download,
- failed capture recorded without a stored file,
- vault listing plus integrity verification (clean, tampered, RBAC),
- dynamic report ranges, empty-period metrics and CSV/print output,
- audit trail listing and detail view,
- ICS feed token validation and calendar settings.

The suite runs against an in-memory SQLite database with `Http::fake()` and a
fake storage disk, so no network access is required.

---

## 9. Design notes and limitations

- Archive capture stores the raw HTTP response (HTML/PDF/text) and an excerpt.
  JavaScript-rendered content is not executed; for JS-heavy sources prefer a PDF
  or an official export. This is a deliberate trade-off for determinism and
  storage size.
- Captures are capped by `TRAINING_CHECK_ARCHIVE_MAX_BYTES` (5 MB default);
  larger responses are truncated and flagged.
- Calendar OAuth requires app registration with Google/Microsoft; the ICS feed
  works without it and is the recommended fallback for read-only subscriptions.
- SQLite is used for portability. For multi-user production deployments use
  MySQL/PostgreSQL and a queue worker.
- Archived snapshots are private by default and only reachable through
  authenticated routes (`/archives/{id}`, `/archives/{id}/download`).

---

## 10. Project layout

```
app/
  Console/Commands/        ArchiveLinksCommand, VerifyVaultCommand
  Http/Controllers/        Vault, LinkArchive, AuditReport, AuditTrail,
                           TrainingVersion, CalendarIntegration, CalendarFeed
  Models/                  LinkArchive, RecordVersion, CalendarIntegration,
                           Training, ExternalLink, TrainingEvidence, ...
  Models/Concerns/         HasVersionHistory
  Services/                LinkArchiveService, VaultIntegrityService,
                           VersionHistoryService, AuditReportService,
                           CalendarSyncService
resources/views/           vault, archives, reports, audit-trail,
                           trainings/history, calendar, dashboard
tests/Feature/             AuditModulesTest
```
