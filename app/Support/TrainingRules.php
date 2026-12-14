<?php

namespace App\Support;

/**
 * Validation rules for a training payload, shared by the HTML form and the
 * REST API so both entry points accept exactly the same records.
 */
class TrainingRules
{
    public static function rules(): array
    {
        return [
            'organization_id' => [
                'nullable',
                'exists:organizations,id',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'training_date' => [
                'required',
                'date',
            ],

            'start_time' => [
                'nullable',
                'date_format:H:i',
            ],

            'end_time' => [
                'nullable',
                'date_format:H:i',
                'after:start_time',
            ],

            'location' => [
                'nullable',
                'string',
                'max:255',
            ],

            'trainer' => [
                'nullable',
                'string',
                'max:255',
            ],

            'department' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'required',
                'in:planned,ongoing,completed,cancelled',
            ],

            'open_for_enrolment' => [
                'sometimes',
                'boolean',
            ],

            'capacity' => [
                'nullable',
                'integer',
                'min:1',
                'max:100000',
            ],
        ];
    }
}
