# Training Check — what changed

This build turns the original LMS scaffold into the training-compliance and
audit-readiness system described in the project proposal. Everything below was
implemented in this working copy and verified against a running instance.

## 1. Link rot prevention (automatic archiving)

- `app/Services/LinkArchiveService.php` fetches the target URL, stores the body
  in private storage (`storage/app/external-evidence/{training}/{link}/`), and
  records URL, final URL, HTTP status, content type, size, SHA-256 checksum and a
  text excerpt in `link_archives`.
- Snapshots are versioned per link; the newest captured snapshot is flagged as
  current and shown as “Archived vN” on the training page.
- Capture happens automatically when a link is added, on demand from the
  training page (“Archive now” / “Re-archive”), and nightly via
  `links:archive --missing`.
- Failed captures are stored too (status `failed`), so “the source was already
  gone” is provable rather than invisible.

## 2. Audit-Ready Media Vault (`/vault`)

- Two tabs: archived link snapshots and uploaded evidence files.
- Filters: free-text, training, type and date range.
- Each row shows size, uploader, storage reference and a live integrity badge.
- Evidence uploads now calculate a SHA-256 checksum at upload time.
- Link health checks remain available through `php artisan links:check`.
- `vault:verify` recomputes every checksum, backfills missing ones, and exits
  non-zero on tampering or missing artefacts (scheduled daily at 03:00).

## 3. Version history and change audit trail

- `record_versions` (polymorphic) stores an immutable snapshot plus field-level
  before/after values, event type, actor and timestamp.
- `/trainings/{training}/history` shows the timeline with change rows and a
  restore action (admin / organization admin / training coordinator only).
- Restores append a new `restored` revision instead of rewriting history.
- `/audit-trail` is a filterable, paginated log across all versioned records,
  with a detail page per revision.

## 4. Dynamic audit reporting (`/reports`)

- Any `from`/`to` range (defaults to year-to-date) plus organization and status
  filters — no fixed quarters.
- KPIs: audit readiness, trainings, participants and attendance, archive
  coverage; empty periods show “—” instead of a misleading 100%.
- Link health breakdown, monthly distribution, department breakdown and a
  per-training readiness table with explicit gap reasons.
- CSV export (UTF-8 BOM) and a print-ready view for PDF export.

## 5. Calendar integration (`/settings/calendar`)

- Token-protected ICS subscription feed
  (`/calendar/feed/{token}.ics`) that works in Google Calendar and Outlook
  without OAuth credentials.
- Google and Microsoft OAuth connect / disconnect scaffolding, per-user tokens,
  token regeneration and “sync all upcoming trainings”.
- Calendar events are created automatically with each training.

## 6. Dashboard, navigation and branding

- Dashboard adds an “Audit Readiness” strip (vault items, snapshots, links at
  risk, recorded changes) and a “Recent Recorded Changes” list.
- Navigation now exposes Trainings, Participants, Media Vault, Link Health,
  Reports, Calendar and Audit Trail; labels no longer clip.
- Branding changed from “LMS” to “Training Check” (logo, `APP_NAME`,
  `.env.example`, `config/app.php`).
- README rewritten; Docker stack simplified (no Redis/Horizon requirement).

## 7. Environment and housekeeping

- The application boots without Redis: `CACHE_STORE=file`,
  `QUEUE_CONNECTION=sync`, Horizon/Telescope providers removed.
- Removed stray junk files that shipped in the original archive (files named
  `12288,`, `8192,`, `main.cache`, …) and the obsolete LMS tests for the removed
  course/enrollment domain.
- `php artisan test`: **70 passed (190 assertions)**, including feature tests for
  archiving, vault integrity, versioning/restore, reporting, audit trail, the
  calendar feed and page-render smoke coverage of every authenticated screen.

## 8. Participant detail and edit pages (fix for `500` on `/participants/{id}`)

Opening a participant from the Participants list returned
`View [participants.show] not found` — the routes and controller actions
existed, but the two Blade templates had never been created.

- Added `resources/views/participants/show.blade.php`: profile card (employee ID,
  email, phone, department, position, last update), summary counters (trainings,
  attendance rate, certificates issued, participant since), full participation
  history with attendance/certificate badges, and manager-only edit and delete
  actions.
