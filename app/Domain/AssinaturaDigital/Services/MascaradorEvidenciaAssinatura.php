<?php

declare(strict_types=1);

namespace App\Domain\AssinaturaDigital\Services;

final class MascaradorEvidenciaAssinatura
{
    public static function exibirCompleto(?bool $valor): bool
    {
        return $valor === null ? true : $valor;
    }

    public static function mascararCpf(?string $cpf, bool $exibirCompleto): ?string
    {
        if ($cpf === null || $cpf === '') {
            return null;
        }

        if ($exibirCompleto) {
            return $cpf;
        }

        return '***.***.***-**';
    }

    public static function mascararIp(?string $ip, bool $exibirCompleto): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        if ($exibirCompleto) {
            return $ip;
        }

        if (str_contains($ip, '.')) {
            $parts = explode('.', $ip);
            if (count($parts) === 4) {
                $parts[3] = '***';

                return implode('.', $parts);
            }
        }

        if (str_contains($ip, ':')) {
            $parts = explode(':', $ip);
            $count = count($parts);
            for ($i = max(0, $count - 4); $i < $count; $i++) {
                $parts[$i] = '****';
            }

            return implode(':', $parts);
        }

        return $ip;
    }
}
