<?php

namespace Tests\Feature;

use App\Enums\UserRoles;
use App\Models\CalendarEvent;
use App\Models\ExternalLink;
use App\Models\Organization;
use App\Models\RecordVersion;
use App\Models\Training;
use App\Models\TrainingEvidence;
use App\Models\User;
use App\Services\AuditReportService;
use App\Services\LinkArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function coordinator(): User
    {
        return User::factory()->create(['role' => UserRoles::TRAINING_COORDINATOR]);
    }

    private function training(User $actor, array $attributes = []): Training
    {
        $organization = Organization::create([
            'name' => 'Demo Organization',
            'created_by' => $actor->id,
        ]);

        $actor->forceFill(['organization_id' => $organization->id])->save();

        return Training::create(array_merge([
            'organization_id' => $organization->id,
            'title' => 'Security Awareness Training',
            'description' => 'Baseline awareness content.',
            'training_date' => now()->toDateString(),
            'status' => 'completed',
            'department' => 'Information Technology',
            'created_by' => $actor->id,
        ], $attributes));
    }

    private function evidence(Training $training, User $actor): TrainingEvidence
    {
        Storage::disk('local')->put('evidence/demo.txt', 'attendance sheet');

        return TrainingEvidence::create([
            'training_id' => $training->id,
            'title' => 'Attendance sheet',
            'evidence_type' => 'attendance',
            'file_path' => 'evidence/demo.txt',
            'file_name' => 'demo.txt',
            'file_type' => 'text/plain',
            'file_size' => 15,
            'checksum' => hash('sha256', 'attendance sheet'),
            'uploaded_by' => $actor->id,
        ]);
    }

    public function test_training_update_creates_version_and_restore_reverts_content(): void
    {
        $actor = $this->coordinator();
        $training = $this->training($actor);

        $training->update(['title' => 'Security Awareness Training 2026']);

        $versions = RecordVersion::query()
            ->where('versionable_type', Training::class)
            ->where('versionable_id', $training->id)
            ->orderBy('version_number')
            ->get();

        $this->assertGreaterThanOrEqual(2, $versions->count());
        $this->assertSame('updated', $versions->last()->event);
        $this->assertArrayHasKey('title', $versions->last()->changes);

        $original = $versions->first();

        $this->actingAs($actor)
            ->post(route('trainings.history.restore', [$training, $original]))
            ->assertRedirect();

        $this->assertSame('Security Awareness Training', $training->fresh()->title);

        $this->assertDatabaseHas('record_versions', [
            'versionable_type' => Training::class,
            'versionable_id' => $training->id,
            'event' => 'restored',
        ]);
    }

    public function test_user_role_cannot_restore_versions(): void
    {
        $actor = $this->coordinator();
        $training = $this->training($actor);
        $version = RecordVersion::query()
            ->where('versionable_type', Training::class)
            ->where('versionable_id', $training->id)
            ->firstOrFail();

        $basic = User::factory()->create(['role' => UserRoles::USER]);

        $this->actingAs($basic)
            ->post(route('trainings.history.restore', [$training, $version]))
            ->assertForbidden();
    }

    public function test_manual_archive_stores_checksum_and_viewer_and_download_work(): void
    {
        Http::fake([
            'https://example.test/*' => Http::response('<html>Archived evidence</html>', 200, [
                'Content-Type' => 'text/html',
            ]),
        ]);

        $actor = $this->coordinator();
        $training = $this->training($actor);

        $link = ExternalLink::create([
            'training_id' => $training->id,
            'title' => 'Completion certificate',
            'url' => 'https://example.test/certificate',
            'link_type' => 'Other',
        ]);

        $this->actingAs($actor)
            ->post(route('external-links.archive', $link))
            ->assertRedirect();

        $archive = $link->archives()->firstOrFail();

        $this->assertSame('captured', $archive->status);
        $this->assertSame(hash('sha256', '<html>Archived evidence</html>'), $archive->checksum);
        Storage::disk('local')->assertExists($archive->file_path);

        $this->actingAs($actor)
            ->get(route('archives.show', $archive))
            ->assertOk()
            ->assertSee('Completion certificate');

        $this->actingAs($actor)
            ->get(route('archives.download', $archive))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    public function test_failed_capture_is_recorded_without_storing_a_file(): void
    {
        Http::fake([
            'https://broken.test/*' => Http::response('', 500),
        ]);

        $actor = $this->coordinator();
        $training = $this->training($actor);

        $link = ExternalLink::create([
            'training_id' => $training->id,
            'title' => 'Broken resource',
            'url' => 'https://broken.test/resource',
            'link_type' => 'Other',
        ]);

        $archive = app(LinkArchiveService::class)->archive($link, $actor, 'manual');

        $this->assertSame('failed', $archive->status);
        $this->assertNull($archive->file_path);
        $this->assertSame(500, (int) $archive->http_status);
    }

    public function test_vault_lists_evidence_and_verifies_integrity(): void
    {
        $actor = $this->coordinator();
        $training = $this->training($actor);
        $this->evidence($training, $actor);

        $this->actingAs($actor)
            ->get(route('vault.index', ['tab' => 'evidence']))
            ->assertOk()
            ->assertSee('Attendance sheet');

        $this->artisan('vault:verify')->assertExitCode(0);

        $this->assertNotNull(
            TrainingEvidence::where('title', 'Attendance sheet')->firstOrFail()->verified_at
        );
    }

    public function test_tampered_evidence_is_flagged(): void
    {
        $actor = $this->coordinator();
        $training = $this->training($actor);
        $evidence = $this->evidence($training, $actor);

        Storage::disk('local')->put('evidence/demo.txt', 'modified after upload');

        // A tampered artefact makes the command exit non-zero so that CI and
        // scheduled monitoring surface the failure.
        $this->artisan('vault:verify')->assertExitCode(1);

        $summary = app(\App\Services\VaultIntegrityService::class)->verifyAll();

        $this->assertSame(1, $summary['tampered']);
        $this->assertNull($evidence->fresh()->verified_at);
    }

    public function test_user_role_cannot_trigger_vault_verify(): void
    {
        $basic = User::factory()->create(['role' => UserRoles::USER]);

        $this->actingAs($basic)
            ->post(route('vault.verify'))
            ->assertForbidden();
    }

    public function test_audit_report_index_renders_selected_range(): void
    {
        $actor = $this->coordinator();
        $training = $this->training($actor, ['training_date' => '2026-03-04']);

        $this->actingAs($actor)
            ->get(route('reports.index', ['from' => '2026-03-01', 'to' => '2026-03-31']))
            ->assertOk()
            ->assertSee($training->reference_code)
            ->assertSee('04 Mar 2026');
    }

    public function test_audit_report_metrics_are_null_when_period_is_empty(): void
    {
        $this->coordinator();

        $report = app(AuditReportService::class)->generate(
            now()->subYears(5)->startOfYear(),
            now()->subYears(5)->endOfYear()
        );

        $this->assertSame(0, $report['trainings_total']);
        $this->assertNull($report['audit_ready_rate']);
        $this->assertNull($report['archive_coverage']);
    }

    public function test_csv_export_contains_training_rows(): void
    {
        $actor = $this->coordinator();
        $training = $this->training($actor, ['training_date' => '2026-04-10']);

        $response = $this->actingAs($actor)->get(route('reports.export', [
            'from' => '2026-04-01',
            'to' => '2026-04-30',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();

        $this->assertStringContainsString($training->reference_code, $csv);
        $this->assertStringContainsString('Summary', $csv);
    }

    public function test_printable_report_renders(): void
    {
        $actor = $this->coordinator();
        $training = $this->training($actor, ['training_date' => '2026-05-11']);

        $this->actingAs($actor)
            ->get(route('reports.print', ['from' => '2026-05-01', 'to' => '2026-05-31']))
            ->assertOk()
            ->assertSee('Training Check')
            ->assertSee($training->reference_code);
    }

    public function test_audit_trail_lists_changes_and_detail_view(): void
    {
        $actor = $this->coordinator();
        $training = $this->training($actor);
        $training->update(['department' => 'Compliance']);

        $version = RecordVersion::query()
            ->where('versionable_type', Training::class)
            ->where('versionable_id', $training->id)
            ->where('event', 'updated')
            ->firstOrFail();

        $this->actingAs($actor)
            ->get(route('audit-trail.index'))
            ->assertOk()
            ->assertSee($training->title);

        $this->actingAs($actor)
            ->get(route('audit-trail.show', $version))
            ->assertOk()
            ->assertSee('department');
    }

    public function test_deleted_record_keeps_its_organization_in_the_audit_trail(): void
    {
        $actor = $this->coordinator();
        $training = $this->training($actor);
        $evidence = $this->evidence($training, $actor);

        $evidence->delete();
        $training->delete();

        $version = RecordVersion::query()
            ->where('versionable_type', TrainingEvidence::class)
            ->where('versionable_id', $evidence->id)
            ->where('event', 'deleted')
            ->firstOrFail();

        $this->assertNull($version->versionable);
        $this->assertFalse($version->record_exists);
        $this->assertSame('Demo Organization', $version->record_organization);
    }

    public function test_calendar_feed_requires_valid_token(): void
    {
        $actor = $this->coordinator();

        $training = $this->training($actor);

        CalendarEvent::create([
            'training_id' => $training->id,
            'title' => 'Quarterly compliance review',
            'event_date' => now()->addWeek()->toDateString(),
            'created_by' => $actor->id,
        ]);

        $this->get('/calendar/feed/not-a-real-token.ics')->assertNotFound();

        $token = $actor->calendarFeedToken();

        $response = $this->get("/calendar/feed/{$token}.ics");

        $response->assertOk();
        $this->assertStringContainsString('text/calendar', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('BEGIN:VCALENDAR', $response->getContent());
    }

    public function test_calendar_settings_page_renders(): void
    {
        $actor = $this->coordinator();

        $this->actingAs($actor)
            ->get(route('calendar.settings'))
            ->assertOk()
            ->assertSee('Calendar');
    }
}