- Added `resources/views/participants/edit.blade.php`: pre-filled `PUT` form for
  name, email, phone, employee ID, department and position.
- Attendance rate is now calculated only over trainings where attendance has
  actually been recorded (`present`, `late`, `absent`). A participant who is
  merely `registered` shows “—” and “No attendance recorded yet” instead of a
  misleading 0 %.
- Added `tests/Feature/PageRenderSmokeTest.php`: 22 regression cases that request
  every authenticated page (dashboard, trainings, participants, vault, link
  health, reports, audit trail, calendar, settings, profile) plus the CSV export,
  so a missing view or broken partial fails the suite instead of reaching
  production.
- Verified in a browser: `/participants/3` and `/participants/3/edit` return 200
  and render correctly for the coordinator role.

## 9. Role-based visibility (one permission matrix, enforced everywhere)

Each role now sees only what its job requires. The rules live in a single place —
`app/Support/RolePermissions.php` — and every gate, policy, controller query, route
middleware and navigation link reads from it, so the UI and the API cannot drift
apart again.

| Area | super_admin | organization_admin | training_coordinator | auditor | user |
| --- | --- | --- | --- | --- | --- |
| Trainings | all orgs, manage | own org, manage | own org, manage | all organizations, read-only | only trainings they attend |
| Participants | all | own org, manage | own org, manage | all, read-only | — |
| Media Vault | view + verify | view + verify | view | view | — |
| Reports / CSV | view | view | view | view | — |
| Audit Trail | view | view | view | view | — |
| Link Health | view | view | view | view | — |
| Calendar settings | manage | manage | manage | personal only | personal only |
| Users & settings | manage | manage own org | — | — | — |

What changed under the hood:

- `users.organization_id` and `participants.organization_id` were added by
  `2026_11_05_100000_add_organization_scope_to_users_and_participants.php`
  (nullable, so an auditor or super admin can stay organization-agnostic).
- `Training::scopeVisibleTo()` and `Participant::scopeVisibleTo()` apply the
  organization boundary in SQL, so a filtered list can never leak a foreign row.
- `TrainingPolicy` / `ParticipantPolicy` enforce the same rule per record for
  `view`, `update`, `delete` and participant management; controllers call
  `authorize()` before touching a model.
- Every data route carries a `can:` middleware (`participants.view`, `vault.view`,
  `vault.verify`, `reports.view`, `audit-trail.view`, `link-health.view`,
  `calendar.manage`, `calendar.settings`, `trainings.manage`, …). Opening a URL
  directly returns 403 instead of rendering another role’s data.
- Archived-link endpoints (`LinkArchiveController`) now authorize both the
  `links.manage` gate and the parent training’s `update` policy before capturing or
  downloading.
- Navigation (`layouts/navigation.blade.php`, desktop and mobile) and every action
  button are wrapped in `@can`, so a role never sees a link it cannot use. The
  dashboard has a dedicated learner branch: a `user` sees only their own training
  rows, attendance status and calendar feed.
- The profile page shows a “Your access” card listing the exact abilities of the
  signed-in role, built from `RolePermissions::labels()`.
- Verified per role in a browser: `auditor@example.com` gets 403 on
  `/trainings/create` and `/participants/{id}/edit` and sees no edit buttons;
  `user@example.com` gets 403 on participants, vault, reports, audit trail and
  link health, and sees only Dashboard / Trainings / Calendar in the navigation.
- `tests/Feature/RoleIsolationTest.php` covers the matrix with 8 tests (47
  assertions), including a second organization so cross-organization isolation is
  proven even though the demo seed contains one organization.

Full suite: `php artisan test` — 70 passing tests, 190 assertions.

## 10. Table and filter layout fixes

- The audit trail table is now `table-fixed` with a `<colgroup>`
  (14 / 16 / 11 / 22 / 28 / 9 %). Column widths no longer depend on the longest
  cell, so the table matches the filter card and the page container instead of
  stretching past `max-w-7xl`.
- Change values are no longer cut with `Str::limit(..., 28)`; full values wrap on
  word boundaries (`break-words`, no `break-all`), so a long description stays
  readable instead of ending mid-word.
