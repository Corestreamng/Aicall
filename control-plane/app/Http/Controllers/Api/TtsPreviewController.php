<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Principal;
use App\Models\VoiceProfile;
use App\Services\Voice\ElevenLabsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TtsPreviewController extends Controller
{
    /** Synthesize the principal's consented voice via ElevenLabs for the in-console preview. */
    public function preview(Request $request, ElevenLabsService $elevenLabs): Response
    {
        $validated = $request->validate([
            'principal_id' => 'required|exists:principals,id',
            'text' => 'required|string|max:1500',
            'language' => 'nullable|string|max:10',
        ]);

        $principal = Principal::findOrFail($validated['principal_id']);

        $voiceProfile = VoiceProfile::where('principal_id', $principal->id)
            ->where('provider', 'elevenlabs')
            ->latest('id')
            ->get()
            ->first(fn ($p) => $p->hasValidConsent());

        if (!$voiceProfile) {
            return response('Consented voice synthesis BLOCKED: register a voice with signed written consent on the Principals page first.', 403);
        }

        try {
            $audio = $elevenLabs->synthesize($validated['text'], $voiceProfile->provider_voice_id, $validated['language'] ?? 'en');
        } catch (\Throwable $e) {
            return response($e->getMessage(), 502);
        }

        return response($audio, 200, ['Content-Type' => 'audio/mpeg', 'Cache-Control' => 'no-store']);
    }
}
