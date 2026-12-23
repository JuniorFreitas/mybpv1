<?php

declare(strict_types=1);

namespace App\Domain\SaudeOcupacional\ValueObjects;

final readonly class AnexoResultadoExameRef
{
    private function __construct(
        private int $id,
        private string $chave,
        private ?string $nome,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function tryFromArray(array $dados): ?self
    {
        $id = isset($dados['id']) ? (int) $dados['id'] : 0;
        $chave = isset($dados['chave']) ? trim((string) $dados['chave']) : '';

        if ($id <= 0 || $chave === '') {
            return null;
        }

        $nome = isset($dados['nome']) ? trim((string) $dados['nome']) : null;

        return new self($id, $chave, $nome === '' ? null : $nome);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function chave(): string
    {
        return $this->chave;
    }

    public function nome(): ?string
    {
        return $this->nome;
    }
}
