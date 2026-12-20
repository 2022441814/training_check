<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Participant;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    private function organization(string $name = 'API Org'): Organization
    {
        return Organization::create([
            'name' => $name,
            'registration_no' => 'API-' . strtoupper(substr(md5($name), 0, 6)),
        ]);
    }

    private function coordinator(?int $organizationId, string $password = 'correct-horse'): User
    {
        return User::create([
            'name' => 'API Coordinator',
            'email' => 'api-' . uniqid() . '@example.com',
            'password' => $password,
            'role' => User::ROLE_TRAINING_COORDINATOR,
            'organization_id' => $organizationId,
        ]);
    }

    private function learner(int $organizationId): User
    {
        return User::create([
            'name' => 'API Learner',
            'email' => 'learner-' . uniqid() . '@example.com',
            'password' => 'correct-horse',
            'role' => User::ROLE_USER,
            'organization_id' => $organizationId,
        ]);
    }

    private function training(array $attributes = []): Training
    {
        return Training::create(array_merge([
            'title' => 'API Training',
            'training_date' => now()->addWeek()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'status' => 'planned',
        ], $attributes));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'API Created Training',
            'training_date' => now()->addWeeks(2)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'status' => 'planned',
            'capacity' => 12,
        ], $overrides);
    }

    public function test_login_issues_a_bearer_token_that_authenticates(): void
    {
        $user = $this->coordinator(null);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'correct-horse',
            'device_name' => 'phpunit',
        ]);

        $login->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.workspace', 'personal');

        $token = $login->json('token');
        $this->assertIsString($token);
        $this->assertNotSame('', $token);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_login_rejects_a_bad_password(): void
    {
        $user = $this->coordinator(null);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/v1/trainings')->assertStatus(401);
    }

    public function test_individual_account_can_create_a_personal_training_over_the_api(): void
    {
        $individual = $this->coordinator(null);
        Sanctum::actingAs($individual);

        $this->postJson('/api/v1/trainings', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('data.title', 'API Created Training')
            ->assertJsonPath('data.organization', null)
            ->assertJsonPath('data.capacity', 12)
            ->assertJsonPath('data.enrolled_count', 0)
            ->assertJsonPath('data.created_by', $individual->id);

        $this->assertDatabaseHas('trainings', [
            'title' => 'API Created Training',
            'organization_id' => null,
            'created_by' => $individual->id,
        ]);

        $this->getJson('/api/v1/trainings')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_api_keeps_organizations_and_individuals_isolated(): void
    {
        $alpha = $this->organization('Alpha Sdn Bhd');
        $beta = $this->organization('Beta Sdn Bhd');

        $alphaCoordinator = $this->coordinator($alpha->id);
        $individual = $this->coordinator(null);

        $alphaTraining = $this->training([
            'title' => 'Alpha Induction',
            'organization_id' => $alpha->id,
        ]);

        $betaTraining = $this->training([
            'title' => 'Beta Drill',
            'organization_id' => $beta->id,
        ]);

        $personalTraining = $this->training([
            'title' => 'Freelance Workshop',
            'created_by' => $individual->id,
        ]);

        Sanctum::actingAs($alphaCoordinator);

        $this->getJson('/api/v1/trainings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Alpha Induction');

        $this->getJson('/api/v1/trainings/' . $betaTraining->id)->assertStatus(403);
        $this->getJson('/api/v1/trainings/' . $personalTraining->id)->assertStatus(403);

        Sanctum::actingAs($individual);

        $this->getJson('/api/v1/trainings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Freelance Workshop');

        $this->getJson('/api/v1/trainings/' . $alphaTraining->id)->assertStatus(403);
    }

    public function test_api_rejects_an_invalid_payload(): void
    {
        Sanctum::actingAs($this->coordinator(null));

        $this->postJson('/api/v1/trainings', $this->payload(['title' => '', 'capacity' => 0]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'capacity']);
    }

    public function test_api_refuses_a_capacity_below_the_registered_count(): void
    {
        $organization = $this->organization();
        $coordinator = $this->coordinator($organization->id);

        Sanctum::actingAs($coordinator);

        $training = $this->training([
            'organization_id' => $organization->id,
            'capacity' => 3,
            'created_by' => $coordinator->id,
        ]);

        foreach (['a', 'b'] as $name) {
            $participant = Participant::create([
                'name' => 'Person ' . strtoupper($name),
                'email' => $name . '@example.com',
            ]);

            $training->participants()->attach($participant->id);
        }

        $this->patchJson('/api/v1/trainings/' . $training->id, $this->payload([
            'title' => $training->title,
            'capacity' => 1,
        ]))->assertStatus(422)
            ->assertJsonValidationErrors('capacity');

        $this->assertSame(3, $training->fresh()->capacity);

        $this->patchJson('/api/v1/trainings/' . $training->id, $this->payload([
            'title' => 'Renamed',
            'capacity' => 2,
        ]))->assertOk()
            ->assertJsonPath('data.title', 'Renamed')
            ->assertJsonPath('data.capacity', 2);
    }

    public function test_api_self_enrolment_respects_the_seat_limit(): void
    {
        $organization = $this->organization();

        $training = $this->training([
            'organization_id' => $organization->id,
            'open_for_enrolment' => true,
            'capacity' => 1,
        ]);

        Sanctum::actingAs($this->learner($organization->id));

        $this->postJson('/api/v1/trainings/' . $training->id . '/enrolment')
            ->assertStatus(201);

        $this->assertDatabaseCount('training_participant', 1);

        Sanctum::actingAs($this->learner($organization->id));

        $this->postJson('/api/v1/trainings/' . $training->id . '/enrolment')
            ->assertStatus(409)
            ->assertJsonPath('error', 'training_full');

        $this->assertDatabaseCount('training_participant', 1);
    }

    public function test_api_attachment_cannot_cross_the_tenant_boundary(): void
    {
        $alpha = $this->organization('Alpha');
        $beta = $this->organization('Beta');

        $coordinator = $this->coordinator($alpha->id);
        Sanctum::actingAs($coordinator);

        $training = $this->training([
            'organization_id' => $alpha->id,
            'created_by' => $coordinator->id,
        ]);

        $foreignParticipant = Participant::create([
            'name' => 'Beta Person',
            'organization_id' => $beta->id,
        ]);

        $this->postJson('/api/v1/trainings/' . $training->id . '/participants', [
            'participant_id' => $foreignParticipant->id,
        ])->assertStatus(403);
    }
}