- Every data table sits in an `overflow-x-auto` wrapper inside its card
  (audit trail, its detail page, reports ×2, vault ×2, calendar events,
  participants, trainings, link health). On a 390 px viewport the page itself no
  longer scrolls sideways — only the table area does.
- `Archived` uses a teal badge (`bg-cyan-50 text-cyan-700`) instead of reusing the
  blue “Updated” style; created / updated / archived / restored / deleted each
  have a distinct colour.
- Date-range filters and the table now share the same width and grid alignment,
  and the filter row wraps cleanly at tablet widths.

## 11. Date filter, calendar and navigation overflow

Symptom: on the audit trail the `To` date field (and its calendar icon) was
pushed past the right edge of the white filter card, and the page scrolled
sideways on tablet-width screens, the calendar included.

Causes:

- The filter form was a single wrapping flex row. The search box `grow`
  absorbed the free space while the two `w-36` (144 px) date inputs were the
  last items, so they ended up flush against the card edge and Chrome's
  native `mm/dd/yyyy` field plus picker icon had no breathing room.
- The top navigation revealed its eight inline links from `sm` (640 px), which
  needs ~940 px. Between 640 and 1023 px the nav therefore widened the document
  and every page — calendar included — scrolled horizontally.

Fixes:

- The filter card is now two deliberate rows: search + Record + Action + User
  on the first, `From`/`To` plus the action buttons on the second. The date
  inputs get a fixed 176 px track (`sm:w-44`) and stack full width below
  `sm`, so the native date text and the calendar picker icon are always fully
  visible. `[color-scheme:light]` keeps the picker indicator dark on white.
- The navigation now collapses to the hamburger below `lg` (1024 px) instead of
  `sm`, so no page scrolls sideways at tablet widths.

Measured after the fix (`document.documentElement.scrollWidth` vs viewport):
1440 → 1425, 1024 → 1009, 900 → 885, 820 → 805, 768 → 753, 640 → 625,
390 → 375. No form control reports `scrollWidth > clientWidth` at any of these
widths, and nothing inside the filter card exceeds the card's right edge.

Audit attribution bonus: `VersionHistoryService` now stores `organization_id`
in the change snapshot, so a version whose record *and* training have been
deleted still resolves its tenant (`RecordVersion::record_organization`) instead
of showing an empty cell; the row is labelled `deleted record`.

Full suite after these changes: `php artisan test` — 73 passing tests,
216 assertions (including `test_deleted_record_keeps_its_organization_in_the_audit_trail`).

## 12. Link Health Monitoring: what it is for, and a real monitored-links list

**Why the module exists.** Section 1 covers link rot: the evidence an auditor
needs (course pages, certificates, policy PDFs) usually lives on someone else's
server, and those URLs disappear silently. Archiving alone only helps *after*
someone notices. Link Health Monitoring is the detection half of that control:
the `links:check` schedule re-tests every external link hourly through
`LinkHealthService`, records one `link_checks` row per attempt (HTTP status,
response time, error text, timestamp) and moves the link through four states:

| Status | Meaning | Audit consequence |
| --- | --- | --- |
| `active` | source resolves and the link is not past its expiry date | evidence is reachable today |
| `expired_archived` | source no longer resolves, but a captured snapshot exists | evidence still provable from the vault |
| `broken` | source no longer resolves and there is no snapshot | genuine audit risk, needs a new source or a manual capture |
| `unknown` | the check itself could not complete | not yet verified |

Status transitions are written to the version history (`Automatic link health
check`), so the audit trail shows *when* a source died, not only that it is
dead now.

**What was missing: the list.** The page had summary cards and a read-only
table. Two routes existed but nothing in the UI reached them, so the per-link
history page and the manual check action were effectively dead code.

- The "External Links" table is now the monitored-links list, sorted by most
  recent check, and adds a **Snapshot** column (current snapshot version, linked
to `/archives/{id}`, or `None`) and an **Actions** column with *History* and
  *Check now*.
- *Check now* posts to `link-health.check`; it is rendered only when the user
  passes `links.manage` **and** `update` on the parent training, so auditors
  keep read access while only admins/coordinators can trigger a check
  (`tests/Feature/LinkHealthListTest.php` covers both cases).
