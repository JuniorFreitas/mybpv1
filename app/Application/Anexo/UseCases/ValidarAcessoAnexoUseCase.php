<?php

declare(strict_types=1);

namespace App\Application\Anexo\UseCases;

use App\Domain\Anexo\Contracts\AnexoAcessoRepository;
use App\Domain\Anexo\Exceptions\AnexoNaoAutorizadoException;
use App\Domain\Anexo\ValueObjects\DiscoAnexo;
use App\Domain\Anexo\ValueObjects\NomeArquivoSeguro;
use App\Domain\Shared\ValueObjects\TenantId;

final class ValidarAcessoAnexoUseCase
{
    public function __construct(
        private readonly AnexoAcessoRepository $repository,
    ) {}

    public function handle(string $nomeArquivo, string $disco, TenantId $tenantId): NomeArquivoSeguro
    {
        $arquivoSeguro = NomeArquivoSeguro::fromString($nomeArquivo);
        $discoVo = DiscoAnexo::fromString($disco);

        if ($discoVo->ehDiscoPublico()) {
            return $arquivoSeguro;
        }

        if (! $this->repository->arquivoPertenceAoTenant($arquivoSeguro, $discoVo, $tenantId)) {
            throw new AnexoNaoAutorizadoException('Anexo não encontrado.');
        }

        return $arquivoSeguro;
    }
}
