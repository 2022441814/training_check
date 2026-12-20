<?php

namespace Tests\Feature;

use App\Enums\UserRoles;
use App\Models\Organization;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Super administrator user management.
 *
 * The important boundaries are:
 *  - only super_admin can reach any of it,
 *  - a created account can actually sign in,
 *  - removal is soft (records and audit history survive),
 *  - an administrator cannot lock themselves out.
 */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private Organization $organizationA;

    private Organization $organizationB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => UserRoles::SUPER_ADMIN,
        ]);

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
    }

    public function test_super_admin_sees_every_account_across_organizations(): void
    {
        $alphaUser = User::factory()->create([
            'name' => 'Alpha Coordinator',
            'role' => UserRoles::TRAINING_COORDINATOR,
            'organization_id' => $this->organizationA->id,
        ]);

        $betaUser = User::factory()->create([
            'name' => 'Beta Auditor',
            'role' => UserRoles::AUDITOR,
            'organization_id' => $this->organizationB->id,
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Alpha Coordinator')
            ->assertSee('Beta Auditor')
            ->assertSee('Alpha Training Centre')
            ->assertSee('Beta Training Centre')
            ->assertSee($alphaUser->email)
            ->assertSee($betaUser->email);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function test_no_other_role_can_open_user_management(): void
    {
        $roles = [
            UserRoles::ORGANIZATION_ADMIN,
            UserRoles::TRAINING_COORDINATOR,
            UserRoles::AUDITOR,
            UserRoles::USER,
        ];

        foreach ($roles as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'organization_id' => $this->organizationA->id,
            ]);

            $this->actingAs($user)
                ->get(route('users.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('users.create'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('users.store'), $this->payload())
                ->assertForbidden();

            $target = User::factory()->create([
                'role' => UserRoles::USER,
                'organization_id' => $this->organizationA->id,
            ]);

            $this->actingAs($user)
                ->get(route('users.edit', $target))
                ->assertForbidden();

            $this->actingAs($user)
                ->put(route('users.update', $target), $this->payload([
                    'email' => $target->email,
                ]))
                ->assertForbidden();

            $this->actingAs($user)
                ->delete(route('users.destroy', $target))
                ->assertForbidden();

            $this->assertNotSoftDeleted($target);
        }
    }

    public function test_super_admin_can_add_a_user_who_can_sign_in(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('users.store'), $this->payload([
                'name' => 'New Coordinator',
                'email' => 'new.coordinator@example.com',
                'role' => UserRoles::TRAINING_COORDINATOR,
                'organization_id' => $this->organizationB->id,
                'password' => 'str0ng-pass',
                'password_confirmation' => 'str0ng-pass',
            ]));

        $response->assertRedirect(route('users.index'));

        $user = User::where('email', 'new.coordinator@example.com')->firstOrFail();

        $this->assertSame('New Coordinator', $user->name);
        $this->assertSame(UserRoles::TRAINING_COORDINATOR, $user->role);
        $this->assertSame($this->organizationB->id, $user->organization_id);

        // Stored as a hash, and the plain password actually works.
        $this->assertNotSame('str0ng-pass', $user->password);
        $this->assertTrue(Hash::check('str0ng-pass', $user->password));
        $this->assertTrue(Auth::attempt([
            'email' => 'new.coordinator@example.com',
            'password' => 'str0ng-pass',
        ]));
    }

    public function test_created_user_can_reach_the_dashboard(): void
    {
        $this->actingAs($this->superAdmin)->post(route('users.store'), $this->payload([
            'email' => 'fresh.auditor@example.com',
            'role' => UserRoles::AUDITOR,
            'organization_id' => null,
            'password' => 'str0ng-pass',
            'password_confirmation' => 'str0ng-pass',
        ]));

        $user = User::where('email', 'fresh.auditor@example.com')->firstOrFail();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        // Cross-organization read access comes from the role, not the account.
        $this->assertTrue($user->can('records.view-all'));
        $this->assertFalse($user->can('users.manage'));
    }

    public function test_add_user_validation(): void
    {
        $existing = User::factory()->create(['email' => 'taken@example.com']);

        // Duplicate email.
        $this->actingAs($this->superAdmin)
            ->post(route('users.store'), $this->payload([
                'email' => 'taken@example.com',
            ]))
            ->assertSessionHasErrors('email');

        // Unknown role.
        $this->actingAs($this->superAdmin)
            ->post(route('users.store'), $this->payload([
                'role' => 'root',
            ]))
            ->assertSessionHasErrors('role');

        // Short password / mismatched confirmation.
        $this->actingAs($this->superAdmin)
            ->post(route('users.store'), $this->payload([
                'password' => 'short',
                'password_confirmation' => 'short',
            ]))
            ->assertSessionHasErrors('password');

        $this->actingAs($this->superAdmin)
            ->post(route('users.store'), $this->payload([
                'password' => 'str0ng-pass',
                'password_confirmation' => 'different-pass',
            ]))
            ->assertSessionHasErrors('password');

        // Organization admin without an organization.
        $this->actingAs($this->superAdmin)
            ->post(route('users.store'), $this->payload([
                'role' => UserRoles::ORGANIZATION_ADMIN,
                'organization_id' => null,
            ]))
            ->assertSessionHasErrors('organization_id');

        // Nothing was created by any of the rejected requests.
        $this->assertSame(2, User::count());
        $this->assertNotSoftDeleted($existing);
    }

    public function test_super_admin_can_change_role_and_organization_without_touching_the_password(): void
    {
        $user = User::factory()->create([
            'role' => UserRoles::USER,
            'organization_id' => $this->organizationA->id,
        ]);

        $originalHash = $user->password;

        $this->actingAs($this->superAdmin)
            ->put(route('users.update', $user), $this->payload([
                'name' => 'Promoted Person',
                'email' => $user->email,
                'role' => UserRoles::ORGANIZATION_ADMIN,
                'organization_id' => $this->organizationB->id,
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertRedirect(route('users.index'));

        $user->refresh();

        $this->assertSame('Promoted Person', $user->name);
        $this->assertSame(UserRoles::ORGANIZATION_ADMIN, $user->role);
        $this->assertSame($this->organizationB->id, $user->organization_id);
        $this->assertSame($originalHash, $user->password);
    }

    public function test_super_admin_can_reset_a_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->superAdmin)
            ->put(route('users.update', $user), $this->payload([
                'email' => $user->email,
                'password' => 'brand-new-pass',
                'password_confirmation' => 'brand-new-pass',
            ]))
            ->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_removing_a_user_keeps_their_records_and_blocks_sign_in(): void
    {
        $user = User::factory()->create([
            'name' => 'Departing Coordinator',
            'email' => 'leaving@example.com',
            'password' => 'password123',
            'role' => UserRoles::TRAINING_COORDINATOR,
            'organization_id' => $this->organizationA->id,
        ]);

        $training = Training::create([
            'title' => 'Working at Height',
            'organization_id' => $this->organizationA->id,
            'training_date' => now()->addWeek()->toDateString(),
            'status' => 'planned',
            'created_by' => $user->id,
        ]);

        $this->actingAs($this->superAdmin)
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));

        $this->assertSoftDeleted($user);

        // The account is gone from the list and cannot sign in.
        $this->actingAs($this->superAdmin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('leaving@example.com');

        $this->assertTrue(User::where('email', 'leaving@example.com')->doesntExist());
        $this->assertFalse(Auth::attempt([
            'email' => 'leaving@example.com',
            'password' => 'password123',
        ]));

        // The record they created is untouched and still points at them.
        $this->assertDatabaseHas('trainings', [
            'id' => $training->id,
            'created_by' => $user->id,
        ]);
    }

    public function test_super_admin_can_restore_a_removed_user(): void
    {
        $user = User::factory()->create(['email' => 'returning@example.com']);

        $user->delete();

        $this->actingAs($this->superAdmin)
            ->get(route('users.index', ['status' => 'removed']))
            ->assertOk()
            ->assertSee('returning@example.com');

        $this->actingAs($this->superAdmin)
            ->post(route('users.restore', $user->id))
            ->assertRedirect(route('users.index', ['status' => 'all']));

        $this->assertNotSoftDeleted($user);
        $this->assertSame(1, User::where('email', 'returning@example.com')->count());
    }

    public function test_super_admin_cannot_remove_their_own_account(): void
    {
        $this->actingAs($this->superAdmin)
            ->delete(route('users.destroy', $this->superAdmin))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($this->superAdmin);
    }

    public function test_the_only_super_admin_cannot_be_demoted(): void
    {
        $this->actingAs($this->superAdmin)
            ->put(route('users.update', $this->superAdmin), $this->payload([
                'name' => $this->superAdmin->name,
                'email' => $this->superAdmin->email,
                'role' => UserRoles::AUDITOR,
                'organization_id' => null,
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertSessionHas('error');

        $this->assertSame(
            UserRoles::SUPER_ADMIN,
            $this->superAdmin->fresh()->role
        );
    }

    public function test_list_can_be_filtered_by_role_and_search_term(): void
    {
        User::factory()->create([
            'name' => 'Searchable Person',
            'role' => UserRoles::AUDITOR,
            'organization_id' => null,
        ]);

        User::factory()->create([
            'name' => 'Other Person',
            'role' => UserRoles::USER,
            'organization_id' => $this->organizationA->id,
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('users.index', ['role' => UserRoles::AUDITOR]))
            ->assertOk()
            ->assertSee('Searchable Person')
            ->assertDontSee('Other Person');

        $this->actingAs($this->superAdmin)
            ->get(route('users.index', ['q' => 'Searchable']))
            ->assertOk()
            ->assertSee('Searchable Person')
            ->assertDontSee('Other Person');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Person',
            'email' => 'test.person@example.com',
            'role' => UserRoles::USER,
            'organization_id' => $this->organizationA->id,
            'password' => 'str0ng-pass',
            'password_confirmation' => 'str0ng-pass',
        ], $overrides);
    }
}
