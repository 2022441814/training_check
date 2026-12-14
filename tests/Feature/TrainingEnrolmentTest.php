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
 * Self-service enrolment: a regular user browses the open catalogue of
 * their organization and reserves, or releases, their own place.
 */
class TrainingEnrolmentTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrganization(string $name = 'Alpha Sdn Bhd'): Organization
    {
        return Organization::create([
            'name' => $name,
            'registration_no' => 'REG-' . strtoupper(substr($name, 0, 4)),
        ]);
    }

    private function makeTraining(array $attributes = []): Training
    {
        return Training::create(array_merge([
            'title' => 'Manual Handling',
            'training_date' => now()->addWeek()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'status' => 'planned',
            'open_for_enrolment' => true,
        ], $attributes));
    }

    private function makeUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Learner',
            'email' => 'learner-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => UserRoles::USER,
        ], $attributes));
    }

    private function makeStaff(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Coordinator',
            'email' => 'coordinator-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => UserRoles::TRAINING_COORDINATOR,
        ], $attributes));
    }

    public function test_catalogue_lists_only_trainings_open_to_the_user(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);

        $open = $this->makeTraining([
            'organization_id' => $organization->id,
            'title' => 'Open Session',
        ]);

        $this->makeTraining([
            'organization_id' => $organization->id,
            'title' => 'Closed Session',
            'open_for_enrolment' => false,
        ]);

        $this->makeTraining([
            'organization_id' => $organization->id,
            'title' => 'Past Session',
            'training_date' => now()->subWeek()->toDateString(),
        ]);

        $this->makeTraining([
            'organization_id' => $organization->id,
            'title' => 'Completed Session',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)->get(route('catalogue.index'));

        $response->assertOk();
        $response->assertSeeText($open->title);
        $response->assertDontSeeText('Closed Session');
        $response->assertDontSeeText('Past Session');
        $response->assertDontSeeText('Completed Session');
    }

    public function test_catalogue_hides_another_organizations_training(): void
    {
        $own = $this->makeOrganization();
        $other = $this->makeOrganization('Beta Holdings');

        $user = $this->makeUser(['organization_id' => $own->id]);

        $this->makeTraining([
            'organization_id' => $other->id,
            'title' => 'Foreign Session',
        ]);

        $this->actingAs($user)
            ->get(route('catalogue.index'))
            ->assertOk()
            ->assertDontSeeText('Foreign Session');
    }

    public function test_user_without_organization_only_sees_shared_programmes(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => null]);

        $this->makeTraining([
            'organization_id' => $organization->id,
            'title' => 'Tenant Session',
        ]);

        $this->makeTraining([
            'organization_id' => null,
            'title' => 'Shared Session',
        ]);

        $this->actingAs($user)
            ->get(route('catalogue.index'))
            ->assertOk()
            ->assertSeeText('Shared Session')
            ->assertDontSeeText('Tenant Session');
    }

    public function test_user_can_enrol_themselves(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);
        $training = $this->makeTraining(['organization_id' => $organization->id]);

        $response = $this->actingAs($user)
            ->post(route('trainings.enrol', $training));

        $response->assertRedirect(route('trainings.show', $training));
        $response->assertSessionHas('success');

        $participant = Participant::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->assertSame($user->email, $participant->email);
        $this->assertSame($organization->id, $participant->organization_id);

        $this->assertDatabaseHas('training_participant', [
            'training_id' => $training->id,
            'participant_id' => $participant->id,
            'attendance_status' => 'registered',
            'certificate_status' => 'pending',
        ]);

        // The new enrolment makes the detail page reachable.
        $this->actingAs($user)
            ->get(route('trainings.show', $training))
            ->assertOk();
    }

    public function test_repeated_enrolment_does_not_duplicate_the_place(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);
        $training = $this->makeTraining(['organization_id' => $organization->id]);

        $this->actingAs($user)->post(route('trainings.enrol', $training));
        $this->actingAs($user)->post(route('trainings.enrol', $training));

        $this->assertSame(1, Participant::query()->where('user_id', $user->id)->count());
        $this->assertSame(1, $training->participants()->count());
    }

    public function test_enrolment_claims_an_unlinked_record_with_the_same_email(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser([
            'organization_id' => $organization->id,
            'email' => 'known@example.com',
        ]);

        $training = $this->makeTraining(['organization_id' => $organization->id]);

        $existing = Participant::create([
            'organization_id' => $organization->id,
            'name' => 'Known Person',
            'email' => 'known@example.com',
        ]);

        $this->actingAs($user)->post(route('trainings.enrol', $training));

        $this->assertSame(1, Participant::query()->count());
        $this->assertSame($user->id, $existing->fresh()->user_id);
        $this->assertDatabaseHas('training_participant', [
            'training_id' => $training->id,
            'participant_id' => $existing->id,
        ]);
    }

    public function test_user_cannot_enrol_in_a_closed_training(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);

        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'open_for_enrolment' => false,
        ]);

        $this->actingAs($user)
            ->post(route('trainings.enrol', $training))
            ->assertForbidden();

        $this->assertDatabaseCount('training_participant', 0);
    }

    public function test_user_cannot_enrol_in_a_past_training(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);

        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'training_date' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($user)
            ->post(route('trainings.enrol', $training))
            ->assertForbidden();
    }

    public function test_user_cannot_enrol_in_another_organizations_training(): void
    {
        $own = $this->makeOrganization();
        $other = $this->makeOrganization('Beta Holdings');

        $user = $this->makeUser(['organization_id' => $own->id]);
        $training = $this->makeTraining(['organization_id' => $other->id]);

        $this->actingAs($user)
            ->post(route('trainings.enrol', $training))
            ->assertForbidden();

        $this->assertDatabaseCount('training_participant', 0);
    }

    public function test_user_can_cancel_their_place_before_the_training_starts(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);
        $training = $this->makeTraining(['organization_id' => $organization->id]);

        $this->actingAs($user)->post(route('trainings.enrol', $training));

        $this->actingAs($user)
            ->delete(route('trainings.cancel-enrolment', $training))
            ->assertRedirect(route('catalogue.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('training_participant', 0);
    }

    public function test_user_cannot_cancel_once_attendance_was_recorded(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);
        $training = $this->makeTraining(['organization_id' => $organization->id]);

        $this->actingAs($user)->post(route('trainings.enrol', $training));

        $participant = Participant::query()->where('user_id', $user->id)->firstOrFail();

        $training->participants()->updateExistingPivot($participant->id, [
            'attendance_status' => 'present',
        ]);

        $this->actingAs($user)
            ->delete(route('trainings.cancel-enrolment', $training))
            ->assertRedirect(route('catalogue.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('training_participant', [
            'training_id' => $training->id,
            'participant_id' => $participant->id,
            'attendance_status' => 'present',
        ]);
    }

    public function test_staff_cannot_use_the_self_service_enrolment(): void
    {
        $organization = $this->makeOrganization();
        $coordinator = $this->makeStaff(['organization_id' => $organization->id]);
        $training = $this->makeTraining(['organization_id' => $organization->id]);

        $this->actingAs($coordinator)
            ->get(route('catalogue.index'))
            ->assertForbidden();

        $this->actingAs($coordinator)
            ->post(route('trainings.enrol', $training))
            ->assertForbidden();
    }

    public function test_coordinator_can_close_registration_on_a_training(): void
    {
        $organization = $this->makeOrganization();
        $coordinator = $this->makeStaff(['organization_id' => $organization->id]);
        $training = $this->makeTraining(['organization_id' => $organization->id]);

        $this->assertTrue($training->open_for_enrolment);

        $this->actingAs($coordinator)
            ->put(route('trainings.update', $training), [
                'title' => $training->title,
                'training_date' => $training->training_date->toDateString(),
                'status' => 'planned',
                // "open_for_enrolment" omitted: the unchecked box means closed.
            ])
            ->assertRedirect(route('trainings.show', $training));

        $this->assertFalse($training->fresh()->open_for_enrolment);
    }
}