- Failed checks now surface their `error_message` under the response time
  instead of hiding behind a red badge.
- The card header explains the four statuses, so the list is readable without
the proposal.

**Seeder bug found while testing the button.** `DemoSeeder` used
`updateOrCreate()` for the demo link, which reset `status` to `unknown` on
every `db:seed` — the page showed `UNKNOWN` next to `HTTP 200` after a
re-seed. It now uses `firstOrCreate()`, so seeding never wipes monitored state.
Verified end to end: clicking *Check now* on `https://laravel.com` returned
"Health check queued…" and the row flipped from `UNKNOWN` to `ACTIVE` with a
3rd check recorded.

**Responsive behaviour.** Columns drop in priority order instead of forcing a
page-level scroll: Training below `md`, HTTP/Response below `lg`, Last
Checked/Snapshot below `sm` (with training, last check and snapshot folded
into the link cell on phones, and the two action buttons stacked). Table
width inside the card: 1440 → no scroll, 820 → 755 px (fits), 390 → 406 px in a
373 px wrapper (33 px of in-table scroll only); `document.scrollWidth` stays
1425 → 805 → 375, i.e. the page itself never scrolls sideways. (Section 13 trims
the phone cells further, to 369 px in a 341 px wrapper.)

Full suite after these changes: `php artisan test` — 76 passing tests, 237
assertions (3 new in `LinkHealthListTest`).

## 13. Adding a monitored link from the Link Health page

Until now a link could only be registered from a training page
(`trainings.show`), which meant leaving the monitoring list to add the thing you
were monitoring.

- `GET /link-health/create` (`link-health.create`) shows a small form: training,
title, link type, URL and an optional expiry date. The training dropdown lists
only trainings the user may manage, and an empty result explains that a
training is needed first.
- `POST /link-health` (`link-health.store`) validates the input, then registers
the link, takes a v1 evidence snapshot and runs the first health check in one
step. Both routes sit behind `can:links.manage`.
- The create/registration logic that used to live inline in
`ExternalLinkController` moved into `App\Services\ExternalLinkRegistrar`, so the
training page and the Link Health page share one code path:
`register(Training $training, array $data, ?User $actor = null)` returns
`['link' => ExternalLink, 'message' => string]` after `LinkArchiveService::archive()`
and `LinkHealthService::check()`.
- Because the shared service is now the only writer, the training-page form keeps
its old behaviour (`return_to` still controls the redirect, so
`POST /trainings/{training}/external-links` lands back on the training page) while
the Link Health form redirects to the monitoring list with a flash message.
- "+ Add monitored link" appears in the Link Health header and in the empty state.
It is only rendered when the user passes `links.manage` **and** can see at least
one training; auditors keep read-only access and get `403` on both new routes.

**Verified in the browser.** Signed in as `superadmin@example.com`, added
*Laravel Documentation* → `https://laravel.com/docs` for *Cybersecurity Awareness
Training*: the list flashed "External link … added successfully. Evidence
snapshot archived (v1). Link responded and is now active.", the new row showed
`ACTIVE`, `HTTP 200`, `497 ms`, `Snapshot v1` and 1 check. Signed in as
`auditor@example.com`: no add button, no *Check now*, `GET /link-health/create`
returns `403`.

**Two small layout fixes found while testing the new page.** The container of both
Link Health screens used `sm:px-6` with no base padding, so on phones the card and
the "← Back to Link Health Monitoring" link touched the screen edge; both now use
`px-4 sm:px-6 lg:px-8`. Table cells also drop to `px-3` below `sm`, which takes the
list from 441 px to 369 px inside a 341 px wrapper at 390 px viewport (28 px of
in-table scroll instead of 100 px) while `document.scrollWidth` stays 375.

**Assets.** `public/build` is rebuilt and shipped (`npm run build`), because the
responsive table utilities (`sm:table-cell`, `lg:table-cell`) only exist after a
build — a stale manifest silently kept the Snapshot and Last Checked columns
hidden on desktop.

