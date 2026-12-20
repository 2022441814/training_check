<?php

namespace Tests\Feature;

use App\Enums\UserRoles;
use App\Models\Organization;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Super administrator organization registry.
 *
 * Boundaries that matter:
 *  - only super_admin can register or change a tenant,
 *  - a tenant still holding users, trainings or participants cannot be deleted
 *    (the foreign keys are nullOnDelete, so a delete would silently orphan
 *    staff and records instead of failing),
 *  - a newly registered organization is immediately selectable for a user.
 */
class OrganizationManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => UserRoles::SUPER_ADMIN,
        ]);
    }

    private function makeOrganization(string $name = 'Alpha Training Centre'): Organization
    {
        return Organization::create([
            'name' => $name,
            'registration_no' => 'REG-' . substr(md5($name), 0, 6),
            'created_by' => $this->superAdmin->id,
        ]);
    }

    public function test_super_admin_sees_every_registered_organization_with_usage(): void
    {
        $alpha = $this->makeOrganization('Alpha Training Centre');
        $beta = $this->makeOrganization('Beta Training Centre');

        User::factory()->create([
            'role' => UserRoles::TRAINING_COORDINATOR,
            'organization_id' => $alpha->id,
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('organizations.index'))
            ->assertOk()
            ->assertSee('Alpha Training Centre')
            ->assertSee('Beta Training Centre')
            ->assertSee($alpha->registration_no)
            ->assertSee($beta->registration_no);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('organizations.index'))->assertRedirect(route('login'));
    }

    public function test_no_other_role_can_manage_organizations(): void
    {
        $organization = $this->makeOrganization();

        foreach ([
            UserRoles::ORGANIZATION_ADMIN,
            UserRoles::TRAINING_COORDINATOR,
            UserRoles::AUDITOR,
            UserRoles::USER,
        ] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'organization_id' => $role === UserRoles::AUDITOR ? null : $organization->id,
            ]);

            $this->actingAs($user)->get(route('organizations.index'))->assertForbidden();
            $this->actingAs($user)->get(route('organizations.create'))->assertForbidden();
            $this->actingAs($user)->post(route('organizations.store'), [
                'name' => 'Injected Tenant',
            ])->assertForbidden();
            $this->actingAs($user)->get(route('organizations.edit', $organization))->assertForbidden();
            $this->actingAs($user)->put(route('organizations.update', $organization), [
                'name' => 'Renamed by intruder',
            ])->assertForbidden();
            $this->actingAs($user)->delete(route('organizations.destroy', $organization))->assertForbidden();
        }

        $organization->refresh();

        $this->assertSame('Alpha Training Centre', $organization->name);
        $this->assertDatabaseMissing('organizations', ['name' => 'Injected Tenant']);
    }

    public function test_super_admin_can_register_an_organization(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('organizations.store'), [
            'name' => 'Southern Skills Academy',
            'registration_no' => 'SSA-2026-001',
            'email' => 'office@southern.test',
            'phone' => '+607-555-0100',
            'address' => 'Johor Bahru, Malaysia',
        ]);

        $response->assertRedirect(route('organizations.index'));

        $organization = Organization::where('name', 'Southern Skills Academy')->firstOrFail();

        $this->assertSame('SSA-2026-001', $organization->registration_no);
        $this->assertSame('office@southern.test', $organization->email);
        $this->assertSame($this->superAdmin->id, $organization->created_by);

        $this->actingAs($this->superAdmin)
            ->get(route('organizations.index'))
            ->assertSee('Southern Skills Academy');
    }

    public function test_optional_fields_may_be_left_empty(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('organizations.store'), ['name' => 'Bare Minimum Centre'])
            ->assertRedirect(route('organizations.index'));

        $organization = Organization::where('name', 'Bare Minimum Centre')->firstOrFail();

        $this->assertNull($organization->registration_no);
        $this->assertNull($organization->email);
        $this->assertNull($organization->phone);
        $this->assertNull($organization->address);
    }

    public function test_registration_validation(): void
    {
        $this->makeOrganization('Existing Centre');

        // Name is required.
        $this->actingAs($this->superAdmin)
            ->post(route('organizations.store'), ['name' => ''])
            ->assertSessionHasErrors('name');

        // Name must be unique.
        $this->actingAs($this->superAdmin)
            ->post(route('organizations.store'), ['name' => 'Existing Centre'])
            ->assertSessionHasErrors('name');

        // Registration number must be unique when given.
        $existingRegistration = Organization::first()->registration_no;

        $this->actingAs($this->superAdmin)
            ->post(route('organizations.store'), [
                'name' => 'Another Centre',
                'registration_no' => $existingRegistration,
            ])
            ->assertSessionHasErrors('registration_no');

        // Malformed e-mail and over-long fields.
        $this->actingAs($this->superAdmin)
            ->post(route('organizations.store'), [
                'name' => 'Bad Contact Centre',
                'email' => 'not-an-email',
                'phone' => str_repeat('9', 60),
            ])
            ->assertSessionHasErrors(['email', 'phone']);

        $this->assertSame(1, Organization::count());
    }

    public function test_super_admin_can_rename_an_organization(): void
    {
        $organization = $this->makeOrganization('Old Name Centre');

        $this->actingAs($this->superAdmin)
            ->put(route('organizations.update', $organization), [
                'name' => 'New Name Centre',
                'registration_no' => $organization->registration_no,
                'email' => 'hello@newname.test',
                'phone' => '',
                'address' => '',
            ])
            ->assertRedirect(route('organizations.index'));

        $organization->refresh();

        $this->assertSame('New Name Centre', $organization->name);
        $this->assertSame('hello@newname.test', $organization->email);
    }

    public function test_an_unused_organization_can_be_removed(): void
    {
        $organization = $this->makeOrganization('Temporary Centre');

        $this->actingAs($this->superAdmin)
            ->get(route('organizations.edit', $organization))
            ->assertOk()
            ->assertSee('Nothing depends on this organization yet');

        $this->actingAs($this->superAdmin)
            ->delete(route('organizations.destroy', $organization))
            ->assertRedirect(route('organizations.index'));

        $this->assertDatabaseMissing('organizations', ['id' => $organization->id]);
    }

    public function test_an_organization_with_users_cannot_be_removed(): void
    {
        $organization = $this->makeOrganization();

        $user = User::factory()->create([
            'role' => UserRoles::ORGANIZATION_ADMIN,
            'organization_id' => $organization->id,
        ]);

        $this->actingAs($this->superAdmin)
            ->delete(route('organizations.destroy', $organization))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('organizations', ['id' => $organization->id]);
        $this->assertSame($organization->id, $user->fresh()->organization_id);
    }

    public function test_a_removed_account_still_blocks_deletion(): void
    {
        $organization = $this->makeOrganization();

        $user = User::factory()->create([
            'role' => UserRoles::TRAINING_COORDINATOR,
            'organization_id' => $organization->id,
        ]);

        $user->delete();

        // Restoring the account must land it back in a real tenant.
        $this->actingAs($this->superAdmin)
            ->delete(route('organizations.destroy', $organization))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('organizations', ['id' => $organization->id]);
    }

    public function test_an_organization_with_trainings_cannot_be_removed(): void
    {
        $organization = $this->makeOrganization();

        $training = Training::create([
            'title' => 'Confined Space Entry',
            'organization_id' => $organization->id,
            'training_date' => now()->addWeek()->toDateString(),
            'status' => 'planned',
            'created_by' => $this->superAdmin->id,
        ]);

        $this->actingAs($this->superAdmin)
            ->delete(route('organizations.destroy', $organization))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('organizations', ['id' => $organization->id]);
        $this->assertSame($organization->id, $training->fresh()->organization_id);
    }

    public function test_deletion_is_allowed_once_the_records_move_elsewhere(): void
    {
        $source = $this->makeOrganization('Source Centre');
        $target = $this->makeOrganization('Target Centre');

        $user = User::factory()->create([
            'role' => UserRoles::TRAINING_COORDINATOR,
            'organization_id' => $source->id,
        ]);

        $user->update(['organization_id' => $target->id]);

        $this->actingAs($this->superAdmin)
            ->delete(route('organizations.destroy', $source))
            ->assertRedirect(route('organizations.index'));

        $this->assertDatabaseMissing('organizations', ['id' => $source->id]);
        $this->assertSame($target->id, $user->fresh()->organization_id);
    }

    public function test_a_new_organization_is_selectable_when_adding_a_user(): void
    {
        $this->actingAs($this->superAdmin)->post(route('organizations.store'), [
            'name' => 'Freshly Registered Centre',
        ]);

        $organization = Organization::where('name', 'Freshly Registered Centre')->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('Freshly Registered Centre');

        $this->actingAs($this->superAdmin)
            ->post(route('users.store'), [
                'name' => 'New Tenant Admin',
                'email' => 'tenant.admin@example.com',
                'role' => UserRoles::ORGANIZATION_ADMIN,
                'organization_id' => $organization->id,
                'password' => 'str0ng-pass',
                'password_confirmation' => 'str0ng-pass',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertSame(
            $organization->id,
            User::where('email', 'tenant.admin@example.com')->firstOrFail()->organization_id
        );
    }

    public function test_add_user_form_preselects_the_organization_from_the_query_string(): void
    {
        $organization = $this->makeOrganization('Preselected Centre');

        $html = $this->actingAs($this->superAdmin)
            ->get(route('users.create', ['organization_id' => $organization->id]))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<option[^>]*value="' . $organization->id . '"[^>]*\bselected\b/',
            $html
        );
    }

    public function test_add_user_form_warns_when_no_organization_exists(): void
    {
        $this->assertSame(0, Organization::count());

        $this->actingAs($this->superAdmin)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('No organizations registered yet')
            ->assertSee(route('organizations.create'));
    }

    public function test_registry_can_be_searched(): void
    {
        $this->makeOrganization('Northern Region Centre');
        $this->makeOrganization('Southern Region Centre');

        $this->actingAs($this->superAdmin)
            ->get(route('organizations.index', ['q' => 'Northern']))
            ->assertOk()
            ->assertSee('Northern Region Centre')
            ->assertDontSee('Southern Region Centre');
    }

    public function test_an_unknown_preselected_organization_is_ignored(): void
    {
        $this->makeOrganization('Real Centre');

        $html = $this->actingAs($this->superAdmin)
            ->get(route('users.create', ['organization_id' => 999999]))
            ->assertOk()
            ->getContent();

        // No organization option is marked as selected.
        $this->assertDoesNotMatchRegularExpression('/<option[^>]*value="\d+"[^>]*\bselected\b/', $html);
    }

    public function test_user_list_can_be_filtered_by_organization(): void
    {
        $alpha = $this->makeOrganization('Alpha Centre');
        $beta = $this->makeOrganization('Beta Centre');

        User::factory()->create([
            'name' => 'Alpha Person',
            'organization_id' => $alpha->id,
            'role' => UserRoles::TRAINING_COORDINATOR,
        ]);

        User::factory()->create([
            'name' => 'Beta Person',
            'organization_id' => $beta->id,
            'role' => UserRoles::TRAINING_COORDINATOR,
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('users.index', ['organization_id' => $alpha->id]))
            ->assertOk()
            ->assertSee('Alpha Person')
            ->assertDontSee('Beta Person');
    }
}
