<?php

declare(strict_types=1);

namespace App\Application\Identidade\UseCases;

use App\Application\Identidade\DTOs\SalvarPapelInput;
use App\Domain\Identidade\Contracts\PapelRepository;
use App\Domain\Identidade\ValueObjects\DadosPapel;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;

final class CriarPapelUseCase
{
    public function __construct(
        private readonly PapelRepository $repository,
        private readonly ResolverHabilidadesPapelUseCase $resolverHabilidades,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function executar(TenantId $tenantId, SalvarPapelInput $input): int
    {
        $dados = DadosPapel::criar($input->nome, $input->descricao, $input->ativo, $input->email);
        $habilidadeIds = $this->resolverHabilidades->executar($tenantId, $input->listaDeHabilidades);

        return $this->transactionManager->executar(
            fn (): int => $this->repository->criarComHabilidades($tenantId, $dados, $habilidadeIds)
        );
    }
}
