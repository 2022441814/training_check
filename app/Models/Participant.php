<?php

namespace App\Models;

use App\Support\RolePermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Participant extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'user_id',
        'created_by',
        'name',
        'email',
        'phone',
        'employee_id',
        'department',
        'position',
    ];

    public function trainings(): BelongsToMany
    {
        return $this->belongsToMany(
            Training::class,
            'training_participant'
        )->withPivot([
            'attendance_status',
            'certificate_status',
        ])->withTimestamps();
    }

    /**
     * Limit a participant query to the records a user may see.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (RolePermissions::allows($user->role, RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            return $query;
        }

        if ($user->isUser()) {
            return $query->where('participants.user_id', $user->getKey());
        }

        /*
         * Individual workspace: participants are reachable through the
         * records the account itself created.
         */
        if ($user->organization_id === null) {
            return $query->where(function (Builder $inner) use ($user) {
                $inner->where('participants.created_by', $user->getKey())
                    ->orWhereHas(
                        'trainings',
                        fn (Builder $training) => $training->where('trainings.created_by', $user->getKey())
                    );
            });
        }

        return $query->where(function (Builder $inner) use ($user) {
            $inner->where('participants.organization_id', $user->organization_id)
                ->orWhereHas(
                    'trainings',
                    fn (Builder $training) => $training->where('trainings.organization_id', $user->organization_id)
                );
        });
    }

    public function isVisibleTo(User $user): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->visibleTo($user)
            ->exists();
    }
}
