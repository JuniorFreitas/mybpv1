<?php

declare(strict_types=1);

namespace App\Application\Treinamento\UseCases;

use App\Application\Treinamento\DTOs\SalvarPadraoTreinamentoInput;
use App\Application\Treinamento\Support\ValidadorReferenciasPadraoTreinamento;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Domain\Treinamento\Contracts\PadraoTreinamentoRepository;
use App\Domain\Treinamento\Exceptions\PadraoTreinamentoNaoEncontradoException;
use App\Domain\Treinamento\ValueObjects\DadosPadraoTreinamento;

final class AtualizarPadraoTreinamentoUseCase
{
    public function __construct(
        private readonly PadraoTreinamentoRepository $repository,
        private readonly ValidadorReferenciasPadraoTreinamento $validador,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function executar(TenantId $tenantId, int $padraoId, SalvarPadraoTreinamentoInput $input): void
    {
        if (! $this->repository->existeNoTenant($tenantId, $padraoId)) {
            throw new PadraoTreinamentoNaoEncontradoException('Padrão de treinamento não encontrado.');
        }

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

        $this->transactionManager->executar(function () use ($tenantId, $padraoId, $dados): void {
            $this->repository->atualizar($tenantId, $padraoId, $dados);
        });
    }
}
