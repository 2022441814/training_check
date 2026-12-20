<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Training
 */
class TrainingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference_code' => $this->reference_code,
            'title' => $this->title,
            'description' => $this->description,
            'organization' => $this->organization ? [
                'id' => $this->organization->id,
                'name' => $this->organization->name,
            ] : null,
            'training_date' => $this->training_date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'location' => $this->location,
            'trainer' => $this->trainer,
            'department' => $this->department,
            'status' => $this->status,
            'open_for_enrolment' => (bool) $this->open_for_enrolment,
            'capacity' => $this->capacity,
            'enrolled_count' => $this->participants_count ?? $this->enrolledCount(),
            'remaining_places' => $this->remainingPlaces(),
            'is_full' => $this->isFull(),
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
