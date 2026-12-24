<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Link archiving (link rot prevention)
    |--------------------------------------------------------------------------
    |
    | When a training evidence link is registered, Training Check copies the
    | referenced content into organisation-owned storage. These limits keep
    | the capture operation bounded and auditable.
    |
    */

    'archive' => [
        'enabled' => env('TRAINING_CHECK_ARCHIVE_ENABLED', true),

        'user_agent' => env(
            'TRAINING_CHECK_UA',
            'TrainingCheck-ArchiveBot/1.0 (audit evidence archiving)'
        ),

        'timeout' => (int) env('TRAINING_CHECK_ARCHIVE_TIMEOUT', 25),

        'connect_timeout' => (int) env('TRAINING_CHECK_ARCHIVE_CONNECT_TIMEOUT', 10),

        /*
         * Maximum number of bytes stored per snapshot (5 MB).
         */
        'max_bytes' => (int) env('TRAINING_CHECK_ARCHIVE_MAX_BYTES', 5 * 1024 * 1024),

        /*
         * Maximum number of characters kept for the plain-text preview.
         */
        'max_excerpt' => 20000,

        'disk' => env('TRAINING_CHECK_ARCHIVE_DISK', 'local'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Calendar integration
    |--------------------------------------------------------------------------
    */

    'calendar' => [

        'google' => [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect' => env('GOOGLE_REDIRECT_URI'),
            'scopes' => [
                'https://www.googleapis.com/auth/calendar.events',
            ],
        ],

        'outlook' => [
            'client_id' => env('MICROSOFT_CLIENT_ID'),
            'client_secret' => env('MICROSOFT_CLIENT_SECRET'),
            'tenant' => env('MICROSOFT_TENANT_ID', 'common'),
            'redirect' => env('MICROSOFT_REDIRECT_URI'),
            'scopes' => [
                'offline_access',
                'Calendars.ReadWrite',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Gmail integration
    |--------------------------------------------------------------------------
    */

    'gmail' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env(
            'GMAIL_REDIRECT_URI',
            'https://trainingcheck.online/gmail/callback'
        ),
        'scopes' => [
            'https://www.googleapis.com/auth/gmail.modify',
            'https://www.googleapis.com/auth/gmail.send',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit reporting
    |--------------------------------------------------------------------------
    */

    'reporting' => [
        /*
         * A training record is considered "audit ready" when every one of
         * these conditions is satisfied.
         */
        'require_evidence' => true,
        'require_participants' => true,
        'require_archived_links' => true,
    ],

];
