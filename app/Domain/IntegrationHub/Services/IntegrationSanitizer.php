<?php

namespace App\Domain\IntegrationHub\Services;

use App\Domain\Support\SafeOutboundUrl;

final class IntegrationSanitizer
{
    private const SENSITIVE_KEYS = [
        'password',
        'senha',
        'secret',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'cookie',
        'set-cookie',
        'session_id',
        'api_key',
        'apikey',
        'credential',
        'credentials',
        'cpf',
        'cpf_raw',
    ];

    public function __construct(
        private readonly SafeOutboundUrl $safeOutboundUrl = new SafeOutboundUrl,
    ) {}

    public function sanitizeMessage(?string $message, int $maxLength = 500): ?string
    {
        if ($message === null) {
            return null;
        }

        $clean = trim($message);
        if ($clean === '') {
            return null;
        }

        // Mascara CPF com ou sem pontuação
        $clean = (string) preg_replace('/\b\d{3}\.?\d{3}\.?\d{3}-?\d{2}\b/', '***.***.***-**', $clean);

        // Mascara padrões comuns de Authorization/Bearer/Token/Password/Cookie
        $clean = (string) preg_replace(
            '/(authorization[:=]\s*(?:bearer\s+|basic\s+)?|bearer\s+|cookie[:=]\s*|set-cookie[:=]\s*|password[:=]\s*|senha[:=]\s*|token[:=]\s*|secret[:=]\s*)([^\s,;]+)/i',
            '$1[REDACTED]',
            $clean
        );

        if (mb_strlen($clean) > $maxLength) {
            $clean = mb_substr($clean, 0, $maxLength - 3).'...';
        }

        return $clean;
    }

    public function maskCpf(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value) ?? '';
        if (strlen($digits) !== 11) {
            return '***.***.***-**';
        }

        return sprintf('***.%s.***-%s', substr($digits, 3, 3), substr($digits, 9, 2));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function sanitizeArray(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);

            if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
                $result[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->sanitizeArray($value);

                continue;
            }

            if (is_string($value)) {
                $result[$key] = $this->sanitizeMessage($value, 1000);

                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Valida host/URL de saída contra allowlist do provider para mitigar SSRF.
     *
     * @param  string[]  $allowedHosts
     */
    public function isAllowedOutboundUrl(string $url, array $allowedHosts): bool
    {
        return $this->safeOutboundUrl->isAllowed($url, $allowedHosts, true, false);
    }
}
