<?php

declare(strict_types=1);

namespace App\Application\Afastamento\UseCases;

use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Shared\ValueObjects\TenantId;
use DateTimeImmutable;
use DateTimeZone;

final class ConsultarAfastamentosHistoricoUseCase
{
    public function __construct(
        private readonly AfastamentoRepository $repository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(int $feedbackId, TenantId $tenantId, ?string $dataReferenciaBr = null): array
    {
        $dados = $this->repository->carregarHistoricoComAfastamentos($feedbackId, $tenantId);
        if ($dados === null) {
            throw new HistoricoAfastamentoNaoEncontradoException('Histórico não encontrado para esta empresa.');
        }

        $dados['hoje'] = $dataReferenciaBr
            ?? (new DateTimeImmutable('now', new DateTimeZone('America/Fortaleza')))->format('d/m/Y');

        return $dados;
    }
}
