<?php

/*
| Live provider credentials (environment fallback).
| Values saved in System Settings take priority over these.
*/
return [
    'africas_talking_username' => env('AFRICAS_TALKING_USERNAME'),
    'africas_talking_api_key' => env('AFRICAS_TALKING_API_KEY'),
    'africas_talking_phone_number' => env('AFRICAS_TALKING_PHONE_NUMBER'),
    'telephony_webhook_secret' => env('AFRICAS_TALKING_WEBHOOK_TOKEN'),
    'elevenlabs_api_key' => env('ELEVENLABS_API_KEY'),
    'elevenlabs_default_voice_id' => env('ELEVENLABS_DEFAULT_VOICE_ID'),
    'llm_provider' => env('LLM_PROVIDER'),
    'llm_api_key' => env('LLM_API_KEY'),
    'llm_model' => env('LLM_MODEL'),
    'llm_base_url' => env('LLM_BASE_URL'),

    'embedding_provider' => env('EMBEDDING_PROVIDER', 'lexical'),
    'embedding_model' => env('EMBEDDING_MODEL', 'text-embedding-3-small'),
    'embedding_dimensions' => (int) env('EMBEDDING_DIMENSIONS', 1536),
    'openai_api_key' => env('OPENAI_API_KEY'),

    // Local development only: CA bundle for machines whose PHP has no system certificates.
    'http_ca_bundle' => env('HTTP_CA_BUNDLE'),
];
