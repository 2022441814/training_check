<?php

namespace App\Models;

use App\Models\Concerns\HasVersionHistory;
use App\Support\RolePermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Training extends Model
{
    use HasFactory;
    use HasVersionHistory;

    protected $fillable = [
        'organization_id',
        'title',
        'description',
        'training_date',
        'start_time',
        'end_time',
        'location',
        'trainer',
        'department',
        'status',
        'open_for_enrolment',
        'capacity',
        'created_by',
    ];

    protected $casts = [
        'training_date' => 'date',
        'open_for_enrolment' => 'boolean',
        'capacity' => 'integer',
    ];

    /**
     * Give every training an audit reference code (TC-YYYY-00001).
     */
    protected static function booted(): void
    {
        static::saved(function (self $training) {
            if (blank($training->reference_code)) {
                $training->forceFill([
                    'reference_code' => sprintf(
                        'TC-%s-%05d',
                        $training->created_at?->format('Y') ?? now()->format('Y'),
                        $training->getKey()
                    ),
                ])->saveQuietly();
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(
            Participant::class,
            'training_participant'
        )->withPivot([
            'attendance_status',
            'certificate_status',
        ])->withTimestamps();
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(TrainingEvidence::class);
    }

    public function externalLinks(): HasMany
    {
        return $this->hasMany(ExternalLink::class);
    }

    public function calendarEvents(): HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Role visibility
    |--------------------------------------------------------------------------
    */

    /**
     * Limit a training query to the records a user is allowed to see.
     *
     * super_admin / auditor  every organization (read-only for auditor)
     * organization staff    their own organization only
     * user                  only trainings they are registered for
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (RolePermissions::allows($user->role, RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            return $query;
        }

        if ($user->isUser()) {
            return $query->whereHas(
                'participants',
                fn (Builder $participant) => $participant->where('participants.user_id', $user->getKey())
            );
        }

        /*
         * Individual workspace: a self-employed coordinator (or a freelancer
         * keeping their own records) has no organization, so ownership is
         * decided by the account that created the record. This keeps one
         * individual's records invisible to every other individual.
         */
        if ($user->organization_id === null) {
            return $query->where('trainings.created_by', $user->getKey());
        }

        return $query->where('trainings.organization_id', $user->organization_id);
    }

    /**
     * Whether this specific record is inside the user's visibility scope.
     */
    public function isVisibleTo(User $user): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->visibleTo($user)
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Self-service enrolment
    |--------------------------------------------------------------------------
    */

    /**
     * Limit a training query to the records a self-service user may join.
     *
     * A training is enrolable while it is still upcoming, has not been
     * completed or cancelled, and registration is open. The record has to
     * belong to the user's organization, or be a shared programme that is
     * not tied to any organization. A user without an organization only
     * sees the shared programmes.
     */
    public function scopeEnrollableBy(Builder $query, User $user): Builder
    {
        return $query
            ->whereIn('trainings.status', ['planned', 'ongoing'])
            ->where('trainings.open_for_enrolment', true)
            ->whereDate('trainings.training_date', '>=', now()->toDateString())
            ->where(function (Builder $inner) use ($user) {
                /*
                 * A training without an organization is either a shared
                 * programme (nobody owns it) or somebody's personal record.
                 * Personal records must not appear on other people's
                 * catalogues, so they are only visible to their owner.
                 */
                $inner->where(function (Builder $shared) {
                    $shared->whereNull('trainings.organization_id')
                        ->whereNull('trainings.created_by');
                });

                if ($user->organization_id !== null) {
                    $inner->orWhere(
                        'trainings.organization_id',
                        $user->organization_id
                    );
                } else {
                    $inner->orWhere('trainings.created_by', $user->getKey());
                }
            });
    }

    /**
     * Whether the programme itself is open: status, date, registration
     * switch and organization scope all allow a self-service visitor.
     *
     * Seat availability is deliberately not part of this check, so a full
     * training can still be listed with its "fully booked" state instead of
     * disappearing from the catalogue.
     */
    public function isOpenTo(User $user): bool
    {
        return (bool) $this->exists && self::query()
            ->whereKey($this->getKey())
            ->enrollableBy($user)
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Seats
    |--------------------------------------------------------------------------
    */

    /**
     * How many people currently hold a place on this training.
     *
     * A pre-loaded "participants_count" (withCount) is reused so listing
     * screens do not run an extra query per card.
     */
    public function enrolledCount(): int
    {
        $counted = $this->attributes['participants_count'] ?? null;

        if ($counted !== null) {
            return (int) $counted;
        }

        return $this->participants()->count();
    }

    /**
     * A null capacity means the coordinator did not cap the room.
     */
    public function hasCapacityLimit(): bool
    {
        return $this->capacity !== null;
    }

    /**
     * Places still open, or null when the training is uncapped.
     */
    public function remainingPlaces(): ?int
    {
        if (! $this->hasCapacityLimit()) {
            return null;
        }

        return max(0, (int) $this->capacity - $this->enrolledCount());
    }

    /**
     * Whether every seat is taken. Uncapped trainings are never full.
     */
    public function isFull(): bool
    {
        return $this->hasCapacityLimit()
            && $this->enrolledCount() >= (int) $this->capacity;
    }

    /**
     * Short human readable seat status: "3 of 10 places left",
     * "Fully booked", or "Unlimited places".
     */
    public function seatSummary(): string
    {
        if (! $this->hasCapacityLimit()) {
            return 'Unlimited places';
        }

        if ($this->isFull()) {
            return 'Fully booked';
        }

        return sprintf(
            '%d of %d places left',
            $this->remainingPlaces(),
            $this->capacity
        );
    }

    /**
     * Whether this training can take another reservation from the user:
     * it is open and at least one place is still free.
     */
    public function isEnrollableBy(User $user): bool
    {
        return $this->isOpenTo($user) && ! $this->isFull();
    }

    /**
     * The user's own participant record on this training, if any.
     */
    public function participantFor(User $user): ?Participant
    {
        if ($user->getKey() === null) {
            return null;
        }

        return $this->participants()
            ->where('participants.user_id', $user->getKey())
            ->first();
    }

    /**
     * Whether the training has already started, so self-service withdrawal
     * is no longer possible and attendance is the coordinator's call.
     */
    public function hasStarted(): bool
    {
        $date = $this->training_date instanceof \Illuminate\Support\Carbon
            ? $this->training_date->toDateString()
            : (string) $this->training_date;

        $time = $this->start_time
            ? substr((string) $this->start_time, 0, 5)
            : '00:00';

        return \Illuminate\Support\Carbon::parse("{$date} {$time}")->isPast();
    }

    /*
    |--------------------------------------------------------------------------
    | Audit readiness
    |--------------------------------------------------------------------------
    */

    public function evidenceCount(): int
    {
        return $this->evidence()->count();
    }

    public function archivedLinkCount(): int
    {
        return $this->externalLinks()->withArchive()->count();
    }

    public function riskyLinkCount(): int
    {
        return $this->externalLinks()
            ->where('status', 'broken')
            ->withoutArchive()
            ->count();
    }

    /**
     * A training record is audit ready when it has at least one piece of
     * stored evidence, at least one participant, and no link that is both
     * broken and unarchived.
     */
    public function isAuditReady(): bool
    {
        $config = config('training-check.reporting');

        if ($config['require_evidence'] && $this->evidence()->count() === 0) {
            return false;
        }

        if ($config['require_participants'] && $this->participants()->count() === 0) {
            return false;
        }

        if ($config['require_archived_links'] && $this->riskyLinkCount() > 0) {
            return false;
        }

        return true;
    }

    /**
     * Human readable audit readiness reasons, used by the reports screen.
     */
    public function auditGaps(): array
    {
        $gaps = [];

        if ($this->evidence()->count() === 0) {
            $gaps[] = 'No stored evidence';
        }

        if ($this->participants()->count() === 0) {
            $gaps[] = 'No participants registered';
        }

        if ($this->riskyLinkCount() > 0) {
            $gaps[] = $this->riskyLinkCount() . ' broken link(s) without archive';
        }

        return $gaps;
    }
}
