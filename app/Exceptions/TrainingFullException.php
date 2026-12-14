<?php

namespace App\Exceptions;

use App\Models\Training;
use RuntimeException;

/**
 * Raised when a reservation would exceed the training's seat limit.
 *
 * The check runs inside the enrolment transaction, right before the pivot
 * row is inserted, so two people submitting the last place at the same
 * time cannot both succeed. Callers turn this into a friendly "fully
 * booked" message rather than a 500.
 */
class TrainingFullException extends RuntimeException
{
    public function __construct(
        public readonly Training $training
    ) {
        parent::__construct(sprintf(
            'Training "%s" has no places left (%s).',
            $training->title,
            $training->capacity === null
                ? 'no limit set'
                : $training->capacity . ' places'
        ));
    }

    public static function for(Training $training): self
    {
        return new self($training);
    }
}
