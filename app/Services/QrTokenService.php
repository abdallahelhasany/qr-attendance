<?php

namespace App\Services;

use App\Models\ClassSession;

/**
 * Issues and validates the rotating QR tokens shown on the teacher's screen.
 *
 * A token is a base64url JSON payload "{sid,w}" plus an HMAC-SHA256 signature,
 * keyed on the app key and the session's random nonce, so a token dies with its
 * session. `w` is the 15-second window index (floor(time/15)); a token is
 * accepted in its own window and the one after it (network latency), and
 * rejected as expired beyond that. A screenshot shared to someone absent
 * therefore goes stale within 30 seconds.
 */
class QrTokenService
{
    public const WINDOW_SECONDS = 15;

    /**
     * How many past windows remain valid. 1 = the current window plus one
     * previous, so a scan that started just as the code rotated still lands.
     */
    public const TOLERANCE_WINDOWS = 1;

    public function currentWindow(?int $now = null): int
    {
        return intdiv($now ?? time(), self::WINDOW_SECONDS);
    }

    public function secondsLeftInWindow(?int $now = null): int
    {
        $now = $now ?? time();

        return self::WINDOW_SECONDS - ($now % self::WINDOW_SECONDS);
    }

    public function issue(ClassSession $session, ?int $now = null): string
    {
        $payload = $this->encodePayload($session->id, $this->currentWindow($now));

        return $payload.'.'.$this->sign($session, $payload);
    }

    /**
     * Validate a token against its session. Returns a result array:
     * ['ok' => true, 'session' => ClassSession] or
     * ['ok' => false, 'reason' => ScanRejection::REASON_*, 'detail' => string, 'session' => ?ClassSession]
     */
    public function validate(string $token, ?int $now = null): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return $this->fail('invalid_token', 'Malformed token');
        }

        [$payload, $signature] = $parts;
        $claims = json_decode(base64_decode(strtr($payload, '-_', '+/'), true) ?: '', true);
        if (! is_array($claims) || ! isset($claims['sid'], $claims['w']) || ! is_numeric($claims['w'])) {
            return $this->fail('invalid_token', 'Unreadable payload');
        }

        $session = ClassSession::find($claims['sid']);
        if (! $session) {
            return $this->fail('invalid_token', 'Unknown session');
        }

        $expected = $this->sign($session, $payload);
        if (! hash_equals($expected, $signature)) {
            return $this->fail('invalid_token', 'Bad signature', $session);
        }

        $age = $this->currentWindow($now) - (int) $claims['w'];
        if ($age < 0) {
            return $this->fail('invalid_token', 'Token from the future', $session);
        }
        if ($age > self::TOLERANCE_WINDOWS) {
            return $this->fail('expired_token', 'Token window passed', $session);
        }

        return ['ok' => true, 'session' => $session];
    }

    private function encodePayload(int $sessionId, int $window): string
    {
        return rtrim(strtr(base64_encode(json_encode(['sid' => $sessionId, 'w' => $window])), '+/', '-_'), '=');
    }

    private function sign(ClassSession $session, string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->key($session));
    }

    private function key(ClassSession $session): string
    {
        return config('app.key').'|session|'.$session->token_nonce;
    }

    private function fail(string $reason, string $detail, ?ClassSession $session = null): array
    {
        return ['ok' => false, 'reason' => $reason, 'detail' => $detail, 'session' => $session];
    }
}
