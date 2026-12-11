<?php

namespace Modules\Portal\Services\Support;

/**
 * Vérification des signatures HMAC des webhooks de paiement.
 *
 * Formats acceptés dans l'en-tête de signature :
 *  - HMAC-SHA256 hexadécimal du corps brut : "a1b2..." ou "sha256=a1b2..."
 *  - Format horodaté type Stripe : "t=1700000000,v1=a1b2..." (la signature
 *    porte alors sur "{timestamp}.{corps brut}") avec fenêtre anti-rejeu.
 */
final class WebhookSignature
{
    public static function verify(
        string $rawBody,
        ?string $header,
        string $secret,
        int $toleranceSeconds = 300,
        ?int $now = null
    ): bool {
        $header = trim((string) $header);
        if ($secret === '' || $header === '') {
            return false;
        }

        $timestamp = null;
        $signature = $header;

        if (str_contains($header, '=')) {
            $signature = '';
            foreach (explode(',', $header) as $part) {
                [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
                $key = trim($key);
                $value = trim($value);
                if ($key === 't') {
                    $timestamp = $value;
                } elseif (in_array($key, ['v1', 'v0', 'sha256', 'sig'], true)) {
                    $signature = $value;
                }
            }
        }

        if (str_starts_with(strtolower($signature), 'sha256=')) {
            $signature = substr($signature, 7);
        }

        if (! preg_match('/^[a-f0-9]{64}$/i', $signature)) {
            return false;
        }

        if ($timestamp !== null) {
            if (! ctype_digit($timestamp)) {
                return false;
            }
            $now ??= time();
            if ($toleranceSeconds > 0 && abs($now - (int) $timestamp) > $toleranceSeconds) {
                return false;
            }
            $payload = $timestamp . '.' . $rawBody;
        } else {
            $payload = $rawBody;
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, strtolower($signature));
    }
}
