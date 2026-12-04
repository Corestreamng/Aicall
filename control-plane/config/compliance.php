<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Data Retention & NDPA (Nigeria Data Protection Act 2023) Policy
    |--------------------------------------------------------------------------
    |
    | Defines the automatic retention period in days for raw call audio recordings.
    | Transcripts and anonymized metrics may be retained longer for audit trails,
    | but audio recordings older than this limit will be purged.
    |
    */
    'recording_retention_days' => env('COMPLIANCE_RECORDING_RETENTION_DAYS', 90),

    /*
    |--------------------------------------------------------------------------
    | Allowed Lawful Bases under NDPA 2023
    |--------------------------------------------------------------------------
    */
    'allowed_lawful_bases' => [
        'consent',
        'legitimate_interest',
        'contract',
        'legal_obligation',
        'vital_interests',
        'public_interest',
    ],

    /*
    |--------------------------------------------------------------------------
    | Voice Watermark Secret
    |--------------------------------------------------------------------------
    |
    | Cryptographic secret used to sign and verify audio provenance watermarks
    | for cloned voice synthesis.
    |
    */
    'watermark_secret' => env('VOICE_WATERMARK_SECRET', env('APP_KEY', 'default-watermark-secret-key-32ch')),

    /*
    |--------------------------------------------------------------------------
    | Voice Service HMAC-SHA256 Secret
    |--------------------------------------------------------------------------
    |
    | Shared secret for signed inter-service communication between Laravel
    | and the Python FastAPI voice runtime.
    |
    */
    'voice_service_secret' => env('VOICE_SERVICE_SECRET', 'test-voice-secret'),

    /*
    |--------------------------------------------------------------------------
    | INEC Campaign Hours & Rules
    |--------------------------------------------------------------------------
    */
    'inec' => [
        'enforce_campaign_window' => env('INEC_ENFORCE_CAMPAIGN_WINDOW', true),
        'default_timezone' => 'Africa/Lagos',
    ],
];
