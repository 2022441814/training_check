<?php

namespace App\Support;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Organization boundary shared by the web screens and the REST API.
 *
 * A super administrator may file a record under any organization. Staff
 * accounts are pinned to their own organization. An account without an
 * organization keeps a personal workspace: its records are stored with a
 * NULL organization and are scoped by ownership instead.
 */
class OrganizationScope
{
    /**
     * Organizations a user may assign a training to.
     *
     * @return Collection<int, Organization>
     */
    public static function options(User $user): Collection
    {
        if ($user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            return Organization::query()->orderBy('name')->get();
        }

        if ($user->organization_id === null) {
            return new Collection();
        }

        return Organization::query()
            ->whereKey($user->organization_id)
            ->orderBy('name')
            ->get();
    }

    /**
     * The organization id a record must be stored under.
     */
    public static function resolve(User $user, ?int $requested): ?int
    {
        if ($user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            return $requested;
        }

        if ($user->organization_id === null) {
            return null;
        }

        return (int) $user->organization_id;
    }
}
