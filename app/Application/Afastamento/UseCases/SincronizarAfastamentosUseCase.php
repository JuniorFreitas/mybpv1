<?php

declare(strict_types=1);

namespace App\Application\Afastamento\UseCases;

use App\Application\Afastamento\DTOs\SincronizarAfastamentosInput;
use App\Application\Afastamento\Support\AfastamentoPersistHelper;
use App\Domain\Afastamento\Contracts\AfastamentoAnexoGateway;
use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Afastamento\Entities\AfastamentoParaAtualizar;
use App\Domain\Afastamento\Exceptions\AfastamentoNaoEncontradoException;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Afastamento\ValueObjects\PeriodoAfastamento;
use App\Domain\Shared\Contracts\TransactionManager;

final class SincronizarAfastamentosUseCase
{
    public function __construct(
        private readonly AfastamentoRepository $repository,
        private readonly AfastamentoAnexoGateway $anexoGateway,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(SincronizarAfastamentosInput $input): void
    {
        if (! $this->repository->historicoPertenceAoTenant($input->feedbackId, $input->tenantId)) {
            throw new HistoricoAfastamentoNaoEncontradoException('Afastamento não encontrado neste histórico.');
        }

        $paraAtualizar = [];
        $paraCriar = [];
        $idsEditados = [];

        foreach ($input->itens as $item) {
            if ($item->id !== null) {
                $idsEditados[] = $item->id;
                $paraAtualizar[] = new AfastamentoParaAtualizar(
                    id: $item->id,
                    motivo: $item->motivo,
                    periodo: PeriodoAfastamento::fromStringBr($item->periodo),
                    observacao: $item->observacao,
                );

                continue;
            }

            $paraCriar[] = AfastamentoPersistHelper::montarParaCriar(
                $item,
                $input->feedbackId,
                $input->usuarioId,
            );
        }

        $idsUnicos = array_values(array_unique($idsEditados));
        if ($idsUnicos !== []) {
            $existentes = $this->repository->buscarIdsExistentesNoHistorico(
                $input->feedbackId,
                $idsUnicos,
                $input->tenantId,
            );
            if (count($existentes) !== count($idsUnicos)) {
                throw new AfastamentoNaoEncontradoException('Afastamento não encontrado neste histórico.');
            }
        }

        $this->transactions->executar(function () use ($paraAtualizar, $paraCriar, $input): void {
            foreach ($paraAtualizar as $entidade) {
                $atualizado = $this->repository->atualizar($input->feedbackId, $entidade, $input->tenantId);
                if (! $atualizado) {
                    throw new AfastamentoNaoEncontradoException('Afastamento não encontrado neste histórico.');
                }
            }

            foreach ($paraCriar as $entidade) {
                AfastamentoPersistHelper::gravarNovoComAnexos(
                    $this->repository,
                    $this->anexoGateway,
                    $entidade,
                    $input->tenantId,
                );
            }
        });
    }
}
