<?php

declare(strict_types=1);

namespace App\Application\Cih\UseCases;

use App\Application\Cih\DTOs\AprovarCihInput;
use App\Domain\Cih\Contracts\CihAprovacaoRepository;
use App\Domain\Cih\Contracts\NotificadorAprovacaoCih;
use App\Domain\Cih\Entities\AprovacaoCihResultado;
use App\Domain\Cih\Exceptions\AprovacaoCihNaoAutorizadaException;
use App\Domain\Cih\Exceptions\CihNaoEncontradoException;
use App\Domain\Cih\ValueObjects\DecisaoAprovacaoCih;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class AprovarCihUseCase
{
    public function __construct(
        private TenantContext $tenantContext,
        private TransactionManager $transactionManager,
        private CihAprovacaoRepository $repository,
        private NotificadorAprovacaoCih $notificador,
    ) {}

    public function executar(AprovarCihInput $input): AprovacaoCihResultado
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $decisao = DecisaoAprovacaoCih::fromRaw(
            $input->status,
            $input->obsAprovacao,
            $input->respostaRh,
            $input->obsRh,
        );

        if ($decisao->ehEtapaRh() && ! $input->podeAprovarComoRh) {
            throw new AprovacaoCihNaoAutorizadaException('Sem permissão para aprovação pelo RH.');
        }

        if (
            $decisao->ehEtapaGestor()
            && ! $input->podeAprovarComoAdmin
            && ($input->cihGestorId === null || $input->cihGestorId !== $input->usuarioId)
        ) {
            throw new AprovacaoCihNaoAutorizadaException('Você só pode aprovar CIH sob sua responsabilidade.');
        }

        if ($input->cihId <= 0) {
            throw new CihNaoEncontradoException('CIH não encontrada.');
        }

        $resultado = $this->transactionManager->executar(
            fn (): AprovacaoCihResultado => $this->repository->registrarAprovacao(
                $tenantId,
                $input->cihId,
                $input->usuarioId,
                $decisao,
                $input->dataHoraIso,
            )
        );

        $this->notificador->notificar($resultado, $input->modeloCihConfig);

        return $resultado;
    }
}
