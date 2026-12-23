<?php

declare(strict_types=1);

namespace App\Application\Afastamento\UseCases;

use App\Application\Afastamento\DTOs\CadastrarAfastamentosInput;
use App\Application\Afastamento\Support\AfastamentoPersistHelper;
use App\Domain\Afastamento\Contracts\AfastamentoAnexoGateway;
use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Shared\Contracts\TransactionManager;

final class CadastrarAfastamentosUseCase
{
    public function __construct(
        private readonly AfastamentoRepository $repository,
        private readonly AfastamentoAnexoGateway $anexoGateway,
        private readonly TransactionManager $transactions,
    ) {}

    /**
     * @return list<int> IDs dos afastamentos criados
     */
    public function handle(CadastrarAfastamentosInput $input): array
    {
        $paraCriar = [];
        $feedbackIds = [];

        foreach ($input->itens as $item) {
            if (! $item->novo) {
                continue;
            }

            $feedbackId = $item->feedbackId ?? $input->feedbackIdRota ?? 0;
            $entidade = AfastamentoPersistHelper::montarParaCriar($item, $feedbackId, $input->usuarioId);
            $paraCriar[] = $entidade;
            $feedbackIds[$entidade->feedbackId] = true;
        }

        if ($paraCriar === []) {
            return [];
        }

        foreach (array_keys($feedbackIds) as $feedbackId) {
            if (! $this->repository->historicoPertenceAoTenant((int) $feedbackId, $input->tenantId)) {
                throw new HistoricoAfastamentoNaoEncontradoException('Histórico não encontrado para esta empresa.');
            }
        }

        return $this->transactions->executar(function () use ($paraCriar, $input): array {
            $criados = [];
            foreach ($paraCriar as $entidade) {
                $criados[] = AfastamentoPersistHelper::gravarNovoComAnexos(
                    $this->repository,
                    $this->anexoGateway,
                    $entidade,
                    $input->tenantId,
                );
            }

            return $criados;
        });
    }
}
