<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Application\Anexo\UseCases\ValidarAcessoAnexoUseCase;
use App\Domain\Anexo\Exceptions\AnexoNaoAutorizadoException;
use App\Domain\Anexo\Exceptions\NomeArquivoInvalidoException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;

/**
 * Guard reutilizável para controllers legados que servem anexos via Arquivo::anexoShow/Download/Delete.
 */
trait ValidaAcessoAnexoTenant
{
    protected function garantirAcessoAnexoDisco(string $disco, mixed $arquivo): string
    {
        try {
            /** @var TenantContext $tenantContext */
            $tenantContext = app(TenantContext::class);
            /** @var ValidarAcessoAnexoUseCase $useCase */
            $useCase = app(ValidarAcessoAnexoUseCase::class);

            return $useCase->handle(
                (string) $arquivo,
                $disco,
                $tenantContext->tenantIdAtual(),
            )->valor();
        } catch (AnexoNaoAutorizadoException|NomeArquivoInvalidoException|TenantNaoResolvidoException) {
            abort(404);
        }
    }
}
