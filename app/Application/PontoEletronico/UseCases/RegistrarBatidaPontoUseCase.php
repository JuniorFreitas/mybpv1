<?php

declare(strict_types=1);

namespace App\Application\PontoEletronico\UseCases;

use App\Application\PontoEletronico\DTOs\RegistrarBatidaPontoInput;
use App\Domain\PontoEletronico\Contracts\FotoPontoStorage;
use App\Domain\PontoEletronico\Contracts\PontoEletronicoRepository;
use App\Domain\PontoEletronico\Entities\BatidaPontoRegistrada;
use App\Domain\PontoEletronico\Exceptions\EscalaPontoNaoVinculadaException;
use App\Domain\PontoEletronico\ValueObjects\CoordenadasPonto;
use App\Domain\PontoEletronico\ValueObjects\FotoPontoBase64;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;
use Throwable;

final class RegistrarBatidaPontoUseCase
{
    public function __construct(
        private TenantContext $tenantContext,
        private TransactionManager $transactionManager,
        private FotoPontoStorage $fotoStorage,
        private PontoEletronicoRepository $repository,
    ) {}

    public function executar(RegistrarBatidaPontoInput $input): BatidaPontoRegistrada
    {
        $tenantId = $this->tenantContext->tenantIdAtual();

        if ($input->jornadaId === null || $input->jornadaId <= 0) {
            throw new EscalaPontoNaoVinculadaException('Nenhuma escala de trabalhado vinculada ao funcionário');
        }

        $foto = FotoPontoBase64::fromDataUri($input->fotoDataUri);
        $coordenadas = CoordenadasPonto::fromRaw($input->latitude, $input->longitude);
        $nomeArquivo = $this->fotoStorage->salvar($foto);
        $tamanhoBytes = $this->fotoStorage->tamanhoBytes($nomeArquivo);

        try {
            return $this->transactionManager->executar(
                fn (): BatidaPontoRegistrada => $this->repository->registrarBatida(
                    $tenantId,
                    $input->funcionarioId,
                    $input->jornadaId,
                    (int) ($input->ocorrenciaId ?? 0),
                    $input->duracaoJornadaMinutos,
                    $input->configEmpresa,
                    $nomeArquivo,
                    $foto->extensao(),
                    $tamanhoBytes,
                    $coordenadas,
                    $input->dataIso,
                    $input->dataHoraIso,
                )
            );
        } catch (Throwable $e) {
            $this->fotoStorage->excluir($nomeArquivo);
            throw $e;
        }
    }
}