Tests: `tests/Feature/LinkHealthListTest.php` grew to 11 tests / 55 assertions
(button visibility, training scoping, snapshot + first check, validation,
cross-organization `404`, auditor `403`, training-page regression).

Full suite: `php artisan test` — 97 passing tests, 312 assertions.

## 14. Self-enrolment for trainees (`/catalogue`)

Before this change a `user` could only look at trainings they had already been
added to; there was no route, controller action or button anywhere that let a
trainee reserve a place. Coordinators had to create the participant row and the
login account separately, with nothing linking the two. Self-enrolment is added
as an additive path next to the existing coordinator workflow.

- New capability `trainings.enroll` (`app/Support/RolePermissions.php`) granted
  to the `user` role only, so the permission matrix stays the single source of
  truth. Coordinators keep their existing “add participant” flow unchanged.
- `trainings.open_for_enrolment` (boolean, default `true`, migration
  `2026_11_05_120000_add_open_for_enrolment_to_trainings_table.php`) lets a
  coordinator close a session to self-service without deleting it, and a
  checkbox on the training create/edit forms exposes it.
- `Training::scopeEnrollableBy()` / `isEnrollableBy()` define what a trainee may
  join: status `planned` or `ongoing`, `training_date` not in the past, the flag
  open, and the organization matching (trainings or accounts without an
  organization are treated as open).
- `/catalogue` (`TrainingCatalogueController`) lists open trainings with a
  “Reserve my place” action and shows which ones the trainee already holds.
- `POST /trainings/{training}/enrol` and `DELETE /trainings/{training}/enrol`
  (`TrainingEnrolmentController`) reserve and release a place.
- `app/Services/EnrolmentService.php` runs both operations in a transaction. It
  reuses an existing participant row for the trainee's e-mail or creates one,
  links it to the login account (`participants.user_id`), writes the
  `training_participant` pivot with `attendance_status = registered` and
  `certificate_status = pending`, and binds an organization-less account to the
  training's organization so the rest of the app (visibility policies, reports)
  keeps working. Cancelling is only allowed while the row is still `registered`
  and the training has not started, so attendance already recorded by a
  coordinator is never silently removed.
- Trainee-facing UI: the training page shows “Your place is reserved” with a
  “Cancel my place” form, `/trainings` links to the catalogue and explains the
  empty state, and the participants forms gained a “linked login account” field
  so staff can attach an existing account to a participant row.
- `DemoSeeder` now gives `user@example.com` an organization, uses relative
  training dates and adds an open “Data Protection Essentials” training, so the
  catalogue has something to join on a fresh seed.
- `tests/Feature/TrainingEnrolmentTest.php` covers eligibility, the organization
  rule, duplicate enrolment, cancellation rules, authorization for other roles
  and the catalogue/route wiring (13 tests).


## 15. Seat limits: how a trainee knows a session is full

Self-enrolment alone had no notion of room size, so a session could be
overbooked and a trainee had no way to tell whether places were left. A training
now carries an optional seat limit, and every screen that lists it says how many
places remain.

- `trainings.capacity` (nullable unsigned integer, migration
  `2026_11_05_130000_add_capacity_to_trainings_table.php`). `NULL` means the
  coordinator did not cap the room, which is the default for existing rows, so
  nothing changes for trainings that never set a number.
- `Training` gained `enrolledCount()`, `hasCapacityLimit()`, `remainingPlaces()`,
  `isFull()` and `seatSummary()`. `enrolledCount()` reuses a `withCount()` result
  when the caller pre-loaded it, so listing screens do not fire one query per
  card.
- Enrolability is now split in two. `isOpenTo()` answers the policy question
  (status, date, registration switch, organization) and is what the controller
  uses for a 403. `isEnrollableBy()` adds the seat check and drives the button,
  so a full training is still listed but cannot be joined.
- `EnrolmentService::enrol()` re-reads the training with `lockForUpdate()` inside
  the transaction and counts the participants before inserting the pivot row.
  If the last place went to someone else in the meantime it throws
  `App\Exceptions\TrainingFullException`; the controller turns that into a
  friendly “fully booked” message instead of a 500 or a silent overbooking.
  Trainees who already hold a place are still recognised, so a double submit
  cannot be mistaken for a new reservation.
