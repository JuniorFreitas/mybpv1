<?php

declare(strict_types=1);

namespace App\Application\Admissao\UseCases;

use App\Application\Admissao\DTOs\ResponderCartaOfertaRhInput;
use App\Domain\Admissao\Contracts\CartaOfertaDespachanteGateway;
use App\Domain\Admissao\Contracts\CartaOfertaRepository;
use App\Domain\Admissao\Enums\DecisaoRhCartaOferta;
use App\Domain\Admissao\Exceptions\CartaOfertaNaoEncontradaException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class ResponderCartaOfertaRhUseCase
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TransactionManager $transactionManager,
        private readonly CartaOfertaRepository $repository,
        private readonly CartaOfertaDespachanteGateway $despachante,
    ) {}

    public function executar(ResponderCartaOfertaRhInput $input): void
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $token = trim($input->token);

        if ($token === '') {
            throw new CartaOfertaNaoEncontradaException('Carta de oferta não encontrada!');
        }

        $carta = $this->repository->buscarPorTokenNoTenant($tenantId, $token);
        if ($carta === null) {
            throw new CartaOfertaNaoEncontradaException('Carta de oferta não encontrada!');
        }

        $carta->validarParaRespostaRh();
        $decisao = DecisaoRhCartaOferta::fromInput($input->resposta);

        $this->transactionManager->executar(function () use ($tenantId, $carta, $decisao, $input): void {
            $this->repository->registrarRespostaRh(
                $tenantId,
                $carta->id(),
                $decisao,
                $input->nomeUsuarioLog,
                $input->dataHoraIso,
            );

            if ($carta->ehOrigemSgi() && $decisao === DecisaoRhCartaOferta::ACEITO_RH) {
                $this->despachante->sincronizarSgiSeNecessario($input->integraSgiPayload);
            }
        });

        if ($decisao === DecisaoRhCartaOferta::ACEITO_RH) {
            $this->despachante->notificarPosAceiteRh($tenantId, $carta->id(), $input->usuarioId);
        }
    }
}
