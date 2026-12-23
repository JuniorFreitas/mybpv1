<?php

declare(strict_types=1);

namespace App\Domain\Afastamento\ValueObjects;

use InvalidArgumentException;

/**
 * Referência a um arquivo temporário recém-enviado a ser vinculado ao afastamento.
 */
final readonly class AnexoTemporarioRef
{
    public int $id;

    public string $chave;

    public function __construct(int $id, string $chave)
    {
        $chaveNormalizada = trim($chave);

        if ($id <= 0 || $chaveNormalizada === '') {
            throw new InvalidArgumentException('Referência de anexo temporário inválida.');
        }

        $this->id = $id;
        $this->chave = $chaveNormalizada;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function fromArray(array $dados): ?self
    {
        $id = isset($dados['id']) && is_numeric($dados['id']) ? (int) $dados['id'] : 0;
        $chave = isset($dados['chave']) && is_string($dados['chave']) ? trim($dados['chave']) : '';

        if ($id <= 0 || $chave === '') {
            return null;
        }

        return new self($id, $chave);
    }
}
