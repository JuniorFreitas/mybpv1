<?php

declare(strict_types=1);

namespace App\Domain\Treinamento\Services;

final class FormatadorLotacaoLabel
{
    public static function formatar(string $nome, string $cnpj): string
    {
        $nome = trim($nome);
        $cnpj = trim($cnpj);

        if ($nome !== '' && $cnpj !== '') {
            return "{$nome} - {$cnpj}";
        }

        if ($nome !== '') {
            return $nome;
        }

        return $cnpj !== '' ? $cnpj : 'Não informado';
    }
}
