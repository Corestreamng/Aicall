<?php

namespace App\Services\Voice;

use App\Support\Integrations;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Live ElevenLabs integration: text-to-speech (consented voice) and speech-to-text (Scribe).
 */
class ElevenLabsService
{
    protected const BASE = 'https://api.elevenlabs.io/v1';

    protected function apiKey(): string
    {
        $key = Integrations::get('elevenlabs_api_key');
        if (!$key) {
            throw new RuntimeException('ElevenLabs API key is not configured (System Settings > Voice Engine).');
        }

        return $key;
    }

    protected function modelFor(string $language): string
    {
        return in_array($language, ['en', 'pcm'], true) ? 'eleven_flash_v2_5' : 'eleven_multilingual_v2';
    }

    /** Synthesize speech and return raw MP3 bytes. */
    public function synthesize(string $text, string $voiceId, string $language = 'en'): string
    {
        $response = Http::withOptions(Integrations::httpOptions())
            ->withHeaders(['xi-api-key' => $this->apiKey(), 'Accept' => 'audio/mpeg'])
            ->timeout(20)
            ->post(self::BASE . "/text-to-speech/{$voiceId}?output_format=mp3_22050_32", [
                'text' => $text,
                'model_id' => $this->modelFor($language),
                'voice_settings' => ['stability' => 0.5, 'similarity_boost' => 0.8],
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('ElevenLabs TTS failed (' . $response->status() . '): ' . $response->body());
        }

        return $response->body();
    }

    /**
     * Synthesize speech, store it on the public disk and return a public URL the carrier can play.
     * Identical phrases are cached so repeated greetings are instant.
     */
    public function synthesizeToUrl(string $text, string $voiceId, string $language = 'en'): string
    {
        $path = 'tts/' . hash('sha256', $voiceId . '|' . $language . '|' . $text) . '.mp3';
        $disk = Storage::disk('public');

        if (!$disk->exists($path)) {
            $disk->put($path, $this->synthesize($text, $voiceId, $language));
        }

        return Integrations::publicBaseUrl() . '/storage/' . $path;
    }

    /** Transcribe caller audio (MP3/WAV bytes) to text. */
    public function transcribe(string $audio, string $language = 'en', string $filename = 'caller.mp3'): string
    {
        $data = ['model_id' => 'scribe_v1', 'tag_audio_events' => 'false'];
        // Nigerian Pidgin has no dedicated code; let the model auto-detect it.
        if (in_array($language, ['en', 'yo', 'ha', 'ig'], true)) {
            $data['language_code'] = $language;
        }

        $response = Http::withOptions(Integrations::httpOptions())
            ->withHeaders(['xi-api-key' => $this->apiKey()])
            ->timeout(25)
            ->attach('file', $audio, $filename)
            ->post(self::BASE . '/speech-to-text', $data);

        if (!$response->successful()) {
            throw new RuntimeException('ElevenLabs STT failed (' . $response->status() . '): ' . $response->body());
        }

        return trim((string) $response->json('text', ''));
    }
}