- Coordinator forms: a “Participant capacity” number field on the create and edit
  pages (empty = unlimited). Validation refuses `0`, negatives and non-numbers,
  and `TrainingController` refuses a capacity below the number of people already
  registered, which would otherwise leave the record permanently overbooked.
- Trainee-facing UI: catalogue cards show “3 of 5 places left”, “Fully booked”
  with a disabled button, or “Unlimited”; the training page shows
  “2 of 20 — 18 places still open”, and the not-registered panel explains that
  every place is taken instead of offering a form that would fail.
- `DemoSeeder` sets 20, 12 and 3 places on the three demo trainings so both the
  “places left” and the “full” states are visible on a fresh seed.
- `tests/Feature/TrainingCapacityTest.php` covers unlimited capacity, the
  remaining-places text, a full session staying listed but not reservable, the
  last place going to exactly one person, a cancellation freeing the place,
  duplicate submission on a full session, coordinator creation/update of the
  limit, clearing it back to unlimited, and the below-enrolment and invalid-value
  guards (14 tests).

Full suite at that point: `php artisan test` — 126 passing tests, 459 assertions
(139 tests / 553 assertions after sections 16–20).

## 16. Individual (no-organisation) accounts

Until now an account with `organization_id = NULL` could sign in but could not
create anything: `TrainingController` returned 403 and every query filtered on
an organisation the account did not have. The platform now supports a personal
workspace.

- `App\Support\OrganizationScope` resolves the organisation for a record: super
  admins may pick any organisation, staff are pinned to their own, and an
  organisation-less account gets `NULL`. The HTML controller and the API use the
  same helper.
- `Training::scopeVisibleTo()` gives an organisation-less user only the records
  it created (`trainings.created_by`). `TrainingPolicy` mirrors that rule for
  view/update/delete, so a personal record can never be opened, edited or
  deleted by another individual or by a tenant coordinator.
- Participants are scoped the same way. A new nullable `participants.created_by`
  column (migration `2026_11_05_140000_add_created_by_to_participants_table.php`)
  records the owner; `Participant::scopeVisibleTo()` and `ParticipantPolicy`
  accept a record when the account created it or owns the training it belongs
  to. `ParticipantController::store()` no longer refuses organisation-less
  accounts and stamps the creator.
- The create/edit training forms show a “Personal workspace” note instead of an
  organisation selector when the account has none.
- `AuditReportService`/`AuditReportController` add an `owner_id` filter for these
  accounts, so aggregate reports cannot count another tenant's records.
- `DemoSeeder` adds `individual@example.com` (password `password`, training
  coordinator, no organisation) plus a personal training with one participant.
- `tests/Feature/IndividualWorkspaceTest.php` covers creation without an
  organisation, list isolation, cross-individual 403s on show/update/delete,
  tenant 403s on personal records, and participant scoping (6 tests).

## 17. REST API v1 (`/api/v1`)

The application was browser-only; the only JSON route was Sanctum's `/api/user`.
A versioned API now exposes the same data and the same permissions.

- Authentication: `POST /api/v1/auth/login` exchanges e-mail/password for a
  Sanctum bearer token (rate limited to 10 attempts/minute), `GET /api/v1/auth/me`
  returns the profile and workspace type, `POST /api/v1/auth/logout` revokes the
  token. `createToken` was already available through the `HasApiTokens` trait.
- Resources: `TrainingResource`, `ParticipantResource`, `ExternalLinkResource`
  and `UserResource`. A training always reports `capacity`, `enrolled_count`,
  `remaining_places` and `is_full`.
- Endpoints: trainings list/create/read/update/delete (filters `q`, `status`,
  `from`, `to`, `per_page`), training participants list/attach/detach, training
  links list/create/delete, self-enrolment create/cancel, and a participant
  directory list/create.
- Authorisation: every query uses the same `visibleTo()` scopes and policies as
  the web screens, so a token cannot be used to cross an organisation boundary
  or reach another individual's record. Attaching a participant checks that the
  person is inside the caller's scope; training validation reuses
  `App\Support\TrainingRules` and the shared capacity guard.
- Enrolment returns `409 {"error":"training_full"}` when the room is booked out
  instead of a generic 403, mirroring the web message.
