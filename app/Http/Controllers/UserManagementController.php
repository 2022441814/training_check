<?php

namespace App\Http\Controllers;

use App\Enums\UserRoles;
use App\Models\Organization;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Super administrator user management: list every account on the platform,
 * add new ones, change role / organization, and remove accounts.
 *
 * Access is gated by the USERS_MANAGE permission, which only the super_admin
 * role holds. Every action re-checks it so the routes and the controller can
 * never drift apart.
 */
class UserManagementController extends Controller
{
    /**
     * Roles that only make sense inside an organization.
     *
     * organization_admin without an organization would silently lose its
     * whole scope, so it is rejected. training_coordinator and user may stay
     * organization-less: that is the personal workspace.
     */
    private const ORGANIZATION_REQUIRED_ROLES = [
        UserRoles::ORGANIZATION_ADMIN,
    ];

    public function index(Request $request): View
    {
        $this->authorizeManagement($request);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(UserRoles::all())],
            'organization_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['active', 'removed', 'all'])],
        ]);

        $status = $filters['status'] ?? 'active';

        $users = $this->filteredQuery($status)
            ->with('organization')
            ->when(
                filled($filters['q'] ?? null),
                function ($query) use ($filters) {
                    $term = '%' . $filters['q'] . '%';

                    $query->where(function ($inner) use ($term) {
                        $inner->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
                }
            )
            ->when(
                filled($filters['role'] ?? null),
                fn ($query) => $query->where('role', $filters['role'])
            )
            ->when(
                filled($filters['organization_id'] ?? null),
                fn ($query) => $query->where(
                    'organization_id',
                    $filters['organization_id']
                )
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'organizations' => Organization::orderBy('name')->get(['id', 'name']),
            'roles' => UserRoles::labels(),
            'status' => $status,
            'filters' => $filters,
            'counts' => [
                'active' => User::count(),
                'removed' => User::onlyTrashed()->count(),
                'all' => User::withTrashed()->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeManagement($request);

        /*
         * Arriving from the organization registry (/users/create?organization_id=3)
         * preselects that tenant so the administrator does not have to find it
         * again in the dropdown.
         */
        $preselected = (int) $request->query('organization_id', 0);

        return view('users.create', [
            'user' => new User([
                'role' => UserRoles::USER,
                'organization_id' => $preselected > 0
                    && Organization::whereKey($preselected)->exists()
                        ? $preselected
                        : null,
            ]),
            'roles' => UserRoles::labels(),
            'organizations' => Organization::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);

        $data = $this->validated($request);

        $user = User::create($data);

        return redirect()
            ->route('users.index')
            ->with('status', "{$user->name} can now sign in as "
                . UserRoles::label($user->role) . '.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeManagement($request);

        return view('users.edit', [
            'user' => $user,
            'roles' => UserRoles::labels(),
            'organizations' => Organization::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManagement($request);

        $data = $this->validated($request, $user);

        // An empty password field on the edit form means "leave it alone".
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        /*
         * Never let the platform lose its last super administrator: demoting
         * the only one would lock everybody out of user management.
         */
        if ($user->isSuperAdmin()
            && $data['role'] !== UserRoles::SUPER_ADMIN
            && $this->activeSuperAdminCount() <= 1
        ) {
            return back()
                ->withInput()
                ->with('error', 'This is the only active super administrator. '
                    . 'Promote another account before changing this role.');
        }

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('status', "{$user->name} was updated.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManagement($request);

        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot remove the account you are signed in with.');
        }

        if ($user->isSuperAdmin() && $this->activeSuperAdminCount() <= 1) {
            return back()->with('error', 'The last active super administrator cannot be removed.');
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('status', "{$user->name} was removed and can no longer sign in. "
                . 'Their training records and audit history are preserved.');
    }

    public function restore(Request $request, int $user): RedirectResponse
    {
        $this->authorizeManagement($request);

        $account = User::onlyTrashed()->findOrFail($user);

        $account->restore();

        return redirect()
            ->route('users.index', ['status' => 'all'])
            ->with('status', "{$account->name} was restored.");
    }

    /**
     * Active accounts, removed accounts, or both.
     */
    private function filteredQuery(string $status)
    {
        return match ($status) {
            'removed' => User::onlyTrashed(),
            'all' => User::withTrashed(),
            default => User::query(),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $passwordRules = $user
            ? ['nullable', 'confirmed', Password::defaults()]
            : ['required', 'confirmed', Password::defaults()];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->getKey()),
            ],

            'role' => ['required', Rule::in(UserRoles::all())],

            'organization_id' => [
                'nullable',
                'integer',
                'exists:organizations,id',
                Rule::requiredIf(
                    in_array($request->input('role'), self::ORGANIZATION_REQUIRED_ROLES, true)
                ),
            ],

            'password' => $passwordRules,
        ], [
            'organization_id.required' => 'An organization administrator must belong to an organization.',
            'email.unique' => 'This email already belongs to an account. If it was removed, restore it from the Removed tab instead of adding it again.',
        ]);

        return $data;
    }

    private function activeSuperAdminCount(): int
    {
        return User::query()
            ->where('role', UserRoles::SUPER_ADMIN)
            ->count();
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(
            $request->user()?->can(RolePermissions::USERS_MANAGE),
            403,
            'Only a super administrator can manage user accounts.'
        );
    }
}
