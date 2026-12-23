<?php

declare(strict_types=1);

namespace App\Application\Treinamento\Support;

use App\Domain\Shared\ValueObjects\TenantId;
use App\Domain\Treinamento\Contracts\PadraoTreinamentoRepository;
use App\Domain\Treinamento\Exceptions\PadraoTreinamentoInvalidoException;
use App\Domain\Treinamento\ValueObjects\DadosPadraoTreinamento;

final class ValidadorReferenciasPadraoTreinamento
{
    public function __construct(private readonly PadraoTreinamentoRepository $repository) {}

    public function validar(TenantId $tenantId, DadosPadraoTreinamento $dados): void
    {
        if (
            $dados->carteiraTreinamentoId !== null
            && ! $this->repository->carteiraVisivelNoTenant($tenantId, $dados->carteiraTreinamentoId)
        ) {
            throw new PadraoTreinamentoInvalidoException(
                'Carteira inválida para esta empresa.',
                'carteira_treinamento_id',
            );
        }

        if (
            $dados->etiquetaBloqueioId !== null
            && ! $this->repository->etiquetaVisivelNoTenant($tenantId, $dados->etiquetaBloqueioId)
        ) {
            throw new PadraoTreinamentoInvalidoException(
                'Etiqueta inválida para esta empresa.',
                'etiqueta_bloqueio_id',
            );
        }

        $idsFiliais = $dados->idsFiliais();
        if ($idsFiliais !== []) {
            $validas = $this->repository->filtrarFiliaisAtivasDoTenant($tenantId, $idsFiliais);
            $faltantes = array_values(array_diff($idsFiliais, $validas));
            if ($faltantes !== []) {
                throw new PadraoTreinamentoInvalidoException(
                    "Filial {$faltantes[0]} não pertence a esta empresa.",
                    'lotacoes',
                );
            }
        }

        if ($dados->vencimentoIds !== []) {
            $validos = $this->repository->filtrarVencimentosDoTenant($tenantId, $dados->vencimentoIds);
            if (count($validos) !== count($dados->vencimentoIds)) {
                throw new PadraoTreinamentoInvalidoException(
                    'Um ou mais treinamentos não pertencem a esta empresa.',
                    'vencimento_ids',
                );
            }
        }
    }
}
