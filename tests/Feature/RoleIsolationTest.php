<?php

namespace Tests\Feature;

use App\Enums\UserRoles;
use App\Models\Organization;
use App\Models\Participant;
use App\Models\RecordVersion;
use App\Models\Training;
use App\Models\TrainingEvidence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Proves the data boundary between roles and organizations.
 *
 * Two tenants are created with one training and one participant each.
 * Every role is exercised against both tenants so a regression that
 * widens visibility fails here instead of leaking data in production.
 */
class RoleIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organizationA;

    private Organization $organizationB;

    private Training $trainingA;

    private Training $trainingB;

    private Participant $participantA;

    private Participant $participantB;

    private User $organizationAdmin;

    private User $coordinator;

    private User $auditor;

    private User $superAdmin;

    private User $basicUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create(['role' => UserRoles::SUPER_ADMIN]);

        $this->organizationA = Organization::create([
            'name' => 'Alpha Training Centre',
            'registration_no' => 'ALPHA-001',
            'created_by' => $this->superAdmin->id,
        ]);

        $this->organizationB = Organization::create([
            'name' => 'Beta Training Centre',
            'registration_no' => 'BETA-001',
            'created_by' => $this->superAdmin->id,
        ]);

        $this->organizationAdmin = User::factory()->create([
            'role' => UserRoles::ORGANIZATION_ADMIN,
            'organization_id' => $this->organizationA->id,
        ]);

        $this->coordinator = User::factory()->create([
            'role' => UserRoles::TRAINING_COORDINATOR,
            'organization_id' => $this->organizationA->id,
        ]);

        $this->auditor = User::factory()->create(['role' => UserRoles::AUDITOR]);

        $this->basicUser = User::factory()->create(['role' => UserRoles::USER]);

        $this->trainingA = $this->makeTraining(
            $this->organizationA,
            'Alpha Manual Handling',
            'ALPHA-REF-001'
        );

        $this->trainingB = $this->makeTraining(
            $this->organizationB,
            'Beta Fire Safety Drill',
            'BETA-REF-001'
        );

        $this->participantA = $this->makeParticipant(
            $this->organizationA,
            $this->trainingA,
            'Alpha Participant',
            'alpha.participant@example.test',
            'ALPHA-EMP-1'
        );

        $this->participantB = $this->makeParticipant(
            $this->organizationB,
            $this->trainingB,
            'Beta Participant',
            'beta.participant@example.test',
            'BETA-EMP-1'
        );

        $this->participantA->forceFill(['user_id' => $this->basicUser->id])->save();
    }

    private function makeTraining(Organization $organization, string $title, string $reference): Training
    {
        return Training::create([
            'organization_id' => $organization->id,
            'title' => $title,
            'reference_code' => $reference,
            'description' => 'Isolation fixture.',
            'training_date' => now()->addWeek()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'location' => 'Training Room',
            'trainer' => 'Facilitator',
            'department' => 'Operations',
            'status' => 'planned',
            'created_by' => $this->superAdmin->id,
        ]);
    }

    private function makeParticipant(
        Organization $organization,
        Training $training,
        string $name,
        string $email,
        string $employeeId
    ): Participant {
        $participant = Participant::create([
            'organization_id' => $organization->id,
            'name' => $name,
            'email' => $email,
            'employee_id' => $employeeId,
            'department' => 'Operations',
            'position' => 'Analyst',
        ]);

        $training->participants()->attach($participant->id, [
            'attendance_status' => 'present',
            'certificate_status' => 'issued',
        ]);

        return $participant;
    }

    public function test_organization_admin_only_lists_own_organization_records(): void
    {
        $this->actingAs($this->admin())
            ->get(route('trainings.index'))
            ->assertOk()
            ->assertSee('Alpha Manual Handling')
            ->assertDontSee('Beta Fire Safety Drill');

        $this->actingAs($this->admin())
            ->get(route('participants.index'))
            ->assertSee('Alpha Participant')
            ->assertDontSee('Beta Participant');

        $this->actingAs($this->admin())
            ->get(route('reports.index', [
                'from' => now()->startOfYear()->toDateString(),
                'to' => now()->endOfYear()->toDateString(),
            ]))
            ->assertSee($this->trainingA->reference_code)
            ->assertDontSee($this->trainingB->reference_code);
    }

    public function test_organization_admin_cannot_open_or_change_other_organization_records(): void
    {
        $this->actingAs($this->admin())
            ->get(route('trainings.show', $this->trainingB))
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('trainings.edit', $this->trainingB))
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->put(route('trainings.update', $this->trainingB), ['title' => 'Hijacked'])
            ->assertForbidden();

        $this->assertSame('Beta Fire Safety Drill', $this->trainingB->fresh()->title);

        $this->actingAs($this->admin())
            ->get(route('participants.show', $this->participantB))
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('participants.edit', $this->participantB))
            ->assertForbidden();
    }

    public function test_training_coordinator_is_limited_to_own_organization(): void
    {
        $this->actingAs($this->coordinator)
            ->get(route('trainings.index'))
            ->assertOk()
            ->assertSee('Alpha Manual Handling')
            ->assertDontSee('Beta Fire Safety Drill');

        $this->actingAs($this->coordinator)
            ->get(route('trainings.show', $this->trainingB))
            ->assertForbidden();
    }

    public function test_auditor_reads_every_organization_but_cannot_change_records(): void
    {
        $this->actingAs($this->auditor)
            ->get(route('trainings.index'))
            ->assertOk()
            ->assertSee('Alpha Manual Handling')
            ->assertSee('Beta Fire Safety Drill');

        $this->actingAs($this->auditor)
            ->get(route('trainings.show', $this->trainingA))
            ->assertOk();

        $this->actingAs($this->auditor)
            ->get(route('trainings.show', $this->trainingB))
            ->assertOk();

        $this->actingAs($this->auditor)
            ->put(route('trainings.update', $this->trainingA), ['title' => 'Hijacked'])
            ->assertForbidden();

        $this->actingAs($this->auditor)
            ->delete(route('trainings.destroy', $this->trainingA))
            ->assertForbidden();
    }

    public function test_super_admin_reads_every_organization(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('trainings.index'))
            ->assertOk()
            ->assertSee('Alpha Manual Handling')
            ->assertSee('Beta Fire Safety Drill');
    }

    public function test_audit_trail_rows_follow_the_same_organization_boundary(): void
    {
        // Organization staff only read the trail of records they can see.
        foreach ([$this->admin(), $this->coordinator] as $manager) {
            $this->actingAs($manager)
                ->get(route('audit-trail.index'))
                ->assertOk()
                ->assertSee('Alpha Manual Handling')
                ->assertDontSee('Beta Fire Safety Drill')
                ->assertDontSee('Beta Training Centre');
        }

        // Auditors and super administrators read the whole trail.
        foreach ([$this->auditor, $this->superAdmin] as $reader) {
            $this->actingAs($reader)
                ->get(route('audit-trail.index'))
                ->assertOk()
                ->assertSee('Alpha Manual Handling')
                ->assertSee('Beta Fire Safety Drill');
        }

        // Learners never reach the screen at all.
        $this->actingAs($this->basicUser)
            ->get(route('audit-trail.index'))
            ->assertForbidden();
    }

    public function test_deleted_records_keep_their_audit_attribution(): void
    {
        // Evidence row that no longer exists, but whose snapshot still names
        // the parent training: the trail must still name the organization.
        RecordVersion::create([
            'versionable_type' => TrainingEvidence::class,
            'versionable_id' => 9999,
            'version_number' => 1,
            'event' => RecordVersion::EVENT_CREATED,
            'snapshot' => [
                'id' => 9999,
                'training_id' => $this->trainingA->id,
                'title' => 'Removed Alpha Certificate',
            ],
            'user_id' => $this->superAdmin->id,
            'user_name' => $this->superAdmin->name,
        ]);

        // Evidence row whose parent training is gone as well.
        RecordVersion::create([
            'versionable_type' => TrainingEvidence::class,
            'versionable_id' => 9998,
            'version_number' => 1,
            'event' => RecordVersion::EVENT_CREATED,
            'snapshot' => [
                'id' => 9998,
                'training_id' => 9998,
                'title' => 'Removed Orphan Record',
            ],
            'user_id' => $this->superAdmin->id,
            'user_name' => $this->superAdmin->name,
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('audit-trail.index'))
            ->assertOk()
            ->assertSee('Removed Alpha Certificate')
            ->assertSee('Alpha Training Centre')
            ->assertSee('Removed Orphan Record')
            ->assertSee('deleted record');

        // Orphaned history never leaks into an organization scoped view.
        $this->actingAs($this->coordinator)
            ->get(route('audit-trail.index'))
            ->assertOk()
            ->assertDontSee('Removed Alpha Certificate')
            ->assertDontSee('Removed Orphan Record');
    }

    public function test_user_only_sees_their_own_participation_record(): void
    {
        $this->actingAs($this->basicUser)
            ->get(route('trainings.index'))
            ->assertOk()
            ->assertSee('Alpha Manual Handling')
            ->assertDontSee('Beta Fire Safety Drill');

        $this->actingAs($this->basicUser)
            ->get(route('trainings.show', $this->trainingA))
            ->assertOk()
            ->assertSee('Alpha Participant')
            ->assertDontSee('Beta Participant');

        $this->actingAs($this->basicUser)
            ->get(route('trainings.show', $this->trainingB))
            ->assertForbidden();
    }

    public function test_user_cannot_reach_staff_only_screens(): void
    {
        foreach ([
            route('participants.index'),
            route('vault.index'),
            route('reports.index'),
            route('audit-trail.index'),
            route('link-health.index'),
            route('trainings.create'),
        ] as $url) {
            $this->actingAs($this->basicUser)->get($url)->assertForbidden();
        }

        $this->actingAs($this->basicUser)
            ->get(route('calendar.settings'))
            ->assertOk();

        $this->actingAs($this->basicUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Beta Fire Safety Drill');
    }

    public function test_user_cannot_create_or_change_records(): void
    {
        $this->actingAs($this->basicUser)
            ->post(route('trainings.store'), ['title' => 'Unauthorised'])
            ->assertForbidden();

        $this->actingAs($this->basicUser)
            ->post(route('participants.store'), ['name' => 'Unauthorised'])
            ->assertForbidden();

        $this->assertDatabaseMissing('trainings', ['title' => 'Unauthorised']);
        $this->assertDatabaseMissing('participants', ['name' => 'Unauthorised']);
    }

    private function admin(): User
    {
        return $this->organizationAdmin;
    }
}
