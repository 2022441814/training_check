<?php

namespace App\Policies;

use App\Models\Training;
use App\Models\User;
use App\Support\RolePermissions;

/**
 * Record-level authorization for training records.
 *
 * Viewing follows the organization boundary; changing a record also
 * requires the management capability for the role.
 */
class TrainingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Training $training): bool
    {
        if ($user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            return true;
        }

        if ($user->isUser()) {
            return $training->participants()
                ->where('participants.user_id', $user->getKey())
                ->exists();
        }

        return $this->withinScope($user, $training);
    }

    public function create(User $user): bool
    {
        return $user->can(RolePermissions::TRAININGS_MANAGE);
    }

    public function update(User $user, Training $training): bool
    {
        return $user->can(RolePermissions::TRAININGS_MANAGE)
            && $this->withinScope($user, $training);
    }

    public function delete(User $user, Training $training): bool
    {
        return $this->update($user, $training);
    }

    /**
     * An organization account reaches its own organization's records; an
     * individual account (no organization) reaches the records it created
     * itself. An individual never reaches somebody else's personal records,
     * and never reaches organization records either.
     */
    protected function withinScope(User $user, Training $training): bool
    {
        if ($user->organization_id === null) {
            return $training->organization_id === null
                && $training->created_by !== null
                && (int) $training->created_by === (int) $user->getKey();
        }

        return $training->organization_id !== null
            && (int) $training->organization_id === (int) $user->organization_id;
    }
}
