<?php

declare(strict_types=1);

namespace App\Application\Recrutamento\UseCases;

use App\Application\Recrutamento\DTOs\AprovarRequisicaoVagaInput;
use App\Domain\Recrutamento\Contracts\NotificadorRequisicaoVaga;
use App\Domain\Recrutamento\Contracts\RequisicaoVagaRepository;
use App\Domain\Recrutamento\Enums\DecisaoRequisicaoVaga;
use App\Domain\Recrutamento\Enums\EtapaAprovacaoRequisicaoVaga;
use App\Domain\Recrutamento\Exceptions\AprovacaoExtraRequisicaoNaoAutorizadaException;
use App\Domain\Recrutamento\Exceptions\AprovacaoExtraRequisicaoNaoConfiguradaException;
use App\Domain\Recrutamento\Exceptions\RequisicaoVagaNaoEncontradaException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class AprovarRequisicaoVagaUseCase
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TransactionManager $transactionManager,
        private readonly RequisicaoVagaRepository $repository,
        private readonly NotificadorRequisicaoVaga $notificador,
    ) {}

    public function executar(AprovarRequisicaoVagaInput $input): void
    {
        $tenantId = $this->tenantContext->tenantIdAtual();

        if ($input->requisicaoId <= 0) {
            throw new RequisicaoVagaNaoEncontradaException('Requisição de vaga não encontrada.');
        }

        $decisao = DecisaoRequisicaoVaga::fromInput($input->decisao);

        if ($input->etapa === EtapaAprovacaoRequisicaoVaga::EXTRA) {
            if (! $this->repository->configuracaoAprovacaoExtraAtiva($tenantId)) {
                throw new AprovacaoExtraRequisicaoNaoConfiguradaException('Não existe configuração de aprovação extra ativa');
            }

            if (! $this->repository->usuarioPodeAprovarExtra($tenantId, $input->usuarioId)) {
                throw new AprovacaoExtraRequisicaoNaoAutorizadaException('Você não tem permissão para aprovar esta solicitação');
            }
        }

        $this->transactionManager->executar(function () use ($tenantId, $input, $decisao): void {
            $estado = $this->repository->buscarEstadoAprovacaoNoTenant($tenantId, $input->requisicaoId);
            if ($estado === null) {
                throw new RequisicaoVagaNaoEncontradaException('Requisição de vaga não encontrada.');
            }

            if ($input->etapa === EtapaAprovacaoRequisicaoVaga::RH) {
                $estado->validarProntaParaRh($this->repository->configuracaoAprovacaoExtraAtiva($tenantId));
            }

            $this->repository->registrarAprovacao(
                $tenantId,
                $input->requisicaoId,
                $input->etapa,
                $decisao,
                $input->usuarioId,
                $input->observacao,
                $input->dataHoraIso,
            );
        });

        $this->notificador->notificar($tenantId, $input->requisicaoId);
    }
}
