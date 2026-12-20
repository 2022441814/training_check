<?php

namespace App\Services;

use App\Exceptions\TrainingFullException;
use App\Models\Participant;
use App\Models\Training;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Self-service enrolment for the regular "user" role.
 *
 * Coordinators keep using the participant manager; this service only adds
 * the path where a signed-in user reserves their own place. It never edits
 * an attendance status a coordinator has already recorded.
 */
class EnrolmentService
{
    /**
     * Reserve the user's place on a training.
     *
     * The participant record is reused when the login already has one, and
     * an unlinked record with the same e-mail address is claimed instead of
     * creating a duplicate person. Re-enrolling is a no-op so a double
     * submit cannot fail or reset attendance.
     *
     * The seat limit is checked inside the transaction, after the training
     * row is locked, so two people submitting the last place at the same
     * moment cannot both be registered. A training without a capacity never
     * raises the exception.
     *
     * @throws TrainingFullException when every place is already taken
     */
    public function enrol(Training $training, User $user): Participant
    {
        return DB::transaction(function () use ($training, $user) {
            $locked = Training::query()
                ->whereKey($training->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $existing = $this->linkedParticipant($user);
            $alreadyRegistered = $existing !== null
                && $this->isAttached($locked, $existing);

            if (! $alreadyRegistered && $locked->isFull()) {
                throw TrainingFullException::for($locked);
            }

            $participant = $this->resolveParticipant($training, $user);

            if (! $this->isAttached($locked, $participant)) {
                $locked->participants()->attach(
                    $participant->getKey(),
                    [
                        'attendance_status' => 'registered',
                        'certificate_status' => 'pending',
                    ]
                );
            }

            return $participant;
        });
    }

    /**
     * Release the user's own place.
     *
     * Only a record that is still merely registered, on a training that has
     * not started, can be withdrawn. Once a coordinator records attendance
     * the self-service path is closed.
     */
    public function cancel(Training $training, User $user): bool
    {
        return DB::transaction(function () use ($training, $user) {
            $participant = $training->participantFor($user);

            if ($participant === null) {
                return false;
            }

            if ($participant->pivot->attendance_status !== 'registered') {
                return false;
            }

            if ($training->hasStarted()) {
                return false;
            }

            $training->participants()->detach($participant->getKey());

            return true;
        });
    }

    /**
     * Find or create the participant record that belongs to this login.
     */
    protected function resolveParticipant(Training $training, User $user): Participant
    {
        $participant = $this->linkedParticipant($user);

        if ($participant === null && filled($user->email)) {
            $candidates = Participant::query()
                ->whereNull('user_id')
                ->where('email', $user->email)
                ->get();

            $participant = $candidates->firstWhere(
                'organization_id',
                $training->organization_id
            ) ?? $candidates->firstWhere('organization_id', null);
        }

        if ($participant === null) {
            return Participant::create([
                'user_id' => $user->getKey(),
                'organization_id' => $training->organization_id
                    ?? $user->organization_id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
        }

        if ($participant->user_id === null) {
            $participant->forceFill(['user_id' => $user->getKey()])->save();
        }

        if ($participant->organization_id === null && $training->organization_id !== null) {
            $participant->forceFill([
                'organization_id' => $training->organization_id,
            ])->save();
        }

        return $participant;
    }

    /**
     * The participant profile linked to this login.
     *
     * Always read through the relationship query: the user model instance
     * can be reused inside a single process (for example when the account
     * is already loaded with a stale "no profile" relation), and reusing a
     * cached relation here would create a duplicate person instead of
     * recognising the existing enrolment.
     */
    protected function linkedParticipant(User $user): ?Participant
    {
        if ($user->getKey() === null) {
            return null;
        }

        return $user->participant()->first();
    }

    protected function isAttached(Training $training, Participant $participant): bool
    {
        return $training->participants()
            ->whereKey($participant->getKey())
            ->exists();
    }
}
