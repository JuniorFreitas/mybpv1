<?php

declare(strict_types=1);

namespace App\Domain\Afastamento\Entities;

use App\Domain\Afastamento\Exceptions\AfastamentoNaoEncontradoException;
use App\Domain\Afastamento\Exceptions\MotivoAfastamentoInvalidoException;
use App\Domain\Afastamento\ValueObjects\PeriodoAfastamento;

/**
 * Dados validados no domínio para atualização de um afastamento existente.
 */
final readonly class AfastamentoParaAtualizar
{
    public int $id;

    public string $motivo;

    public PeriodoAfastamento $periodo;

    public ?string $observacao;

    public function __construct(
        int $id,
        string $motivo,
        PeriodoAfastamento $periodo,
        ?string $observacao = null,
    ) {
        if ($id <= 0) {
            throw new AfastamentoNaoEncontradoException('Afastamento inválido para atualização.');
        }

        $motivoNormalizado = trim($motivo);
        if ($motivoNormalizado === '') {
            throw new MotivoAfastamentoInvalidoException('O motivo do afastamento é obrigatório.');
        }

        $this->id = $id;
        $this->motivo = $motivoNormalizado;
        $this->periodo = $periodo;
        $this->observacao = $observacao !== null ? trim($observacao) : null;
    }
}
