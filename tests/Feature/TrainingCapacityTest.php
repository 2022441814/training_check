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
 * Seat limits: a training may cap how many people hold a place, the
 * catalogue has to say how many places are left, and a full room must
 * refuse a new reservation without breaking the rest of the flow.
 */
class TrainingCapacityTest extends TestCase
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

    /**
     * Put a person on the training without going through the web form.
     */
    private function attachParticipant(
        Training $training,
        ?Organization $organization = null,
        string $attendance = 'registered'
    ): Participant {
        $participant = Participant::create([
            'organization_id' => $organization?->id ?? $training->organization_id,
            'name' => 'Existing Person',
            'email' => 'existing-' . uniqid() . '@example.com',
        ]);

        $training->participants()->attach($participant->id, [
            'attendance_status' => $attendance,
            'certificate_status' => 'pending',
        ]);

        return $participant;
    }

    public function test_training_without_capacity_accepts_unlimited_enrolments(): void
    {
        $organization = $this->makeOrganization();
        $training = $this->makeTraining(['organization_id' => $organization->id]);

        $this->assertNull($training->capacity);
        $this->assertFalse($training->hasCapacityLimit());
        $this->assertNull($training->remainingPlaces());
        $this->assertFalse($training->isFull());
        $this->assertSame('Unlimited places', $training->seatSummary());

        foreach (range(1, 3) as $ignored) {
            $user = $this->makeUser(['organization_id' => $organization->id]);

            $this->actingAs($user)
                ->post(route('trainings.enrol', $training))
                ->assertRedirect(route('trainings.show', $training))
                ->assertSessionHas('success');
        }

        $this->assertSame(3, $training->participants()->count());
        $this->assertFalse($training->fresh()->isFull());
    }

    public function test_catalogue_shows_how_many_places_are_left(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);

        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'title' => 'Limited Workshop',
            'capacity' => 3,
        ]);

        $this->attachParticipant($training, $organization);

        $this->actingAs($user)
            ->get(route('catalogue.index'))
            ->assertOk()
            ->assertSeeText('Limited Workshop')
            ->assertSeeText('2 of 3 places left')
            ->assertSeeText('Reserve my place');
    }

    public function test_full_training_stays_listed_but_cannot_be_reserved(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);

        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'title' => 'Sold Out Workshop',
            'capacity' => 1,
        ]);

        $this->attachParticipant($training, $organization);

        $response = $this->actingAs($user)->get(route('catalogue.index'));

        $response->assertOk();
        $response->assertSeeText('Sold Out Workshop');
        $response->assertSeeText('Fully booked');
        $response->assertSeeText('1 of 1 places taken');
        $response->assertDontSeeText('Reserve my place');

        $this->actingAs($user)
            ->post(route('trainings.enrol', $training))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, $training->participants()->count());
    }

    public function test_enrolment_is_refused_when_the_room_is_full(): void
    {
        $organization = $this->makeOrganization();
        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'capacity' => 2,
        ]);

        $this->attachParticipant($training, $organization);
        $this->attachParticipant($training, $organization);

        $user = $this->makeUser(['organization_id' => $organization->id]);

        $this->actingAs($user)
            ->post(route('trainings.enrol', $training))
            ->assertRedirect()
            ->assertSessionHas('error', function (string $message) {
                return str_contains($message, 'fully booked');
            });

        $this->assertSame(2, $training->participants()->count());
        $this->assertNull($training->participantFor($user));
    }

    public function test_last_place_goes_to_exactly_one_person(): void
    {
        $organization = $this->makeOrganization();
        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'capacity' => 1,
        ]);

        $first = $this->makeUser(['organization_id' => $organization->id]);
        $second = $this->makeUser(['organization_id' => $organization->id]);

        $this->actingAs($first)->post(route('trainings.enrol', $training));
        $this->actingAs($second)
            ->post(route('trainings.enrol', $training))
            ->assertSessionHas('error');

        $this->assertSame(1, $training->participants()->count());
        $this->assertNotNull($training->participantFor($first));
        $this->assertNull($training->participantFor($second));
    }

    public function test_cancelling_a_place_opens_it_for_someone_else(): void
    {
        $organization = $this->makeOrganization();
        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'capacity' => 1,
        ]);

        $first = $this->makeUser(['organization_id' => $organization->id]);
        $second = $this->makeUser(['organization_id' => $organization->id]);

        $this->actingAs($first)->post(route('trainings.enrol', $training));
        $this->actingAs($second)->post(route('trainings.enrol', $training));

        $this->assertTrue($training->fresh()->isFull());

        $this->actingAs($first)
            ->delete(route('trainings.cancel-enrolment', $training))
            ->assertSessionHas('success');

        $this->assertFalse($training->fresh()->isFull());

        $this->actingAs($second)
            ->post(route('trainings.enrol', $training))
            ->assertRedirect(route('trainings.show', $training))
            ->assertSessionHas('success');

        $this->assertNotNull($training->participantFor($second));
    }

    public function test_enrolled_user_reposting_on_a_full_training_does_not_duplicate_or_fail(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);

        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'capacity' => 1,
        ]);

        $this->actingAs($user)->post(route('trainings.enrol', $training));

        $this->assertTrue($training->fresh()->isFull());

        $this->actingAs($user)
            ->post(route('trainings.enrol', $training))
            ->assertRedirect(route('trainings.show', $training));

        $this->assertSame(1, $training->participants()->count());
    }

    public function test_seat_summary_counts_registered_people(): void
    {
        $organization = $this->makeOrganization();
        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'capacity' => 2,
        ]);

        $this->assertSame(0, $training->enrolledCount());
        $this->assertSame('2 of 2 places left', $training->seatSummary());
        $this->assertSame(2, $training->remainingPlaces());

        $this->attachParticipant($training, $organization);

        $this->assertSame(1, $training->fresh()->enrolledCount());
        $this->assertFalse($training->fresh()->isFull());
        $this->assertSame('1 of 2 places left', $training->fresh()->seatSummary());

        $this->attachParticipant($training, $organization);

        $this->assertTrue($training->fresh()->isFull());
        $this->assertSame(0, $training->fresh()->remainingPlaces());
        $this->assertSame('Fully booked', $training->fresh()->seatSummary());
    }

    public function test_full_training_shows_the_seat_count_on_the_detail_page(): void
    {
        $organization = $this->makeOrganization();
        $user = $this->makeUser(['organization_id' => $organization->id]);

        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'capacity' => 1,
        ]);

        $this->actingAs($user)->post(route('trainings.enrol', $training));

        $this->actingAs($user)
            ->get(route('trainings.show', $training))
            ->assertOk()
            ->assertSeeText('Fully booked')
            ->assertSeeText('1 of 1');
    }

    public function test_coordinator_can_set_and_clear_the_capacity(): void
    {
        $organization = $this->makeOrganization();
        $coordinator = $this->makeStaff(['organization_id' => $organization->id]);

        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'capacity' => 5,
        ]);

        $this->actingAs($coordinator)
            ->put(route('trainings.update', $training), [
                'title' => $training->title,
                'training_date' => $training->training_date->toDateString(),
                'status' => 'planned',
                'open_for_enrolment' => '1',
                'capacity' => '24',
            ])
            ->assertRedirect(route('trainings.show', $training));

        $this->assertSame(24, $training->fresh()->capacity);

        // An empty field means the coordinator removed the seat limit.
        $this->actingAs($coordinator)
            ->put(route('trainings.update', $training), [
                'title' => $training->title,
                'training_date' => $training->training_date->toDateString(),
                'status' => 'planned',
                'open_for_enrolment' => '1',
                'capacity' => '',
            ])
            ->assertRedirect(route('trainings.show', $training));

        $this->assertNull($training->fresh()->capacity);
    }

    public function test_coordinator_can_create_a_training_with_a_capacity(): void
    {
        $organization = $this->makeOrganization();
        $coordinator = $this->makeStaff(['organization_id' => $organization->id]);

        $this->actingAs($coordinator)
            ->post(route('trainings.store'), [
                'title' => 'Fire Safety Briefing',
                'training_date' => now()->addWeeks(2)->toDateString(),
                'status' => 'planned',
                'open_for_enrolment' => '1',
                'capacity' => '18',
            ])
            ->assertSessionHasNoErrors();

        $training = Training::query()
            ->where('title', 'Fire Safety Briefing')
            ->firstOrFail();

        $this->assertSame(18, $training->capacity);
        $this->assertSame($organization->id, $training->organization_id);
    }

    public function test_capacity_cannot_be_lowered_below_the_registered_people(): void
    {
        $organization = $this->makeOrganization();
        $coordinator = $this->makeStaff(['organization_id' => $organization->id]);

        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'capacity' => 10,
        ]);

        $this->attachParticipant($training, $organization);
        $this->attachParticipant($training, $organization);

        $this->actingAs($coordinator)
            ->put(route('trainings.update', $training), [
                'title' => $training->title,
                'training_date' => $training->training_date->toDateString(),
                'status' => 'planned',
                'open_for_enrolment' => '1',
                'capacity' => '1',
            ])
            ->assertSessionHasErrors('capacity');

        $this->assertSame(10, $training->fresh()->capacity);
    }

    public function test_capacity_must_be_a_positive_number(): void
    {
        $organization = $this->makeOrganization();
        $coordinator = $this->makeStaff(['organization_id' => $organization->id]);

        $training = $this->makeTraining(['organization_id' => $organization->id]);

        foreach (['0', '-4', 'many'] as $invalid) {
            $this->actingAs($coordinator)
                ->put(route('trainings.update', $training), [
                    'title' => $training->title,
                    'training_date' => $training->training_date->toDateString(),
                    'status' => 'planned',
                    'open_for_enrolment' => '1',
                    'capacity' => $invalid,
                ])
                ->assertSessionHasErrors('capacity');
        }

        $this->assertNull($training->fresh()->capacity);
    }

    public function test_enrolment_still_checks_the_programme_not_only_the_seats(): void
    {
        $organization = $this->makeOrganization();

        $training = $this->makeTraining([
            'organization_id' => $organization->id,
            'capacity' => 5,
            'open_for_enrolment' => false,
        ]);

        $user = $this->makeUser(['organization_id' => $organization->id]);

        $this->actingAs($user)
            ->post(route('trainings.enrol', $training))
            ->assertForbidden();

        $this->assertSame(0, $training->participants()->count());
    }
}
