<?php

namespace App\Support;

/**
 * Monta endereço completo no padrão dos documentos MyBP
 * e evita logradouro duplicado quando o complemento já traz a rua.
 */
final class EnderecoCompleto
{
    public static function montar(
        ?string $logradouro,
        ?string $numero,
        ?string $complemento,
        ?string $bairro,
        ?string $cep,
        ?string $municipio,
        ?string $uf
    ): string {
        $endereco = trim((string) $logradouro);
        $bairro = trim((string) $bairro);
        $cep = trim((string) $cep);
        $numeroTrim = trim((string) $numero);
        $numero = $numeroTrim !== '' ? $numeroTrim : 'S/N';
        $complemento = self::removerLogradouroDuplicadoNoComplemento(
            $endereco,
            trim((string) $complemento)
        );
        $municipio = trim((string) $municipio);
        $uf = trim((string) $uf);

        if ($complemento !== '') {
            return "{$endereco}, {$complemento}, {$numero}, {$bairro}, {$cep}, {$municipio}-{$uf}";
        }

        return "{$endereco}, {$numero}, {$bairro}, {$cep}, {$municipio}-{$uf}";
    }

    /**
     * Remove do complemento um prefixo que é só a mesma rua do logradouro
     * (ex.: "R ESTRELA DO MAR, QDA 08 LOTE 40" com logradouro "Rua Estrela do Mar").
     */
    public static function removerLogradouroDuplicadoNoComplemento(string $logradouro, string $complemento): string
    {
        if ($logradouro === '' || $complemento === '') {
            return $complemento;
        }

        $logNorm = self::normalizarTrechoRua($logradouro);
        if ($logNorm === '') {
            return $complemento;
        }

        $parts = preg_split('/,\s*/u', $complemento, 2);
        if ($parts === false || $parts === []) {
            return $complemento;
        }

        $primeiro = trim($parts[0]);
        if (self::normalizarTrechoRua($primeiro) !== $logNorm) {
            return $complemento;
        }

        return isset($parts[1]) ? trim($parts[1]) : '';
    }

    private static function normalizarTrechoRua(string $valor): string
    {
        $valor = mb_strtoupper(trim($valor));
        $valor = str_replace([',', '.', ';', '-'], ' ', $valor);
        $valor = preg_replace('/\s+/u', ' ', $valor) ?? $valor;
        $valor = preg_replace(
            '/^(RUA|R|AVENIDA|AV|TRAVESSA|TV|ALAMEDA|AL|RODOVIA|ROD|ESTRADA|EST|PRA[CÇ]A|PC)\s+/u',
            '',
            $valor
        ) ?? $valor;

        return trim($valor);
    }
}
