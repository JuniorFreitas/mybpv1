<?php

declare(strict_types=1);

namespace App\Domain\Treinamento\ValueObjects;

use App\Domain\Treinamento\Exceptions\PadraoTreinamentoInvalidoException;

final readonly class LotacaoPadraoTreinamento
{
    private function __construct(
        public bool $isMatriz,
        public ?int $clienteFilialId,
        public string $lotacaoKey,
    ) {}

    public static function matriz(): self
    {
        return new self(
            isMatriz: true,
            clienteFilialId: null,
            lotacaoKey: 'matriz',
        );
    }

    public static function filial(int $clienteFilialId): self
    {
        if ($clienteFilialId <= 0) {
            throw new PadraoTreinamentoInvalidoException('Filial inválida na lista de lotações.', 'lotacoes');
        }

        return new self(
            isMatriz: false,
            clienteFilialId: $clienteFilialId,
            lotacaoKey: 'f:'.$clienteFilialId,
        );
    }

    /**
     * @return array{is_matriz: bool, cliente_filial_id: int|null, lotacao_key: string}
     */
    public function toArray(): array
    {
        return [
            'is_matriz' => $this->isMatriz,
            'cliente_filial_id' => $this->clienteFilialId,
            'lotacao_key' => $this->lotacaoKey,
        ];
    }
}