- `api-collection/` is a ready-to-import Bruno collection (also importable by
  Hoppscotch) with an environment that captures the token, `trainingId`,
  `participantId` and `linkId` from responses.
- `tests/Feature/ApiV1Test.php` covers token login/me, 401 without a token,
  individual creation, cross-tenant and cross-individual isolation, validation
  errors, the capacity guard, seat-limited self-enrolment (201 then 409) and the
  participant scope check (9 tests).

## 18. MySQL portability of the dashboard

`DashboardController` grouped trainings with SQLite's `strftime('%Y-%m', ...)`,
which fails on MySQL/PostgreSQL (`no such function`). The aggregation fed two
view variables (`chartLabels`, `chartTrainingData`) that no template or partial
referenced, so the query and the unused variables were removed instead of being
ported. The dashboard now issues one less query and contains no
database-specific SQL.

## 19. Calendar wording, and calendar sync scope

- The settings page said “Not configured on this server” next to Google/Outlook
  while the ICS subscription below it worked, which read as if the whole
  integration was broken. The page now states that the private subscription feed
  is live (badge “Active”, works with Google Calendar, Outlook and Apple
  Calendar) and that direct Google/Microsoft sync is optional and needs an OAuth
  application registered on the server, with the exact `.env` variables.
- The OAuth start button now explains the same thing instead of a bare “not
  configured”.
- While reviewing that flow, `CalendarIntegrationController::syncAll()` was found
  to iterate over `Training::query()` without a scope, so it could push other
  tenants' training titles into the signed-in user's calendar. It now uses
  `visibleTo(auth()->user())`.

## 20. Super-admin user management (`/users`)

Until now accounts could only be created with `php artisan tinker` or by editing
the seeder. The super administrator now has a **Users** section in the top
navigation, and only that role can see or reach it.

- **List every account.** `/users` shows every account in every organisation —
  name, email, role badge, organisation, creation date and state — with search
  by name/email, filters by role and organisation, and *Active / Removed / All*
tabs with counts. It paginates at 15 rows.
- **Add an account** (`/users/create`): name, email, role, optional organisation
  and password. The password is hashed by the model cast (never stored in
  plaintext), and the new account can sign in immediately. `organization_admin`
  requires an organisation, because a scoped role without one would see nothing;
  `super_admin` and `auditor` normally sit outside any organisation, and a
  `training_coordinator` may be left organisation-less for the individual
  workspace.
- **Edit an account** (`/users/{id}/edit`): change name, email, role or
  organisation. Leaving both password fields empty keeps the current password;
  filling them resets it.
- **Remove an account**: the account can no longer sign in and drops out of the
  active list. Removal is a *soft* delete — the row is kept so trainings,
  evidence, external links and audit-trail entries that reference the person
  still resolve, and the account can be **restored** from the *Removed* tab.
  Because of this, the same email cannot be re-added while the account is
  removed; the validation message tells the administrator to restore it instead.
- **Safety guards**: you cannot remove the account you are signed in with, and
  the last active super administrator cannot be removed or demoted, so the
  platform cannot lock itself out of user management.
- Access control is a new `users.manage` capability in
  `App\Support\RolePermissions`. It is deliberately absent from every role in
  the `MAP` matrix, so organisation admins, coordinators, auditors and regular
  users receive `403` on every `/users` route; the navigation link uses the same
  gate and stays hidden for them.
- Tests: `tests/Feature/UserManagementTest.php` (13 tests) covers cross-tenant
  listing, creation + real sign-in, validation, role/organisation changes,
  password retention and reset, soft removal with record preservation, restore,
  self-removal and last-super-admin guards, filters, and `403` for all four
  other roles. `ProfileTest` was updated because self-service account deletion
  now soft deletes too (the profile copy says records are retained).

## 21. Super-admin organization registry (`/organizations`)

Organizations could previously only be created by the seeder, so a fresh
install had nothing to choose in the *Add User* dropdown and no way to add a
tenant. The super administrator now has an **Organizations** section next to
*Users* in the navigation, gated by a second super-admin-only capability,
`organizations.manage`.

