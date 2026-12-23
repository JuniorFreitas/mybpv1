<?php

declare(strict_types=1);

namespace App\Application\Avaliacao\UseCases;

use App\Application\Avaliacao\DTOs\ReabrirProrrogarAvaliacaoInput;
use App\Domain\Avaliacao\Contracts\AvaliacaoRepository;
use App\Domain\Avaliacao\Exceptions\AvaliacaoNaoEncontradaException;
use App\Domain\Avaliacao\ValueObjects\DataPrazoAvaliacao;
use App\Domain\Avaliacao\ValueObjects\MotivoProrrogacaoAvaliacao;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use DateTimeImmutable;

final class ReabrirProrrogarAvaliacaoUseCase
{
    public function __construct(
        private readonly AvaliacaoRepository $repository,
        private readonly TransactionManager $transactionManager,
    ) {}

    /**
     * @return array{prorrogacao_id: int, status_anterior: string, status_novo: string}
     */
    public function executar(
        TenantId $tenantId,
        int $avaliacaoId,
        int $usuarioId,
        ReabrirProrrogarAvaliacaoInput $input,
        ?DateTimeImmutable $agora = null,
    ): array {
        $motivo = MotivoProrrogacaoAvaliacao::fromString($input->motivo);
        $novaDataFim = DataPrazoAvaliacao::fromString($input->dataFimPrazo);

        $snapshot = $this->repository->buscarPorIdNoTenant($tenantId, $avaliacaoId);

        if ($snapshot === null) {
            throw new AvaliacaoNaoEncontradaException('Avaliação não encontrada.');
        }

        $snapshot->validarElegivelParaReabertura();

        $inicioPrazo = DataPrazoAvaliacao::fromNullableString($snapshot->dataInicioPrazoRaw);
        $novaDataFim->validarComoNovaDataFim($agora ?? new DateTimeImmutable('today'), $inicioPrazo);

        return $this->transactionManager->executar(
            fn (): array => $this->repository->reabrirEProrrogar(
                $tenantId,
                $avaliacaoId,
                $usuarioId,
                $motivo,
                $novaDataFim,
            )
        );
    }
}
