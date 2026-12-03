<?php

namespace App\Domain\IntegrationHub\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Autenticação HMAC-SHA256 com timestamp, nonce anti-replay, hash do corpo e rotação dual-key.
 */
final class InternalSignatureService
{
    public const HEADER_KEY_ID = 'X-Mybp-Key-Id';

    public const HEADER_TIMESTAMP = 'X-Mybp-Timestamp';

    public const HEADER_NONCE = 'X-Mybp-Nonce';

    public const HEADER_CONTENT_SHA256 = 'X-Mybp-Content-SHA256';

    public const HEADER_SIGNATURE = 'X-Mybp-Signature';

    /**
     * Gera os cabeçalhos assinados para uma requisição (útil em testes e clientes internos).
     *
     * @return array<string, string>
     */
    public function sign(
        string $method,
        string $path,
        string $rawBody,
        string $keyId,
        string $secret,
        ?int $timestamp = null,
        ?string $nonce = null,
    ): array {
        $ts = $timestamp ?? now()->utc()->timestamp;
        $nonceValue = $nonce ?? (string) Str::uuid();
        $contentSha256 = hash('sha256', $rawBody);
        $canonical = $this->canonicalString($method, $path, (string) $ts, $nonceValue, $contentSha256);
        $signature = hash_hmac('sha256', $canonical, $secret);

        return [
            self::HEADER_KEY_ID => $keyId,
            self::HEADER_TIMESTAMP => (string) $ts,
            self::HEADER_NONCE => $nonceValue,
            self::HEADER_CONTENT_SHA256 => $contentSha256,
            self::HEADER_SIGNATURE => $signature,
        ];
    }

    /**
     * Valida requisição assinada. Retorna ['ok' => bool, 'error' => ?string].
     *
     * @return array{ok: bool, error: ?string}
     */
    public function verifyRequest(Request $request): array
    {
        $keyId = trim((string) $request->header(self::HEADER_KEY_ID, ''));
        $timestamp = trim((string) $request->header(self::HEADER_TIMESTAMP, ''));
        $nonce = trim((string) $request->header(self::HEADER_NONCE, ''));
        $contentSha = strtolower(trim((string) $request->header(self::HEADER_CONTENT_SHA256, '')));
        $signature = strtolower(trim((string) $request->header(self::HEADER_SIGNATURE, '')));

        if ($keyId === '' || $timestamp === '' || $nonce === '' || $contentSha === '' || $signature === '') {
            return ['ok' => false, 'error' => 'missing_signature_headers'];
        }

        if (! ctype_digit($timestamp)) {
            return ['ok' => false, 'error' => 'invalid_timestamp'];
        }

        if (strlen($nonce) < 16 || strlen($nonce) > 128) {
            return ['ok' => false, 'error' => 'invalid_nonce'];
        }

        $maxSkew = (int) config('integration_hub.internal_auth.max_clock_skew_seconds', 300);
        $nowTs = now()->utc()->timestamp;
        if (abs($nowTs - (int) $timestamp) > $maxSkew) {
            return ['ok' => false, 'error' => 'timestamp_out_of_window'];
        }

        $secret = $this->resolveSecret($keyId);
        if ($secret === null) {
            return ['ok' => false, 'error' => 'unknown_key_id'];
        }

        $rawBody = (string) $request->getContent();
        $expectedBodyHash = hash('sha256', $rawBody);
        if (! hash_equals($expectedBodyHash, $contentSha)) {
            return ['ok' => false, 'error' => 'content_hash_mismatch'];
        }

        $path = '/'.ltrim($request->path(), '/');
        $canonical = $this->canonicalString($request->method(), $path, $timestamp, $nonce, $contentSha);
        $expectedSig = hash_hmac('sha256', $canonical, $secret);

        if (! hash_equals($expectedSig, $signature)) {
            return ['ok' => false, 'error' => 'invalid_signature'];
        }

        $nonceTtl = (int) config('integration_hub.internal_auth.nonce_ttl_seconds', 600);
        $cacheKey = 'integration_hub:nonce:'.hash('sha256', $keyId.':'.$nonce);
        if (! Cache::add($cacheKey, 1, now()->addSeconds($nonceTtl))) {
            return ['ok' => false, 'error' => 'replay_detected'];
        }

        return ['ok' => true, 'error' => null];
    }

    private function resolveSecret(string $keyId): ?string
    {
        $currentKeyId = (string) config('integration_hub.internal_auth.key_id', '');
        $currentSecret = (string) config('integration_hub.internal_auth.secret', '');
        if ($currentKeyId !== '' && $currentSecret !== '' && hash_equals($currentKeyId, $keyId)) {
            return $currentSecret;
        }

        $prevKeyId = (string) config('integration_hub.internal_auth.previous_key_id', '');
        $prevSecret = (string) config('integration_hub.internal_auth.previous_secret', '');
        if ($prevKeyId !== '' && $prevSecret !== '' && hash_equals($prevKeyId, $keyId)) {
            return $prevSecret;
        }

        return null;
    }

    private function canonicalString(
        string $method,
        string $path,
        string $timestamp,
        string $nonce,
        string $contentSha256,
    ): string {
        return strtoupper($method)."\n".$path."\n".$timestamp."\n".$nonce."\n".$contentSha256;
    }
}