- **List every tenant** (`/organizations`): name, registration number, contact
  e-mail/phone and live counts of the user accounts, trainings and participants
  scoped to it, with platform totals above the table. Search matches name,
  registration number or e-mail. The *Users* count links to the user list
  filtered to that organization.
- **Register an organization** (`/organizations/create`): name (required,
  unique), registration/SSM number (optional, unique when given), contact
  e-mail, phone and address. `created_by` records who registered it.
- **Edit** (`/organizations/{id}/edit`): rename, correct the registration number
  or update contact details; the page states how much still depends on it.
- **Remove**: only when nothing references the tenant. The guard is deliberate —
  `users.organization_id`, `trainings.organization_id` and
  `participants.organization_id` are `nullOnDelete`, so an unguarded delete
  would silently turn a tenant's staff into personal-workspace accounts and
  strand their records outside any tenant. Soft-deleted accounts still block
  deletion (a later restore must land back in a real tenant), and the error
  message names the exact counts to move first.
- **Wired into user management**: a newly registered organization is immediately
  selectable in *Add User*; `/users/create?organization_id=N` preselects it; and
  when no organization exists at all, the add-user form shows an amber notice
  with a direct link to register one instead of a dead-end empty dropdown.
- Navigation: two extra links overflowed the top bar and clipped *Users* at
  1266px. The bar now uses tighter spacing, keeps the settings dropdown from
  shrinking, and shows the brand wordmark only from `xl` up, so all links fit.
  `npm run build` was re-run so the new utility classes exist in the CSS.
- Tests: `tests/Feature/OrganizationManagementTest.php` (18 tests) covers the
  listing with usage counts, creation, optional fields, validation (duplicate
  name, duplicate registration number, malformed e-mail, over-long phone),
  rename, the delete guard for users / trainings / removed accounts, deletion
  after records move elsewhere, the tenant being selectable and preselected on
  the add-user form, the empty-registry notice, search, the users-by-organization
  filter, and `403` for all four other roles.

Full suite: `php artisan test` — 157 passing tests, 648 assertions
(previous totals: 126/459 after section 15, 139/553 after sections 16–20).

## How to run

```bash
composer install
cp .env.example .env    # skip when the included .env is used
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

The archive ships with a working `.env` (SQLite, file cache, local mail) and a
seeded `database/database.sqlite`, so `php artisan serve` is enough after
`composer install`. Run `php artisan key:generate` only for a fresh install, and
rotate `APP_KEY` before any production deployment.

Demo accounts (password `password`): `superadmin@example.com`,
`orgadmin@example.com`, `coordinator@example.com`, `auditor@example.com`,
`user@example.com`, and `individual@example.com` (personal workspace, no
organisation).

The REST API is documented by the Bruno collection in `api-collection/`. Start
the server, open the collection, run *Auth → Login* (the token is stored
automatically) and then any request under Trainings / Participants / Links.

User administration walkthrough: sign in as `superadmin@example.com`, open
**Users** in the top navigation. Every account on the platform is listed across
organisations; *Add User* creates one (choose role, organisation and password),
*Edit* changes role/organisation or resets a password, and *Remove* disables the
login while keeping its records — the account reappears under the *Removed* tab
with a *Restore* action. Organisation admins, coordinators, auditors and regular
users do not see the link and get `403` on `/users`.

Organization walkthrough: as `superadmin@example.com`, open **Organizations**.
*Add Organization* registers a tenant (name, registration number, contact
details); the list shows how many users, trainings and participants belong to
each. *Remove* is only offered for a tenant with no records left — the others
show it greyed out with the reason on hover. A newly registered tenant is
immediately selectable when adding a user, and its *Users* count links to the
user list filtered to it.

Trainee walkthrough: sign in as `user@example.com`, open `/catalogue`, press
*Reserve my place* on “Data Protection Essentials” and the training page shows
the reservation, the seat counter (“1 of 3”) and a cancel action. The catalogue
lists every open session with its remaining places; once the last seat is taken
the card switches to “Fully booked” and the button is disabled, so nobody has to
find out after clicking. Coordinators still add participants from the training
page; “Places” on the create/edit form caps the training (leave it empty for
unlimited), and “Open for enrolment” controls whether the catalogue lists it at
all.
