<?php

namespace Tests\Feature;

use App\Enums\UserRoles;
use App\Models\ExternalLink;
use App\Models\Organization;
use App\Models\Training;
use App\Models\User;
use App\Services\LinkArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LinkHealthListTest extends TestCase
{
    use RefreshDatabase;

    private User $coordinator;

    private Training $training;

    private ExternalLink $link;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        Http::fake([
            'https://example.test/*' => Http::response('<html>Certificate</html>', 200, [
                'Content-Type' => 'text/html',
            ]),
        ]);

        $this->coordinator = User::factory()->create([
            'role' => UserRoles::TRAINING_COORDINATOR,
        ]);

        $organization = Organization::create([
            'name' => 'Demo Organization',
            'created_by' => $this->coordinator->id,
        ]);

        $this->coordinator
            ->forceFill(['organization_id' => $organization->id])
            ->save();

        $this->training = Training::create([
            'organization_id' => $organization->id,
            'title' => 'Security Awareness Training',
            'description' => 'Baseline awareness content.',
            'training_date' => now()->toDateString(),
            'status' => 'completed',
            'department' => 'Information Technology',
            'created_by' => $this->coordinator->id,
        ]);

        $this->link = ExternalLink::create([
            'training_id' => $this->training->id,
            'title' => 'Completion certificate',
            'url' => 'https://example.test/certificate',
            'link_type' => 'Other',
            'status' => 'expired_archived',
        ]);

        app(LinkArchiveService::class)->archive($this->link, $this->coordinator, 'manual');
    }

    public function test_the_list_shows_snapshot_and_actions_for_each_link(): void
    {
        $archive = $this->link->archives()->firstOrFail();

        $this->actingAs($this->coordinator)
            ->get(route('link-health.index'))
            ->assertOk()
            ->assertSee('Completion certificate')
            ->assertSee('Security Awareness Training')
            ->assertSee('Snapshot')
            ->assertSee('Actions')
            ->assertSee('History')
            ->assertSee('Check now')
            ->assertSee(route('link-health.history', $this->link), false)
            ->assertSee(route('link-health.check', $this->link), false)
            ->assertSee(route('archives.show', $archive), false)
            ->assertSee('Open source');
    }

    public function test_read_only_auditors_see_the_list_without_the_check_action(): void
    {
        $auditor = User::factory()->create(['role' => UserRoles::AUDITOR]);

        $this->actingAs($auditor)
            ->get(route('link-health.index'))
            ->assertOk()
            ->assertSee('Completion certificate')
            ->assertSee('History')
            ->assertDontSee('Check now')
            ->assertDontSee(route('link-health.check', $this->link), false);
    }

    public function test_the_add_button_is_offered_to_users_who_may_manage_links(): void
    {
        $this->actingAs($this->coordinator)
            ->get(route('link-health.index'))
            ->assertOk()
            ->assertSee('Add monitored link')
            ->assertSee(route('link-health.create'), false);
    }

    public function test_the_add_button_is_hidden_from_read_only_auditors(): void
    {
        $auditor = User::factory()->create(['role' => UserRoles::AUDITOR]);

        $this->actingAs($auditor)
            ->get(route('link-health.index'))
            ->assertOk()
            ->assertDontSee('Add monitored link');
    }

    public function test_the_create_form_lists_only_manageable_trainings(): void
    {
        $otherOrganization = Organization::create([
            'name' => 'Other Organization',
            'created_by' => $this->coordinator->id,
        ]);

        $foreign = Training::create([
            'organization_id' => $otherOrganization->id,
            'title' => 'Foreign Training',
            'description' => 'Not mine.',
            'training_date' => now()->toDateString(),
            'status' => 'completed',
            'department' => 'Finance',
            'created_by' => $this->coordinator->id,
        ]);

        $this->actingAs($this->coordinator)
            ->get(route('link-health.create'))
            ->assertOk()
            ->assertSee('Security Awareness Training')
            ->assertDontSee('Foreign Training')
            ->assertSee(route('link-health.store'), false);

        $this->assertNotNull($foreign);
    }

    public function test_adding_a_link_from_the_link_health_page_snapshots_and_checks_it(): void
    {
        $response = $this->actingAs($this->coordinator)->post(route('link-health.store'), [
            'training_id' => $this->training->id,
            'title' => 'Course materials',
            'url' => 'https://example.test/materials',
            'link_type' => 'Website',
        ]);

        $response->assertRedirect(route('link-health.index'));
        $response->assertSessionHas('success');

        $link = ExternalLink::query()->where('url', 'https://example.test/materials')->firstOrFail();

        $this->assertSame($this->training->id, $link->training_id);
        $this->assertSame($this->coordinator->id, $link->created_by);
        $this->assertSame('active', $link->status);
        $this->assertNotNull($link->last_checked_at);
        $this->assertSame(1, $link->checks()->count());
        $this->assertSame(1, $link->archives()->count());

        $this->actingAs($this->coordinator)
            ->get(route('link-health.index'))
            ->assertOk()
            ->assertSee('Course materials')
            ->assertSee('Course materials', false);
    }

    public function test_adding_a_link_requires_valid_input(): void
    {
        $this->actingAs($this->coordinator)
            ->post(route('link-health.store'), [
                'training_id' => $this->training->id,
                'title' => '',
                'url' => 'not-a-url',
                'link_type' => 'Website',
            ])
            ->assertSessionHasErrors(['title', 'url']);

        $this->assertSame(0, ExternalLink::query()->where('title', '')->count());
    }

    public function test_a_link_cannot_be_added_to_a_training_outside_the_users_scope(): void
    {
        $otherOrganization = Organization::create([
            'name' => 'Other Organization',
            'created_by' => $this->coordinator->id,
        ]);

        $foreign = Training::create([
            'organization_id' => $otherOrganization->id,
            'title' => 'Foreign Training',
            'description' => 'Not mine.',
            'training_date' => now()->toDateString(),
            'status' => 'completed',
            'department' => 'Finance',
            'created_by' => $this->coordinator->id,
        ]);

        $this->actingAs($this->coordinator)
            ->post(route('link-health.store'), [
                'training_id' => $foreign->id,
                'title' => 'Leaked link',
                'url' => 'https://example.test/leak',
                'link_type' => 'Website',
            ])
            ->assertNotFound();

        $this->assertSame(0, ExternalLink::query()->where('title', 'Leaked link')->count());
    }

    public function test_auditors_cannot_open_the_create_form(): void
    {
        $auditor = User::factory()->create(['role' => UserRoles::AUDITOR]);

        $this->actingAs($auditor)
            ->get(route('link-health.create'))
            ->assertForbidden();
    }

    public function test_the_training_page_form_still_records_a_link(): void
    {
        $this->actingAs($this->coordinator)
            ->post(route('trainings.external-links.store', $this->training), [
                'title' => 'Attendance sheet',
                'url' => 'https://example.test/attendance',
                'link_type' => 'Google Drive',
            ])
            ->assertRedirect(route('trainings.show', $this->training))
            ->assertSessionHas('success');

        $link = ExternalLink::query()->where('title', 'Attendance sheet')->firstOrFail();

        $this->assertSame('active', $link->status);
        $this->assertSame(1, $link->checks()->count());
    }

    public function test_a_link_without_a_snapshot_is_flagged_as_none(): void
    {
        $bare = ExternalLink::create([
            'training_id' => $this->training->id,
            'title' => 'Unarchived resource',
            'url' => 'https://example.test/missing',
            'link_type' => 'Other',
            'status' => 'broken',
        ]);

        $this->actingAs($this->coordinator)
            ->get(route('link-health.index'))
            ->assertOk()
            ->assertSee('Unarchived resource')
            ->assertSee('None')
            ->assertSee('Check now')
            ->assertSee(route('link-health.history', $bare), false);
    }
}
