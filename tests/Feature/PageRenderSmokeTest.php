<?php

namespace Tests\Feature;

use App\Enums\UserRoles;
use App\Models\CalendarIntegration;
use App\Models\ExternalLink;
use App\Models\Organization;
use App\Models\Participant;
use App\Models\RecordVersion;
use App\Models\Training;
use App\Models\TrainingEvidence;
use App\Models\User;
use App\Services\LinkArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Renders every authenticated page of the application.
 *
 * This exists because a route wired to a controller action whose Blade view
 * does not exist only fails at runtime with
 * "View [x] not found" / HTTP 500. A data provider covering every GET page
 * turns that class of defect into a failing test instead of a production error.
 */
class PageRenderSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private Training $training;

    private Participant $participant;

    private ExternalLink $link;

    private RecordVersion $version;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        Http::fake([
            'https://example.test/*' => Http::response('<html><body>Archived policy document</body></html>', 200, [
                'Content-Type' => 'text/html',
            ]),
        ]);

        $this->actor = User::factory()->create(['role' => UserRoles::TRAINING_COORDINATOR]);

        $organization = Organization::create([
            'name' => 'Smoke Test Organization',
            'created_by' => $this->actor->id,
        ]);

        $this->actor->forceFill(['organization_id' => $organization->id])->save();

        $this->training = Training::create([
            'organization_id' => $organization->id,
            'title' => 'Workplace Safety Induction',
            'description' => 'Baseline induction content.',
            'training_date' => now()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'location' => 'Training Room 1',
            'trainer' => 'Internal Trainer',
            'department' => 'Operations',
            'status' => 'completed',
            'created_by' => $this->actor->id,
        ]);

        $this->participant = Participant::create([
            'organization_id' => $organization->id,
            'name' => 'Nur Aisyah binti Rahman',
            'email' => 'aisyah@example.com',
            'phone' => '+60 12-345 6789',
            'employee_id' => 'EMP-0042',
            'department' => 'Operations',
            'position' => 'Executive',
        ]);

        $this->training->participants()->attach($this->participant->id, [
            'attendance_status' => 'present',
            'certificate_status' => 'issued',
        ]);

        Storage::disk('local')->put('evidence/smoke.txt', 'attendance sheet');

        TrainingEvidence::create([
            'training_id' => $this->training->id,
            'title' => 'Attendance sheet',
            'evidence_type' => 'attendance',
            'file_path' => 'evidence/smoke.txt',
            'file_name' => 'smoke.txt',
            'file_type' => 'text/plain',
            'file_size' => 15,
            'checksum' => hash('sha256', 'attendance sheet'),
            'verified_at' => now(),
            'uploaded_by' => $this->actor->id,
        ]);

        $this->link = ExternalLink::create([
            'training_id' => $this->training->id,
            'title' => 'Safety policy',
            'url' => 'https://example.test/policy',
            'link_type' => 'Other',
            'status' => 'active',
        ]);

        app(LinkArchiveService::class)->archive($this->link, $this->actor, 'manual');

        $this->training->update(['trainer' => 'External Trainer']);

        $this->version = RecordVersion::query()
            ->where('versionable_type', Training::class)
            ->where('versionable_id', $this->training->id)
            ->firstOrFail();

        CalendarIntegration::create([
            'user_id' => $this->actor->id,
            'provider' => 'google',
            'calendar_id' => 'primary',
            'calendar_name' => 'Primary',
            'is_active' => true,
        ]);
    }

    /**
     * Every GET page that should render for a training coordinator.
     *
     * @return array<string, array{0: string}>
     */
    public static function pageProvider(): array
    {
        return [
            'dashboard' => ['dashboard'],
            'trainings index' => ['trainings.index'],
            'trainings create' => ['trainings.create'],
            'training detail' => ['training.show'],
            'training edit' => ['training.edit'],
            'training history' => ['training.history'],
            'participants index' => ['participants.index'],
            'participants create' => ['participants.create'],
            'participant profile' => ['participant.show'],
            'participant edit' => ['participant.edit'],
            'link health' => ['link-health.index'],
            'link health history' => ['link-health.history'],
            'vault archives' => ['vault.index'],
            'vault evidence' => ['vault.evidence'],
            'reports' => ['reports.index'],
            'reports print' => ['reports.print'],
            'audit trail' => ['audit-trail.index'],
            'audit trail detail' => ['audit-trail.show'],
            'internal calendar' => ['calendar.index'],
            'calendar settings' => ['calendar.settings'],
            'profile' => ['profile.edit'],
        ];
    }

    #[DataProvider('pageProvider')]
    public function test_page_renders_without_server_error(string $page): void
    {
        $response = $this->actingAs($this->actor)->get($this->urlFor($page));

        $response->assertSuccessful();
    }

    public function test_report_csv_export_downloads(): void
    {
        $response = $this->actingAs($this->actor)->get(route('reports.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    /**
     * Resolve a page key to a concrete URL for the seeded records.
     */
    private function urlFor(string $page): string
    {
        return match ($page) {
            'dashboard' => route('dashboard'),
            'trainings.index' => route('trainings.index'),
            'trainings.create' => route('trainings.create'),
            'training.show' => route('trainings.show', $this->training),
            'training.edit' => route('trainings.edit', $this->training),
            'training.history' => route('trainings.history', $this->training),
            'participants.index' => route('participants.index'),
            'participants.create' => route('participants.create'),
            'participant.show' => route('participants.show', $this->participant),
            'participant.edit' => route('participants.edit', $this->participant),
            'link-health.index' => route('link-health.index'),
            'link-health.history' => route('link-health.history', $this->link),
            'vault.index' => route('vault.index'),
            'vault.evidence' => route('vault.index', ['tab' => 'evidence']),
            'reports.index' => route('reports.index'),
            'reports.print' => route('reports.print'),
            'audit-trail.index' => route('audit-trail.index'),
            'audit-trail.show' => route('audit-trail.show', $this->version),
            'calendar.index' => route('calendar.index'),
            'calendar.settings' => route('calendar.settings'),
            'profile.edit' => route('profile.edit'),
            default => throw new \InvalidArgumentException("Unknown page key: {$page}"),
        };
    }
}
