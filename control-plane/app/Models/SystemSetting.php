<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
        'label',
        'description',
    ];

    /**
     * Get a setting value with optional default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (!Schema::hasTable('system_settings')) {
            return $default;
        }

        $setting = static::where('key', $key)->first();
        if (!$setting) {
            return $default;
        }

        return match ($setting->type) {
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $setting->value,
            'float' => (float) $setting->value,
            'json' => json_decode($setting->value, true) ?? $default,
            default => $setting->value ?? $default,
        };
    }

    /**
     * Set a setting value.
     */
    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'string', ?string $label = null, ?string $description = null): static
    {
        $storedValue = match ($type) {
            'boolean' => $value ? '1' : '0',
            'json' => is_string($value) ? $value : json_encode($value),
            default => (string) $value,
        };

        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $storedValue,
                'group' => $group,
                'type' => $type,
                'label' => $label,
                'description' => $description,
            ]
        );
    }

    /**
     * Retrieve all settings grouped by their category.
     */
    public static function allByGroup(): array
    {
        static::seedDefaultsIfEmpty();

        $all = static::all();
        $grouped = [];

        foreach ($all as $item) {
            $val = match ($item->type) {
                'boolean' => filter_var($item->value, FILTER_VALIDATE_BOOLEAN),
                'integer' => (int) $item->value,
                'float' => (float) $item->value,
                'json' => json_decode($item->value, true),
                default => $item->value,
            };

            $grouped[$item->group][$item->key] = [
                'key' => $item->key,
                'value' => $val,
                'raw_value' => $item->value,
                'type' => $item->type,
                'label' => $item->label ?? ucwords(str_replace('_', ' ', $item->key)),
                'description' => $item->description,
            ];
        }

        return $grouped;
    }

    /**
     * Seed initial configuration defaults if the table is empty.
     */
    public static function seedDefaultsIfEmpty(): void
    {
        if (!Schema::hasTable('system_settings')) {
            return;
        }

        $existing = static::pluck('key')->flip();

        $defaults = [
            // 1. General & System Identity
            [
                'key' => 'platform_name',
                'value' => 'CivicVoice Institutional Communications',
                'group' => 'general',
                'type' => 'string',
                'label' => 'Platform Name',
                'description' => 'Institutional title shown across system headers and audit trails.',
            ],
            [
                'key' => 'organization_title',
                'value' => 'Government & Executive Communications Hub',
                'group' => 'general',
                'type' => 'string',
                'label' => 'Organization / Government Unit',
                'description' => 'Designation of the operating ministry, department, or enterprise.',
            ],
            [
                'key' => 'system_timezone',
                'value' => 'Africa/Lagos',
                'group' => 'general',
                'type' => 'string',
                'label' => 'Standard Timezone',
                'description' => 'Mandatory WAT (West Africa Time) for statutory dial window calculations.',
            ],
            [
                'key' => 'default_language',
                'value' => 'en',
                'group' => 'general',
                'type' => 'string',
                'label' => 'Default Platform Language',
                'description' => 'Primary language: English (en), Nigerian Pidgin (pcm), Yorùbá (yo), Hausa (ha), Igbo (ig).',
            ],
            [
                'key' => 'official_support_phone',
                'value' => '+2347080629843',
                'group' => 'general',
                'type' => 'string',
                'label' => 'Official Support / Inbound Number',
                'description' => 'Primary toll-free or national direct inward dialing line for incoming inquiries.',
            ],

            // 2. Telephony (Africa's Talking)
            [
                'key' => 'africas_talking_username',
                'value' => '',
                'group' => 'telephony',
                'type' => 'string',
                'label' => "Africa's Talking Username",
                'description' => "Your Africa's Talking app username (not your email). Use 'sandbox' only for testing.",
            ],
            [
                'key' => 'africas_talking_api_key',
                'value' => '',
                'group' => 'telephony',
                'type' => 'secret',
                'label' => "Africa's Talking API Key",
                'description' => "Generated in Africa's Talking dashboard > Settings > API Key.",
            ],
            [
                'key' => 'africas_talking_phone_number',
                'value' => '+2347080629843',
                'group' => 'telephony',
                'type' => 'string',
                'label' => 'Voice Phone Number',
                'description' => "Your Africa's Talking voice number used for inbound and outbound calls (E.164).",
            ],
            [
                'key' => 'telephony_webhook_secret',
                'value' => '',
                'group' => 'telephony',
                'type' => 'secret',
                'label' => 'Webhook Token (optional)',
                'description' => "If set, append ?token=VALUE to the Callback and Events URLs in Africa's Talking.",
            ],

            // 3. Voice (ElevenLabs text-to-speech and speech-to-text)
            [
                'key' => 'elevenlabs_api_key',
                'value' => '',
                'group' => 'speech',
                'type' => 'secret',
                'label' => 'ElevenLabs API Key',
                'description' => "Used for the principal's consented voice and for transcribing callers.",
            ],

            // 4. AI Model (grounded answers)
            [
                'key' => 'llm_provider',
                'value' => 'openai',
                'group' => 'llm',
                'type' => 'string',
                'label' => 'AI Provider',
                'description' => 'openai, gemini, anthropic, or any OpenAI-compatible provider.',
            ],
            [
                'key' => 'llm_api_key',
                'value' => '',
                'group' => 'llm',
                'type' => 'secret',
                'label' => 'AI Provider API Key',
                'description' => 'Required. Without it the assistant politely declines every question.',
            ],
            [
                'key' => 'llm_model',
                'value' => '',
                'group' => 'llm',
                'type' => 'string',
                'label' => 'Model Name (optional)',
                'description' => 'Leave blank for defaults: gpt-4o-mini, gemini-3.5-flash-lite, claude-sonnet-4-5.',
            ],
            [
                'key' => 'llm_base_url',
                'value' => '',
                'group' => 'llm',
                'type' => 'string',
                'label' => 'Custom API Base URL (optional)',
                'description' => 'Only for OpenAI-compatible providers such as Groq, OpenRouter or a self-hosted model.',
            ],

            // 5. NDPA 2023 & Electoral Compliance
            [
                'key' => 'statutory_calling_window_start',
                'value' => '09:00',
                'group' => 'compliance',
                'type' => 'string',
                'label' => 'Statutory Calling Window Start (WAT)',
                'description' => 'Earliest permissible time to initiate outbound phone outreach.',
            ],
            [
                'key' => 'statutory_calling_window_end',
                'value' => '18:00',
                'group' => 'compliance',
                'type' => 'string',
                'label' => 'Statutory Calling Window End (WAT)',
                'description' => 'Latest permissible time for outbound campaigns (18:00 West Africa Time).',
            ],
            [
                'key' => 'ndpa_audio_retention_days',
                'value' => '90',
                'group' => 'compliance',
                'type' => 'integer',
                'label' => 'NDPA 2023 Audio Retention Period (Days)',
                'description' => 'Call audio recordings older than this limit are permanently purged from storage.',
            ],
            [
                'key' => 'mandatory_ai_disclosure_text',
                'value' => 'Hello, this is an AI assistant calling on behalf of the Principal. This call may be recorded for quality. If you wish to opt out, you can say stop at any time.',
                'group' => 'compliance',
                'type' => 'string',
                'label' => 'Turn-1 Mandatory AI Disclosure Text',
                'description' => 'Opening sentence spoken on Turn 1 informing citizen of AI status and right to opt-out.',
            ],
            [
                'key' => 'enforce_inec_campaign_quiet_period',
                'value' => '1',
                'group' => 'compliance',
                'type' => 'boolean',
                'label' => 'Enforce INEC Campaign Quiet Periods',
                'description' => 'Automatically pauses all political campaigns 24 hours prior to polling day.',
            ],
            [
                'key' => 'auto_dnc_on_verbal_optout',
                'value' => '1',
                'group' => 'compliance',
                'type' => 'boolean',
                'label' => 'Automatic DNC Registration on Verbal Opt-Out',
                'description' => 'If caller utters "stop", "unsubscribe", or "do not call", add number to DNC immediately.',
            ],
            [
                'key' => 'require_red_team_release_gate',
                'value' => '0',
                'group' => 'compliance',
                'type' => 'boolean',
                'label' => 'Require Red-Team Release Gate Before Launch',
                'description' => 'Optional strict mode: blocks campaign launch until the principal passes the 200-case automated red-team evaluation (98% groundedness, 99% jailbreak resistance).',
            ],

            // 6. Voice Cloning Consent & Security Policy
            [
                'key' => 'require_signed_consent_pdf',
                'value' => '1',
                'group' => 'security',
                'type' => 'boolean',
                'label' => 'Require Stored Signed Consent PDF',
                'description' => 'Strictly blocks voice profile cloning until signed written authorization document is attached.',
            ],
            [
                'key' => 'require_compliance_officer_signoff',
                'value' => '1',
                'group' => 'security',
                'type' => 'boolean',
                'label' => 'Require Compliance Officer Sign-off',
                'description' => 'Dual authorization protocol: voice profile must be reviewed and signed by compliance.',
            ],
            [
                'key' => 'enforce_audio_watermarking',
                'value' => '1',
                'group' => 'security',
                'type' => 'boolean',
                'label' => 'Enforce Cryptographic Audio Watermarking',
                'description' => 'Embeds cryptographic provenance hashes in generated audio chunks.',
            ],
            [
                'key' => 'watermark_secret_key',
                'value' => '',
                'group' => 'security',
                'type' => 'string',
                'label' => 'Voice Watermark Secret Key',
                'description' => 'Cryptographic secret key for SHA-256 audio provenance signing.',
            ],

            // 7. Supervision, Alerts & Notifications
            [
                'key' => 'supervisor_emergency_email',
                'value' => '',
                'group' => 'supervision',
                'type' => 'string',
                'label' => 'Supervisor Emergency Alert Email',
                'description' => 'Recipient email for immediate notification when calls escalate to human agent.',
            ],
            [
                'key' => 'supervisor_slack_webhook',
                'value' => '',
                'group' => 'supervision',
                'type' => 'string',
                'label' => 'Operations Webhook / Slack Endpoint',
                'description' => 'Webhook URL triggered on critical adversarial events or supervisor takeovers.',
            ],
            [
                'key' => 'low_confidence_flag_threshold',
                'value' => '0.70',
                'group' => 'supervision',
                'type' => 'float',
                'label' => 'Low Confidence Flag Threshold',
                'description' => 'Calls where retrieval confidence falls below this threshold are flagged for supervisor audit.',
            ],
        ];

        foreach ($defaults as $d) {
            if (!isset($existing[$d['key']])) {
                static::create($d);
            }
        }

        // Remove retired settings from earlier versions (demo placeholders / unused providers).
        static::whereIn('key', [
            'telephony_primary_provider', 'outbound_caller_id', 'twilio_account_sid', 'twilio_auth_token',
            'stt_engine', 'deepgram_api_key', 'tts_engine', 'cartesia_api_key', 'audio_chunk_ms',
            'target_latency_sla_ms', 'llm_primary_model', 'anthropic_api_key', 'llm_temperature',
            'grounding_vector_threshold',
        ])->delete();
    }
}
