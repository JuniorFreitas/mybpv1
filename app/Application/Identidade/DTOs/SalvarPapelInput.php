<?php

declare(strict_types=1);

namespace App\Application\Identidade\DTOs;

final readonly class SalvarPapelInput
{
    /**
     * @param  array<int, mixed>  $listaDeHabilidades
     */
    public function __construct(
        public string $nome,
        public string $descricao,
        public bool $ativo,
        public ?string $email,
        public array $listaDeHabilidades,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     * @param  array<int, mixed>  $listaDeHabilidades
     */
    public static function fromArray(array $dados, array $listaDeHabilidades = []): self
    {
        return new self(
            nome: (string) ($dados['nome'] ?? ''),
            descricao: (string) ($dados['descricao'] ?? ''),
            ativo: (bool) ($dados['ativo'] ?? false),
            email: isset($dados['email']) ? (string) $dados['email'] : null,
            listaDeHabilidades: $listaDeHabilidades,
        );
    }
}
