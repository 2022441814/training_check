<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Participant
 */
class ParticipantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'employee_id' => $this->employee_id,
            'department' => $this->department,
            'position' => $this->position,
            'organization_id' => $this->organization_id,
            'user_id' => $this->user_id,
            'attendance_status' => $this->whenPivotLoaded(
                'training_participant',
                fn () => $this->pivot->attendance_status
            ),
            'certificate_status' => $this->whenPivotLoaded(
                'training_participant',
                fn () => $this->pivot->certificate_status
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
