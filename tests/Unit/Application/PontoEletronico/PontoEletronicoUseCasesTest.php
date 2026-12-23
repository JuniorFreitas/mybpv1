<?php

declare(strict_types=1);

namespace Tests\Unit\Application\PontoEletronico;

use App\Application\PontoEletronico\DTOs\RegistrarBatidaPontoInput;
use App\Application\PontoEletronico\UseCases\ConsultarPeriodoPontoUseCase;
use App\Application\PontoEletronico\UseCases\RegistrarBatidaPontoUseCase;
use App\Domain\PontoEletronico\Contracts\FotoPontoStorage;
use App\Domain\PontoEletronico\Contracts\PontoEletronicoRepository;
use App\Domain\PontoEletronico\Entities\BatidaPontoRegistrada;
use App\Domain\PontoEletronico\Entities\PeriodoPontoAutorizado;
use App\Domain\PontoEletronico\Exceptions\EscalaPontoNaoVinculadaException;
use App\Domain\PontoEletronico\Exceptions\FotoPontoInvalidaException;
use App\Domain\PontoEletronico\Exceptions\PeriodoPontoNaoAutorizadoException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class PontoEletronicoUseCasesTest extends TestCase
{
    private const PNG_1X1_DATA_URI = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    #[Test]
    public function registra_batida_valida_e_limpa_foto_em_caso_de_falha_no_repositorio(): void
    {
        $esperada = new BatidaPontoRegistrada(10, 20, 'entrada', 30);

        $storage = $this->createMock(FotoPontoStorage::class);
        $storage->expects($this->once())->method('salvar')->willReturn('foto-abc.png');
        $storage->expects($this->once())->method('tamanhoBytes')->with('foto-abc.png')->willReturn(68);
        $storage->expects($this->never())->method('excluir');

        $repo = $this->createMock(PontoEletronicoRepository::class);
        $repo->expects($this->once())->method('registrarBatida')->willReturn($esperada);

        $useCase = new RegistrarBatidaPontoUseCase(
            $this->tenantContext(10, 55),
            $this->transactionManagerDireto(),
            $storage,
            $repo,
        );

        $res = $useCase->executar($this->inputValido());
        $this->assertSame('entrada', $res->tipoBatida());

        // Falha no DB remove a foto gravada
        $storageRollback = $this->createMock(FotoPontoStorage::class);
        $storageRollback->expects($this->once())->method('salvar')->willReturn('foto-rollback.png');
        $storageRollback->expects($this->once())->method('tamanhoBytes')->willReturn(68);
        $storageRollback->expects($this->once())->method('excluir')->with('foto-rollback.png');

        $repoErro = $this->createStub(PontoEletronicoRepository::class);
        $repoErro->method('registrarBatida')->willThrowException(new RuntimeException('DB offline'));

        $useCaseErro = new RegistrarBatidaPontoUseCase(
            $this->tenantContext(10, 55),
            $this->transactionManagerDireto(),
            $storageRollback,
            $repoErro,
        );

        $this->expectException(RuntimeException::class);
        $useCaseErro->executar($this->inputValido());
    }

    #[Test]
    public function bloqueia_sem_escala_ou_foto_invalida_antes_de_storage_ou_transacao(): void
    {
        $storage = $this->createMock(FotoPontoStorage::class);
        $storage->expects($this->never())->method('salvar');

        $txCalls = 0;
        $tx = new class($txCalls) implements TransactionManager
        {
            public function __construct(private int &$calls) {}

            public function executar(callable $callback): mixed
            {
                $this->calls++;

                return $callback();
            }
        };

        $useCase = new RegistrarBatidaPontoUseCase(
            $this->tenantContext(10, 55),
            $tx,
            $storage,
            $this->createStub(PontoEletronicoRepository::class),
        );

        try {
            $useCase->executar($this->inputValido(jornadaId: null));
            $this->fail('Esperava EscalaPontoNaoVinculadaException.');
        } catch (EscalaPontoNaoVinculadaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        try {
            $useCase->executar($this->inputValido(fotoDataUri: 'data:image/svg+xml;base64,PHN2Zy8+'));
            $this->fail('Esperava FotoPontoInvalidaException.');
        } catch (FotoPontoInvalidaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->assertSame(0, $txCalls);
    }

    #[Test]
    public function consultar_periodo_valida_autorizacao(): void
    {
        $autorizado = new PeriodoPontoAutorizado(7, 19, TenantId::fromInt(10), 55, 'Justificativa');

        $repo = $this->createMock(PontoEletronicoRepository::class);
        $repo->expects($this->once())
            ->method('buscarPeriodoAutorizado')
            ->with($this->callback(fn (TenantId $t) => $t->valor() === 10), 55, 7, 19)
            ->willReturn($autorizado);

        $useCase = new ConsultarPeriodoPontoUseCase($this->tenantContext(10, 55), $repo);
        $this->assertSame('Justificativa', $useCase->executar(7, 19)->justificativa());

        $repoNull = $this->createStub(PontoEletronicoRepository::class);
        $repoNull->method('buscarPeriodoAutorizado')->willReturn(null);

        $useCaseNegado = new ConsultarPeriodoPontoUseCase($this->tenantContext(10, 55), $repoNull);
        $this->expectException(PeriodoPontoNaoAutorizadoException::class);
        $useCaseNegado->executar(7, 999);
    }

    private function inputValido(?int $jornadaId = 3, ?string $fotoDataUri = self::PNG_1X1_DATA_URI): RegistrarBatidaPontoInput
    {
        return new RegistrarBatidaPontoInput(
            funcionarioId: 55,
            jornadaId: $jornadaId,
            ocorrenciaId: 2,
            duracaoJornadaMinutos: 480,
            configEmpresa: [
                'tipo_frequencia' => 'normal',
                'tempo_limite_falta' => 60,
                'tempo_limite_saida' => 30,
                'limite_tolerancia' => 10,
            ],
            fotoDataUri: (string) $fotoDataUri,
            latitude: '-23.5',
            longitude: '-46.6',
            dataIso: '2026-12-18',
            dataHoraIso: '2026-12-18 08:00:00',
        );
    }

    private function tenantContext(int $empresaId, int $usuarioId): TenantContext
    {
        $ctx = $this->createStub(TenantContext::class);
        $ctx->method('tenantIdAtual')->willReturn(TenantId::fromInt($empresaId));
        $ctx->method('usuarioIdAtual')->willReturn($usuarioId);

        return $ctx;
    }

    private function transactionManagerDireto(): TransactionManager
    {
        return new class implements TransactionManager
        {
            public function executar(callable $callback): mixed
            {
                return $callback();
            }
        };
    }
}
