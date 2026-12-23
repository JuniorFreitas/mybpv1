<?php

declare(strict_types=1);

namespace App\Domain\Identidade\ValueObjects;

use App\Domain\Identidade\Exceptions\PapelDadosInvalidosException;

final readonly class DadosPapel
{
    private function __construct(
        public string $nome,
        public string $descricao,
        public bool $ativo,
        public ?string $email,
    ) {}

    public static function criar(
        string $nome,
        string $descricao,
        bool $ativo,
        ?string $email = null,
    ): self {
        $nomeLimpo = trim($nome);
        $descricaoLimpa = trim($descricao);
        $emailLimpo = $email === null ? null : trim($email);

        if ($emailLimpo === '') {
            $emailLimpo = null;
        }

        if (mb_strlen($nomeLimpo) < 3) {
            throw new PapelDadosInvalidosException('Informe um nome com pelo menos 3 caracteres.');
        }

        if (mb_strlen($descricaoLimpa) < 3) {
            throw new PapelDadosInvalidosException('Informe uma descrição com pelo menos 3 caracteres.');
        }

        return new self(
            nome: $nomeLimpo,
            descricao: $descricaoLimpa,
            ativo: $ativo,
            email: $emailLimpo,
        );
    }
}
