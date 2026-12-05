<?php

namespace App\Support;

use App\Models\SystemSetting;

/**
 * Single source of truth for live provider credentials.
 * Values saved in System Settings (database) take priority; environment variables are the fallback.
 */
class Integrations
{
    /** settings key => env key */
    protected const MAP = [
        'africas_talking_username' => 'AFRICAS_TALKING_USERNAME',
        'africas_talking_api_key' => 'AFRICAS_TALKING_API_KEY',
        'africas_talking_phone_number' => 'AFRICAS_TALKING_PHONE_NUMBER',
        'telephony_webhook_secret' => 'AFRICAS_TALKING_WEBHOOK_TOKEN',
        'elevenlabs_api_key' => 'ELEVENLABS_API_KEY',
        'elevenlabs_default_voice_id' => 'ELEVENLABS_DEFAULT_VOICE_ID',
        'llm_provider' => 'LLM_PROVIDER',
        'llm_api_key' => 'LLM_API_KEY',
        'llm_model' => 'LLM_MODEL',
        'llm_base_url' => 'LLM_BASE_URL',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = null;
        try {
            $value = SystemSetting::get($key);
        } catch (\Throwable) {
            $value = null;
        }

        if ($value === null || $value === '') {
            $value = config("integrations.{$key}");
        }

        if ($value === null || $value === '') {
            return $default;
        }

        return trim((string) $value);
    }

    /** Extra Guzzle options (custom CA bundle for local machines without system CA certificates). */
    public static function httpOptions(): array
    {
        $bundle = config('integrations.http_ca_bundle');

        return ($bundle && is_file($bundle)) ? ['verify' => $bundle] : [];
    }

    public static function africasTalkingReady(): bool
    {
        return (bool) (self::get('africas_talking_username') && self::get('africas_talking_api_key') && self::get('africas_talking_phone_number'));
    }

    public static function elevenLabsReady(): bool
    {
        return (bool) self::get('elevenlabs_api_key');
    }

    public static function llmReady(): bool
    {
        return (bool) self::get('llm_api_key');
    }

    public static function publicBaseUrl(): string
    {
        if (!app()->runningInConsole() && request()->getHost() && !in_array(request()->getHost(), ['localhost', '127.0.0.1'], true)) {
            return rtrim(request()->getSchemeAndHttpHost(), '/');
        }

        return rtrim((string) config('app.url'), '/');
    }

    public static function voiceCallbackUrl(): string
    {
        $url = self::publicBaseUrl() . '/api/v1/telephony/africastalking/voice';
        $token = self::get('telephony_webhook_secret');

        return $token ? $url . '?token=' . urlencode($token) : $url;
    }

    public static function eventsCallbackUrl(): string
    {
        $url = self::publicBaseUrl() . '/api/v1/telephony/africastalking/events';
        $token = self::get('telephony_webhook_secret');

        return $token ? $url . '?token=' . urlencode($token) : $url;
    }

    /** Readiness overview shown on the dashboard. */
    public static function status(): array
    {
        return [
            'telephony' => self::africasTalkingReady(),
            'voice' => self::elevenLabsReady(),
            'ai' => self::llmReady(),
        ];
    }
}
