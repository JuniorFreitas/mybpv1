<?php

declare(strict_types=1);

namespace App\Application\Identidade\UseCases;

use App\Application\Identidade\DTOs\SalvarPapelInput;
use App\Domain\Identidade\Contracts\PapelRepository;
use App\Domain\Identidade\Exceptions\PapelNaoEncontradoException;
use App\Domain\Identidade\ValueObjects\DadosPapel;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;

final class AtualizarPapelUseCase
{
    public function __construct(
        private readonly PapelRepository $repository,
        private readonly ResolverHabilidadesPapelUseCase $resolverHabilidades,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function executar(TenantId $tenantId, int $papelId, SalvarPapelInput $input): void
    {
        $snapshot = $this->repository->buscarPorIdNoTenant($tenantId, $papelId);

        if ($snapshot === null) {
            throw new PapelNaoEncontradoException('Papel não encontrado.');
        }

        $snapshot->validarMutavelNoTenant($tenantId);

        $dados = DadosPapel::criar($input->nome, $input->descricao, $input->ativo, $input->email);
        $habilidadeIds = $this->resolverHabilidades->executar($tenantId, $input->listaDeHabilidades);

        $this->transactionManager->executar(function () use ($tenantId, $papelId, $dados, $habilidadeIds): void {
            $this->repository->atualizarComHabilidades($tenantId, $papelId, $dados, $habilidadeIds);
        });
    }
}
