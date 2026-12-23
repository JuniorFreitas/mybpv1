<?php

declare(strict_types=1);

namespace App\Application\Treinamento\UseCases;

use App\Application\Treinamento\DTOs\SalvarPadraoTreinamentoInput;
use App\Application\Treinamento\Support\ValidadorReferenciasPadraoTreinamento;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Domain\Treinamento\Contracts\PadraoTreinamentoRepository;
use App\Domain\Treinamento\Services\GeradorSlugPadraoTreinamento;
use App\Domain\Treinamento\ValueObjects\DadosPadraoTreinamento;

final class CriarPadraoTreinamentoUseCase
{
    public function __construct(
        private readonly PadraoTreinamentoRepository $repository,
        private readonly ValidadorReferenciasPadraoTreinamento $validador,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function executar(TenantId $tenantId, SalvarPadraoTreinamentoInput $input): int
    {
        $dados = DadosPadraoTreinamento::criar(
            nome: $input->nome,
            ativo: $input->ativo,
            temCarteira: $input->temCarteira,
            carteiraId: $input->carteiraTreinamentoId,
            temEtiquetaBloqueio: $input->temEtiquetaBloqueio,
            etiquetaId: $input->etiquetaBloqueioId,
            lotacoesRaw: $input->lotacoes,
            vencimentoIdsRaw: $input->vencimentoIds,
        );

        $this->validador->validar($tenantId, $dados);

        return $this->transactionManager->executar(function () use ($tenantId, $dados): int {
            $slug = GeradorSlugPadraoTreinamento::gerarUnico(
                $dados->nome,
                fn (string $candidato): bool => $this->repository->slugExisteNoTenant($tenantId, $candidato),
            );

            return $this->repository->criar($tenantId, $dados, $slug);
        });
    }
}
