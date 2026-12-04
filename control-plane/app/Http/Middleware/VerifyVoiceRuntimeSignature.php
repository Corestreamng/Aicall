<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyVoiceRuntimeSignature
{
    /**
     * Handle an incoming request from the Voice Runtime service.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $signature = $request->header('X-Voice-Signature');
        $timestamp = $request->header('X-Voice-Timestamp');

        if (!$signature || !$timestamp) {
            return response()->json([
                'error' => 'Missing required voice runtime authentication headers (X-Voice-Signature, X-Voice-Timestamp)',
            ], 401);
        }

        // Prevent replay attacks (5 minute window)
        $currentTime = time();
        if (abs($currentTime - (int) $timestamp) > 300) {
            return response()->json([
                'error' => 'Voice runtime signature expired or timestamp invalid',
            ], 401);
        }

        $secret = (string) config('compliance.voice_service_secret', 'test-voice-secret');
        $payload = "{$timestamp}." . $request->getContent();
        $expectedSignature = hash_hmac('sha256', $payload, $secret);

        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'error' => 'Invalid voice runtime cryptographic signature',
            ], 401);
        }

        return $next($request);
    }
}
