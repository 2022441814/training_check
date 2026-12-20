<?php

namespace Tests\Feature;

use App\Enums\UserRoles;
use App\Models\Organization;
use App\Models\Participant;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Individual (no-organization) workspace.
 *
 * A coordinator who does not belong to an organization must still be able
 * to keep their own training records, while those records stay invisible
 * to every other tenant and to every other individual account.
 */
class IndividualWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function makeIndividual(): User
    {
        return User::create([
            'name' => 'Freelance Coordinator',
            'email' => 'individual-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => UserRoles::TRAINING_COORDINATOR,
            'organization_id' => null,
        ]);
    }

    private function makeOrganization(string $name = 'Alpha Sdn Bhd'): Organization
    {
        return Organization::create([
            'name' => $name,
            'registration_no' => 'REG-' . strtoupper(substr(md5($name), 0, 6)),
        ]);
    }

    private function makeTraining(array $attributes = []): Training
    {
        return Training::create(array_merge([
            'title' => 'Personal Workshop',
            'training_date' => now()->addWeek()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'status' => 'planned',
        ], $attributes));
    }

    public function test_individual_coordinator_can_create_a_training_without_an_organization(): void
    {
        $individual = $this->makeIndividual();

        $response = $this->actingAs($individual)->post(route('trainings.store'), [
            'title' => 'Freelance Data Protection Workshop',
            'training_date' => now()->addWeek()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'status' => 'planned',
            'capacity' => 10,
        ]);

        $training = Training::firstOrFail();

        $response->assertRedirect(route('trainings.show', $training));

        $this->assertNull($training->organization_id);
        $this->assertSame($individual->id, (int) $training->created_by);
        $this->assertSame(10, $training->capacity);
        $this->assertStringStartsWith('TC-', (string) $training->reference_code);
    }

    public function test_individual_account_only_sees_its_own_training_records(): void
    {
        $individual = $this->makeIndividual();
        $otherIndividual = $this->makeIndividual();
        $organization = $this->makeOrganization();

        $this->makeTraining([
            'title' => 'Shared Personal One',
            'created_by' => $individual->id,
        ]);

        $this->makeTraining([
            'title' => 'Second Person Record',
            'created_by' => $otherIndividual->id,
        ]);

        $this->makeTraining([
            'title' => 'Tenant Training',
            'organization_id' => $organization->id,
        ]);

        $this->actingAs($individual)
            ->get(route('trainings.index'))
            ->assertOk()
            ->assertSeeText('Shared Personal One')
            ->assertDontSeeText('Second Person')
            ->assertDontSeeText('Tenant Training');
    }

    public function test_individual_cannot_reach_another_persons_record(): void
    {
        $individual = $this->makeIndividual();
        $otherIndividual = $this->makeIndividual();

        $training = $this->makeTraining([
            'title' => 'Private Record',
            'created_by' => $otherIndividual->id,
        ]);

        $this->actingAs($individual)
            ->get(route('trainings.show', $training))
            ->assertForbidden();

        $this->actingAs($individual)
            ->put(route('trainings.update', $training), [
                'title' => 'Hijacked',
                'training_date' => now()->addWeek()->toDateString(),
                'status' => 'planned',
            ])
            ->assertForbidden();

        $this->actingAs($individual)
            ->delete(route('trainings.destroy', $training))
            ->assertForbidden();

        $this->assertDatabaseHas('trainings', [
            'id' => $training->id,
            'title' => 'Private Record',
        ]);
    }

    public function test_individual_cannot_reach_an_organization_record(): void
    {
        $individual = $this->makeIndividual();
        $organization = $this->makeOrganization();

        $training = $this->makeTraining([
            'title' => 'Tenant Only',
            'organization_id' => $organization->id,
        ]);

        $this->actingAs($individual)
            ->get(route('trainings.show', $training))
            ->assertForbidden();
    }

    public function test_personal_records_are_not_visible_to_organization_staff(): void
    {
        $individual = $this->makeIndividual();
        $organization = $this->makeOrganization();

        $coordinator = User::create([
            'name' => 'Tenant Coordinator',
            'email' => 'tenant-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => UserRoles::TRAINING_COORDINATOR,
            'organization_id' => $organization->id,
        ]);

        $training = $this->makeTraining([
            'title' => 'Freelance Only',
            'created_by' => $individual->id,
        ]);

        $this->actingAs($coordinator)
            ->get(route('trainings.index'))
            ->assertOk()
            ->assertDontSeeText('Freelance Only');

        $this->actingAs($coordinator)
            ->get(route('trainings.show', $training))
            ->assertForbidden();
    }

    public function test_personal_participants_are_scoped_to_the_owner(): void
    {
        $individual = $this->makeIndividual();
        $otherIndividual = $this->makeIndividual();

        $training = $this->makeTraining([
            'title' => 'Freelance Workshop',
            'created_by' => $individual->id,
        ]);

        $participant = Participant::create([
            'organization_id' => null,
            'name' => 'Freelance Client',
            'email' => 'client@example.com',
        ]);

        $training->participants()->attach($participant->id, [
            'attendance_status' => 'registered',
            'certificate_status' => 'pending',
        ]);

        $this->assertTrue(
            Participant::query()->visibleTo($individual)->whereKey($participant->id)->exists()
        );

        $this->assertFalse(
            Participant::query()->visibleTo($otherIndividual)->whereKey($participant->id)->exists()
        );
    }
}
