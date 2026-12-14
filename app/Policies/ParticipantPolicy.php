<?php

namespace App\Policies;

use App\Models\Participant;
use App\Models\User;
use App\Support\RolePermissions;

class ParticipantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(RolePermissions::PARTICIPANTS_VIEW);
    }

    public function view(User $user, Participant $participant): bool
    {
        if ($user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            return true;
        }

        if ($user->isUser()) {
            return (int) $participant->user_id === (int) $user->getKey();
        }

        return $this->sameOrganization($user, $participant);
    }

    public function create(User $user): bool
    {
        return $user->can(RolePermissions::PARTICIPANTS_MANAGE);
    }

    public function update(User $user, Participant $participant): bool
    {
        return $user->can(RolePermissions::PARTICIPANTS_MANAGE)
            && $this->sameOrganization($user, $participant);
    }

    public function delete(User $user, Participant $participant): bool
    {
        return $this->update($user, $participant);
    }

    protected function sameOrganization(User $user, Participant $participant): bool
    {
        /*
         * Individual workspace: the account reaches the participant
         * records it created itself, and the records attached to its own
         * personal trainings.
         */
        if ($user->organization_id === null) {
            if ((int) $participant->created_by === (int) $user->getKey()) {
                return true;
            }

            return $participant->trainings()
                ->where('trainings.created_by', $user->getKey())
                ->exists();
        }

        if ((int) $participant->organization_id === (int) $user->organization_id) {
            return true;
        }

        // Records created before organization_id was introduced fall back
        // to the organization of any training the participant belongs to.
        return $participant->trainings()
            ->where('trainings.organization_id', $user->organization_id)
            ->exists();
    }
}
