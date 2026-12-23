<?php

declare(strict_types=1);

namespace App\Application\Movimentacao\UseCases;

use App\Application\Movimentacao\DTOs\RegistrarAprovacaoExtraInput;
use App\Application\Movimentacao\Support\AprovacaoExtraAutorizacao;
use App\Domain\Movimentacao\Contracts\AprovacaoExtraConfigRepository;
use App\Domain\Movimentacao\Contracts\MovimentacaoAprovacaoRepository;
use App\Domain\Movimentacao\Enums\StatusAprovacao;
use App\Domain\Movimentacao\Exceptions\AprovacaoExtraNaoConfiguradaException;
use App\Domain\Movimentacao\Exceptions\AprovadorNaoAutorizadoException;
use App\Domain\Movimentacao\Exceptions\SolicitacaoMovimentacaoNaoEncontradaException;
use App\Domain\Movimentacao\ValueObjects\DecisaoAprovacao;
use App\Domain\Shared\Contracts\TransactionManager;

final class RegistrarAprovacaoExtraUseCase
{
    public function __construct(
        private readonly AprovacaoExtraConfigRepository $configRepository,
        private readonly MovimentacaoAprovacaoRepository $repository,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(RegistrarAprovacaoExtraInput $input): void
    {
        $status = StatusAprovacao::fromInput($input->status);
        $decisao = new DecisaoAprovacao($status, $input->aprovadorId, $input->observacao);

        $config = $this->configRepository->buscarAtiva($input->tenantId, $input->tipo);
        if ($config === null) {
            throw new AprovacaoExtraNaoConfiguradaException('Não existe configuração de aprovação extra ativa');
        }

        if (! AprovacaoExtraAutorizacao::usuarioPodeAprovar(
            $this->configRepository,
            $config,
            $input->tenantId,
            $input->aprovadorId,
        )) {
            throw new AprovadorNaoAutorizadoException('Você não tem permissão para aprovar esta solicitação');
        }

        $atualizado = (bool) $this->transactions->executar(
            fn (): bool => $this->repository->registrarAprovacaoExtra(
                $input->tipo,
                $input->solicitacaoId,
                $decisao,
                $input->tenantId,
            )
        );

        if (! $atualizado) {
            throw new SolicitacaoMovimentacaoNaoEncontradaException('Solicitação não encontrada para esta empresa.');
        }
    }
}
