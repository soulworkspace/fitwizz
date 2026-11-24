<?php

declare(strict_types=1);

namespace App\Services\Video;

use App\Models\User;
use App\Models\VideoCall;

/**
 * Builds the client options for a Jitsi room.
 *
 * - Default: public meet.jit.si (fine for testing; embedded calls there are time-limited).
 * - Production: JaaS (8x8.vc) — set JAAS_APP_ID, JAAS_KEY_ID and JAAS_PRIVATE_KEY_PATH; every
 *   participant then gets a short-lived signed JWT, so nobody can join without one.
 * - Or point JITSI_DOMAIN at your own self-hosted Jitsi server.
 */
final class JitsiRoom
{
    /** @return array{domain: string, script: string, room: string, jwt: string|null} */
    public function optionsFor(VideoCall $call, User $user, bool $moderator): array
    {
        $appId = (string) config('services.jitsi.jaas_app_id');

        if ($appId !== '' && ($jwt = $this->jaasToken($appId, $user, $moderator)) !== null) {
            return [
                'domain' => '8x8.vc',
                'script' => "https://8x8.vc/{$appId}/external_api.js",
                'room' => "{$appId}/{$call->room_name}",
                'jwt' => $jwt,
            ];
        }

        $domain = (string) config('services.jitsi.domain', 'meet.jit.si');

        return [
            'domain' => $domain,
            'script' => "https://{$domain}/external_api.js",
            'room' => $call->room_name,
            'jwt' => null,
        ];
    }

    private function jaasToken(string $appId, User $user, bool $moderator): ?string
    {
        $keyId = (string) config('services.jitsi.jaas_key_id');
        $keyPath = (string) config('services.jitsi.jaas_private_key_path');
        if ($keyId === '' || $keyPath === '' || ! is_readable($keyPath)) {
            return null;
        }

        $privateKey = openssl_pkey_get_private((string) file_get_contents($keyPath));
        if ($privateKey === false) {
            return null;
        }

        $now = time();
        $header = ['alg' => 'RS256', 'kid' => $keyId, 'typ' => 'JWT'];
        $payload = [
            'aud' => 'jitsi',
            'iss' => 'chat',
            'sub' => $appId,
            'room' => '*',
            'iat' => $now,
            'nbf' => $now - 10,
            'exp' => $now + 2 * 3600,
            'context' => [
                'user' => [
                    'id' => (string) $user->id,
                    'name' => $user->name,
                    'email' => (string) $user->email,
                    'avatar' => '',
                    'moderator' => $moderator,
                ],
                'features' => [
                    'livestreaming' => false, 'recording' => false, 'transcription' => false, 'outbound-call' => false,
                ],
            ],
        ];

        $segments = [self::b64(json_encode($header)), self::b64(json_encode($payload))];
        $signature = '';
        if (! openssl_sign(implode('.', $segments), $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            return null;
        }
        $segments[] = self::b64($signature);

        return implode('.', $segments);
    }

    private static function b64(string|false $data): string
    {
        return rtrim(strtr(base64_encode((string) $data), '+/', '-_'), '=');
    }
}
