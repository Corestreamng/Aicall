<?php

namespace App\Services\Security;

class LogScrubberService
{
    /**
     * Mask sensitive PII such as phone numbers, auth tokens, and secret keys.
     *
     * @param string|array<mixed> $data
     * @return string|array<mixed>
     */
    public static function scrub(string|array $data): string|array
    {
        if (is_array($data)) {
            $scrubbed = [];
            foreach ($data as $key => $value) {
                if (in_array(strtolower((string) $key), ['password', 'secret', 'token', 'api_key', 'authorization', 'signature'])) {
                    $scrubbed[$key] = '***REDACTED***';
                } elseif (is_array($value) || is_string($value)) {
                    $scrubbed[$key] = self::scrub($value);
                } else {
                    $scrubbed[$key] = $value;
                }
            }
            return $scrubbed;
        }

        // Mask E.164 phone numbers (e.g. +2348012345678 -> +234801***678)
        $output = preg_replace('/(\+?[0-9]{3,6})[0-9]{4,}([0-9]{3})/', '$1***$2', $data);

        // Mask Bearer tokens
        $output = preg_replace('/Bearer\s+[a-zA-Z0-9_\-\.]{10,}/i', 'Bearer ***TOKEN_REDACTED***', (string) $output);

        return $output;
    }
}
