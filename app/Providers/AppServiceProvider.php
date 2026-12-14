<?php

namespace App\Providers;

use App\Models\Participant;
use App\Models\Training;
use App\Models\User;
use App\Policies\ParticipantPolicy;
use App\Policies\TrainingPolicy;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        /*
         * Super administrators are not restricted by the capability map.
         * Returning null (instead of false) lets the normal checks run for
         * every other role.
         */
        Gate::before(function (User $user) {
            return $user->isSuperAdmin() ? true : null;
        });

        foreach (RolePermissions::all() as $ability) {
            Gate::define(
                $ability,
                fn (User $user) => RolePermissions::allows($user->role, $ability)
            );
        }

        Gate::policy(Training::class, TrainingPolicy::class);
        Gate::policy(Participant::class, ParticipantPolicy::class);
    }
}
