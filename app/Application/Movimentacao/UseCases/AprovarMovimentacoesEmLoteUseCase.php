<?php

declare(strict_types=1);

namespace App\Application\Movimentacao\UseCases;

use App\Application\Movimentacao\DTOs\AprovarEmLoteInput;
use App\Domain\Movimentacao\Contracts\MovimentacaoAprovacaoRepository;
use App\Domain\Movimentacao\Enums\StatusAprovacao;
use App\Domain\Movimentacao\Services\AprovacaoGestor;
use App\Domain\Movimentacao\ValueObjects\DecisaoAprovacao;
use App\Domain\Movimentacao\ValueObjects\LoteAprovacaoIds;
use App\Domain\Shared\Contracts\TransactionManager;

final class AprovarMovimentacoesEmLoteUseCase
{
    public function __construct(
        private readonly MovimentacaoAprovacaoRepository $repository,
        private readonly TransactionManager $transactions,
    ) {}

    /**
     * @param  (callable(int, ?string, object): ?string)|null  $resolverObservacao
     */
    public function handle(AprovarEmLoteInput $input, ?callable $resolverObservacao = null): int
    {
        $status = StatusAprovacao::fromInput($input->status);
        $decisao = new DecisaoAprovacao($status, $input->aprovadorId, $input->observacao);
        $lote = LoteAprovacaoIds::fromSelecionados($input->selecionados);

        if ($lote->estaVazio()) {
            return 0;
        }

        return (int) $this->transactions->executar(function () use ($input, $lote, $decisao, $resolverObservacao): int {
            if ($input->tipo->exigeGestorEscolhido()) {
                AprovacaoGestor::garantir(
                    $input->aprovadorId,
                    $input->aprovadorEhRh,
                    $input->aprovadorPodeAprovarPorGestor,
                    $this->repository->gestoresEscolhidos($input->tipo, $lote, $input->tenantId),
                );
            }

            return $this->repository->atualizarStatusGestorEmLote(
                $input->tipo,
                $lote,
                $decisao,
                $input->tenantId,
                $resolverObservacao,
            );
        });
    }
}
