<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\TrainingCatalogueController;
use App\Http\Controllers\TrainingEnrolmentController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\TrainingEvidenceController;
use App\Http\Controllers\ExternalLinkController;
use App\Http\Controllers\LinkHealthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\OrganizationManagementController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;


Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/welcome', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    | All authenticated users can access the dashboard.
    */
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    | Every authenticated user can manage their own profile.
    */
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    /*
    |--------------------------------------------------------------------------
    | Training - Read
    |--------------------------------------------------------------------------
    | Super Admin, Organization Admin, Training Coordinator,
    | Auditor and User can view training records.
    */
    Route::middleware('role:super_admin,organization_admin,training_coordinator,auditor,user')
        ->group(function () {

            Route::get('/trainings', [TrainingController::class, 'index'])
                ->name('trainings.index');

            Route::get('/trainings/create', [TrainingController::class, 'create'])
                ->name('trainings.create');

            Route::get('/trainings/{training}', [TrainingController::class, 'show'])
                ->name('trainings.show');

            Route::get(
                '/trainings/{training}/evidence/{evidence}/download',
                [TrainingEvidenceController::class, 'download']
            )->name('trainings.evidence.download');

            Route::get(
                '/link-health',
                [LinkHealthController::class, 'index']
            )->middleware('can:link-health.view')->name('link-health.index');

            Route::get(
                '/link-health/create',
                [LinkHealthController::class, 'create']
            )->middleware('can:links.manage')->name('link-health.create');

            Route::get(
                '/link-health/{externalLink}/history',
                [LinkHealthController::class, 'history']
            )->middleware('can:link-health.view')->name('link-health.history');

            Route::get(
                '/calendar',
                [CalendarController::class, 'index']
            )->name('calendar.index');
        });

    /*
    |--------------------------------------------------------------------------
    | Training Catalogue - Self-Service Enrolment
    |--------------------------------------------------------------------------
    | Regular users browse the trainings open to their organization and
    | reserve or release their own place. The coordinator flows below are
    | untouched: staff never use this path.
    */
    Route::middleware(['role:user', 'can:trainings.enroll'])
        ->group(function () {

            Route::get('/catalogue', [TrainingCatalogueController::class, 'index'])
                ->name('catalogue.index');

            Route::post('/trainings/{training}/enrol', [TrainingEnrolmentController::class, 'store'])
                ->name('trainings.enrol');

            Route::delete('/trainings/{training}/enrol', [TrainingEnrolmentController::class, 'destroy'])
                ->name('trainings.cancel-enrolment');
        });

    /*
    |--------------------------------------------------------------------------
    | Training Management
    |--------------------------------------------------------------------------
    | Super Admin, Organization Admin and Training Coordinator
    | can create/update/delete trainings.
    */
    Route::middleware('role:super_admin,organization_admin,training_coordinator')
        ->group(function () {

            Route::post('/trainings', [TrainingController::class, 'store'])
                ->name('trainings.store');

            Route::get('/trainings/{training}/edit', [TrainingController::class, 'edit'])
                ->name('trainings.edit');

            Route::put('/trainings/{training}', [TrainingController::class, 'update'])
                ->name('trainings.update');

            Route::patch('/trainings/{training}', [TrainingController::class, 'update']);

            Route::delete('/trainings/{training}', [TrainingController::class, 'destroy'])
                ->name('trainings.destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | Participants - Read
    |--------------------------------------------------------------------------
    */
    Route::middleware('can:participants.view')
        ->group(function () {

            Route::get('/participants', [ParticipantController::class, 'index'])
                ->name('participants.index');

            Route::get('/participants/create', [ParticipantController::class, 'create'])
                ->middleware('can:participants.manage')
                ->name('participants.create');


            Route::get('/participants/{participant}', [ParticipantController::class, 'show'])
                ->name('participants.show');
        });

    /*
    |--------------------------------------------------------------------------
    | Participant Management
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin,organization_admin,training_coordinator')
        ->group(function () {

            Route::post('/participants', [ParticipantController::class, 'store'])
                ->name('participants.store');

            Route::get('/participants/{participant}/edit', [ParticipantController::class, 'edit'])
                ->name('participants.edit');

            Route::put('/participants/{participant}', [ParticipantController::class, 'update'])
                ->name('participants.update');

            Route::patch('/participants/{participant}', [ParticipantController::class, 'update']);

            Route::delete('/participants/{participant}', [ParticipantController::class, 'destroy'])
                ->name('participants.destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | Training Participants
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin,organization_admin,training_coordinator')
        ->group(function () {

            Route::post(
                '/trainings/{training}/participants',
                [ParticipantController::class, 'attach']
            )->name('trainings.participants.attach');

            Route::put(
                '/trainings/{training}/participants/{participant}',
                [ParticipantController::class, 'updateStatus']
            )->name('trainings.participants.update');

            Route::delete(
                '/trainings/{training}/participants/{participant}',
                [ParticipantController::class, 'detach']
            )->name('trainings.participants.detach');
        });

    /*
    |--------------------------------------------------------------------------
    | Evidence Management
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin,organization_admin,training_coordinator')
        ->group(function () {

            Route::post(
                '/trainings/{training}/evidence',
                [TrainingEvidenceController::class, 'store']
            )->name('trainings.evidence.store');

            Route::delete(
                '/trainings/{training}/evidence/{evidence}',
                [TrainingEvidenceController::class, 'destroy']
            )->name('trainings.evidence.destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | External Links
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin,organization_admin,training_coordinator')
        ->group(function () {

            Route::post(
                '/trainings/{training}/external-links',
                [ExternalLinkController::class, 'store']
            )->name('trainings.external-links.store');

            Route::delete(
                '/trainings/{training}/external-links/{externalLink}',
                [ExternalLinkController::class, 'destroy']
            )->name('trainings.external-links.destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | Link Health Actions
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin,organization_admin,training_coordinator')
        ->group(function () {

            Route::post(
                '/link-health',
                [LinkHealthController::class, 'store']
            )->name('link-health.store');

            Route::post(
                '/link-health/{externalLink}/check',
                [LinkHealthController::class, 'check']
            )->name('link-health.check');
        });

    /*
    |--------------------------------------------------------------------------
    | Calendar Actions
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin,organization_admin,training_coordinator,user')
        ->group(function () {

            Route::post(
                '/calendar/trainings/{training}/event',
                [CalendarController::class, 'createEvent']
            )->name('calendar.training.event');
        });
    Route::get(
    '/calendar/trainings/{training}/download',
    [\App\Http\Controllers\CalendarFeedController::class, 'download']
)->name('calendar.training.download');
});

/*
|--------------------------------------------------------------------------
| Demo Seeder
|--------------------------------------------------------------------------
|
| Development-only helper.
|
*/


/*
|--------------------------------------------------------------------------
| Training Check - Audit Vault, Reporting, Version History
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
     |--------------------------------------------------------------------------
     | Audit-Ready Media Vault
     |--------------------------------------------------------------------------
     */
    Route::get('/vault', [\App\Http\Controllers\VaultController::class, 'index'])
        ->middleware('can:vault.view')
        ->name('vault.index');

    Route::post('/vault/verify', [\App\Http\Controllers\VaultController::class, 'verify'])
        ->middleware('can:vault.verify')
        ->name('vault.verify');

    Route::get('/vault/evidence/{evidence}/download', [\App\Http\Controllers\VaultController::class, 'downloadEvidence'])
        ->name('vault.evidence.download');

    /*
     |--------------------------------------------------------------------------
     | Archived link snapshots
     |--------------------------------------------------------------------------
     */
    Route::get('/archives/{archive}', [\App\Http\Controllers\LinkArchiveController::class, 'show'])
        ->name('archives.show');

    Route::get('/archives/{archive}/download', [\App\Http\Controllers\LinkArchiveController::class, 'download'])
        ->name('archives.download');

    Route::post('/external-links/{externalLink}/archive', [\App\Http\Controllers\LinkArchiveController::class, 'store'])
        ->middleware('role:super_admin,organization_admin,training_coordinator')
        ->name('external-links.archive');

    /*
     |--------------------------------------------------------------------------
     | Audit reporting (dynamic date ranges)
     |--------------------------------------------------------------------------
     */
    Route::get('/reports', [\App\Http\Controllers\AuditReportController::class, 'index'])
        ->middleware('can:reports.view')
        ->name('reports.index');

    Route::get('/reports/export', [\App\Http\Controllers\AuditReportController::class, 'export'])
        ->middleware('can:reports.view')
        ->name('reports.export');

    Route::get('/reports/print', [\App\Http\Controllers\AuditReportController::class, 'print'])
        ->middleware('can:reports.view')
        ->name('reports.print');

    /*
     |--------------------------------------------------------------------------
     | Change audit trail
     |--------------------------------------------------------------------------
     */
    Route::get('/audit-trail', [\App\Http\Controllers\AuditTrailController::class, 'index'])
        ->middleware('can:audit-trail.view')
        ->name('audit-trail.index');

    Route::get('/audit-trail/{version}', [\App\Http\Controllers\AuditTrailController::class, 'show'])
        ->middleware('can:audit-trail.view')
        ->name('audit-trail.show');

    /*
     |--------------------------------------------------------------------------
     | Version history for training content
     |--------------------------------------------------------------------------
     */
    Route::get('/trainings/{training}/history', [\App\Http\Controllers\TrainingVersionController::class, 'index'])
        ->name('trainings.history');

    Route::post('/trainings/{training}/history/{version}/restore', [\App\Http\Controllers\TrainingVersionController::class, 'restore'])
        ->middleware('role:super_admin,organization_admin,training_coordinator')
        ->name('trainings.history.restore');

    /*
     |--------------------------------------------------------------------------
     | User management (super administrator only)
     |--------------------------------------------------------------------------
     | users.manage is granted to the super administrator role only.
     | Everything here is platform-wide: every account, in every
     | organisation, in one list.
     */
    Route::middleware(['role:super_admin', 'can:users.manage'])->group(function () {

        Route::get('/users', [UserManagementController::class, 'index'])
            ->name('users.index');

        Route::get('/users/create', [UserManagementController::class, 'create'])
            ->name('users.create');

        Route::post('/users', [UserManagementController::class, 'store'])
            ->name('users.store');

        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])
            ->name('users.edit');

        Route::put('/users/{user}', [UserManagementController::class, 'update'])
            ->name('users.update');

        Route::patch('/users/{user}', [UserManagementController::class, 'update']);

        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])
            ->name('users.destroy');

        Route::post('/users/{user}/restore', [UserManagementController::class, 'restore'])
            ->name('users.restore');

        /*
         | The organization registry. Same audience as user management:
         | a tenant must never be able to create or rename its own tenant.
         */
        Route::get('/organizations', [OrganizationManagementController::class, 'index'])
            ->name('organizations.index');

        Route::get('/organizations/create', [OrganizationManagementController::class, 'create'])
            ->name('organizations.create');

        Route::post('/organizations', [OrganizationManagementController::class, 'store'])
            ->name('organizations.store');

        Route::get('/organizations/{organization}/edit', [OrganizationManagementController::class, 'edit'])
            ->name('organizations.edit');

        Route::put('/organizations/{organization}', [OrganizationManagementController::class, 'update'])
            ->name('organizations.update');

        Route::delete('/organizations/{organization}', [OrganizationManagementController::class, 'destroy'])
            ->name('organizations.destroy');
    });

    /*
     |--------------------------------------------------------------------------
     | Gmail integration settings
     |--------------------------------------------------------------------------
     */
    Route::get('/settings/gmail', [\App\Http\Controllers\GmailIntegrationController::class, 'index'])
        ->name('gmail.settings');

    Route::get('/integrations/gmail/redirect', [\App\Http\Controllers\GmailIntegrationController::class, 'redirect'])
        ->name('gmail.connect');

    Route::get('/gmail/callback', [\App\Http\Controllers\GmailIntegrationController::class, 'callback'])
        ->name('gmail.callback');

    Route::delete('/gmail/integration', [\App\Http\Controllers\GmailIntegrationController::class, 'disconnect'])
        ->name('gmail.disconnect');

    /*
     |--------------------------------------------------------------------------
     | Calendar integration settings
     |--------------------------------------------------------------------------
     */
    Route::get('/settings/calendar', [\App\Http\Controllers\CalendarIntegrationController::class, 'index'])
        ->middleware('can:calendar.settings')
        ->name('calendar.settings');

    Route::get('/integrations/calendar/{provider}/redirect', [\App\Http\Controllers\CalendarIntegrationController::class, 'redirect'])
        ->name('calendar.connect');

    Route::get('/calendar/callback/{provider}', [\App\Http\Controllers\CalendarIntegrationController::class, 'callback'])
        ->name('calendar.callback');

    Route::delete('/calendar/integrations/{integration}', [\App\Http\Controllers\CalendarIntegrationController::class, 'destroy'])
        ->name('calendar.integrations.destroy');

    Route::post('/calendar/feed-token/regenerate', [\App\Http\Controllers\CalendarIntegrationController::class, 'regenerateFeedToken'])
        ->name('calendar.feed.regenerate');

    Route::post('/calendar/sync-all', [\App\Http\Controllers\CalendarIntegrationController::class, 'syncAll'])
        ->middleware('can:calendar.manage')
        ->name('calendar.sync-all');
});

/*
|--------------------------------------------------------------------------
| Public calendar subscription feed (token protected)
|--------------------------------------------------------------------------
*/
Route::get('/calendar/feed/{token}.ics', [\App\Http\Controllers\CalendarFeedController::class, 'show'])
    ->name('calendar.feed');

require __DIR__ . '/auth.php';
