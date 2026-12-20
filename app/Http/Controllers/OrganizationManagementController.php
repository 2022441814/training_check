<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Support\RolePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Super administrator organization registry.
 *
 * Organizations (tenants) previously existed only through the seeder, so a
 * fresh install had nothing to choose in the "Add User" form. This controller
 * lets the super administrator register, rename and retire them.
 *
 * Deleting an organization is guarded: users.organization_id,
 * trainings.organization_id and participants.organization_id are all
 * nullOnDelete, so letting the delete through would silently turn a tenant's
 * staff into personal-workspace accounts and strand their records outside any
 * tenant. The delete is refused while anything still belongs to it.
 */
class OrganizationManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeManagement($request);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $organizations = Organization::query()
            ->withCount(['users', 'trainings', 'participants'])
            ->when(
                filled($filters['q'] ?? null),
                function ($query) use ($filters) {
                    $term = '%' . $filters['q'] . '%';

                    $query->where(function ($inner) use ($term) {
                        $inner->where('name', 'like', $term)
                            ->orWhere('registration_no', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
                }
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('organizations.index', [
            'organizations' => $organizations,
            'filters' => $filters,
            'totals' => [
                'organizations' => Organization::count(),
                'users' => \App\Models\User::withTrashed()->whereNotNull('organization_id')->count(),
                'trainings' => \App\Models\Training::whereNotNull('organization_id')->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeManagement($request);

        return view('organizations.create', [
            'organization' => new Organization(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);

        $data = $this->validated($request);

        $organization = Organization::create($data + [
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('organizations.index')
            ->with('status', "{$organization->name} is registered. "
                . 'You can now assign users and trainings to it.');
    }

    public function edit(Request $request, Organization $organization): View
    {
        $this->authorizeManagement($request);

        return view('organizations.edit', [
            'organization' => $organization,
            'counts' => $this->usageCounts($organization),
        ]);
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        $this->authorizeManagement($request);

        $organization->update($this->validated($request, $organization));

        return redirect()
            ->route('organizations.index')
            ->with('status', "{$organization->name} was updated.");
    }

    public function destroy(Request $request, Organization $organization): RedirectResponse
    {
        $this->authorizeManagement($request);

        $counts = $this->usageCounts($organization);

        if ($counts['users'] > 0 || $counts['trainings'] > 0 || $counts['participants'] > 0) {
            $parts = [];

            if ($counts['users'] > 0) {
                $parts[] = $counts['users'] . ' ' . str('user account')->plural($counts['users']);
            }

            if ($counts['trainings'] > 0) {
                $parts[] = $counts['trainings'] . ' ' . str('training')->plural($counts['trainings']);
            }

            if ($counts['participants'] > 0) {
                $parts[] = $counts['participants'] . ' ' . str('participant')->plural($counts['participants']);
            }

            return back()->with(
                'error',
                "{$organization->name} still has " . implode(', ', $parts)
                . '. Move or remove those records first; deleting the organization '
                . 'would strip them of their tenant.'
            );
        }

        $name = $organization->name;

        $organization->delete();

        return redirect()
            ->route('organizations.index')
            ->with('status', "{$name} was removed.");
    }

    /**
     * How much still depends on this organization.
     *
     * Removed (soft deleted) accounts are counted too: their rows still carry
     * organization_id, so a restore must land them back in a real tenant.
     *
     * @return array{users: int, trainings: int, participants: int}
     */
    private function usageCounts(Organization $organization): array
    {
        return [
            'users' => $organization->users()->withTrashed()->count(),
            'trainings' => $organization->trainings()->count(),
            'participants' => $organization->participants()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Organization $organization = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('organizations', 'name')->ignore($organization?->getKey()),
            ],
            'registration_no' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('organizations', 'registration_no')->ignore($organization?->getKey()),
            ],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'name.unique' => 'An organization with this name already exists.',
            'registration_no.unique' => 'This registration number is already registered to another organization.',
        ]);
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(
            $request->user()?->can(RolePermissions::ORGANIZATIONS_MANAGE),
            403,
            'Only a super administrator can manage organizations.'
        );
    }
}
