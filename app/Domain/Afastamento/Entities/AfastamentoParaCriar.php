<?php

declare(strict_types=1);

namespace App\Domain\Afastamento\Entities;

use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Afastamento\Exceptions\MotivoAfastamentoInvalidoException;
use App\Domain\Afastamento\ValueObjects\AnexoTemporarioRef;
use App\Domain\Afastamento\ValueObjects\PeriodoAfastamento;

/**
 * Dados validados no domínio para criação de um novo afastamento.
 */
final readonly class AfastamentoParaCriar
{
    public int $feedbackId;

    public string $motivo;

    public PeriodoAfastamento $periodo;

    public ?string $observacao;

    public ?int $cadastradoPorId;

    /** @var list<AnexoTemporarioRef> */
    public array $anexos;

    /** @var list<int> */
    public array $anexosExcluirIds;

    /**
     * @param  list<AnexoTemporarioRef>  $anexos
     * @param  list<int>  $anexosExcluirIds
     */
    public function __construct(
        int $feedbackId,
        string $motivo,
        PeriodoAfastamento $periodo,
        ?string $observacao = null,
        ?int $cadastradoPorId = null,
        array $anexos = [],
        array $anexosExcluirIds = [],
    ) {
        if ($feedbackId <= 0) {
            throw new HistoricoAfastamentoNaoEncontradoException('Histórico de afastamento inválido.');
        }

        $motivoNormalizado = trim($motivo);
        if ($motivoNormalizado === '') {
            throw new MotivoAfastamentoInvalidoException('O motivo do afastamento é obrigatório.');
        }

        $this->feedbackId = $feedbackId;
        $this->motivo = $motivoNormalizado;
        $this->periodo = $periodo;
        $this->observacao = $observacao !== null ? trim($observacao) : null;
        $this->cadastradoPorId = $cadastradoPorId !== null && $cadastradoPorId > 0 ? $cadastradoPorId : null;
        $this->anexos = array_values(array_filter(
            $anexos,
            static fn ($item): bool => $item instanceof AnexoTemporarioRef
        ));
        $this->anexosExcluirIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, $anexosExcluirIds),
            static fn (int $id): bool => $id > 0
        )));
    }
}
