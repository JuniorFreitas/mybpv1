<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Cih;

use App\Application\Cih\DTOs\SalvarTipoCihInput;
use App\Application\Cih\UseCases\AlternarStatusTipoCihUseCase;
use App\Application\Cih\UseCases\AtualizarTipoCihUseCase;
use App\Application\Cih\UseCases\CriarTipoCihUseCase;
use App\Domain\Cih\Contracts\TipoCihRepository;
use App\Domain\Cih\Entities\TipoCihRegistro;
use App\Domain\Cih\Exceptions\TipoCihDuplicadoException;
use App\Domain\Cih\Exceptions\TipoCihNaoEncontradoException;
use App\Domain\Cih\ValueObjects\LabelTipoCih;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TipoCihUseCasesTest extends TestCase
{
    #[Test]
    public function criar_tipo_cih_cria_quando_nao_ha_duplicidade(): void
    {
        $tenantId = TenantId::fromInt(10);
        $esperado = new TipoCihRegistro(1, $tenantId, LabelTipoCih::fromString('Advertência'), true, true);

        $repo = $this->createMock(TipoCihRepository::class);
        $repo->expects($this->once())
            ->method('existeLabelNoTenant')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                $this->callback(fn (LabelTipoCih $l) => $l->valor() === 'Advertência'),
                null
            )
            ->willReturn(false);
        $repo->expects($this->once())
            ->method('criar')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                $this->callback(fn (LabelTipoCih $l) => $l->valor() === 'Advertência'),
                true
            )
            ->willReturn($esperado);

        $useCase = new CriarTipoCihUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo
        );

        $registro = $useCase->executar(new SalvarTipoCihInput('  Advertência  ', true));
        $this->assertSame(1, $registro->id());
        $this->assertTrue($registro->anexoObrigatorio());
    }

    #[Test]
    public function criar_tipo_cih_bloqueia_label_duplicado(): void
    {
        $repo = $this->createMock(TipoCihRepository::class);
        $repo->expects($this->once())->method('existeLabelNoTenant')->willReturn(true);
        $repo->expects($this->never())->method('criar');

        $useCase = new CriarTipoCihUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo
        );

        $this->expectException(TipoCihDuplicadoException::class);
        $useCase->executar(new SalvarTipoCihInput('Advertência'));
    }

    #[Test]
    public function atualizar_tipo_cih_atualiza_e_valida_id_e_duplicidade(): void
    {
        $tenantId = TenantId::fromInt(10);
        $esperado = new TipoCihRegistro(7, $tenantId, LabelTipoCih::fromString('Novo Rótulo'), true, false);

        $repo = $this->createMock(TipoCihRepository::class);
        $repo->expects($this->once())
            ->method('existeLabelNoTenant')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                $this->callback(fn (LabelTipoCih $l) => $l->valor() === 'Novo Rótulo'),
                7
            )
            ->willReturn(false);
        $repo->expects($this->once())
            ->method('atualizar')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                7,
                $this->callback(fn (LabelTipoCih $l) => $l->valor() === 'Novo Rótulo'),
                false
            )
            ->willReturn($esperado);

        $useCase = new AtualizarTipoCihUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo
        );

        $atualizado = $useCase->executar(7, new SalvarTipoCihInput('Novo Rótulo', false));
        $this->assertSame('Novo Rótulo', $atualizado->label()->valor());
    }

    #[Test]
    public function atualizar_tipo_cih_rejeita_id_invalido_e_duplicado(): void
    {
        $repo = $this->createStub(TipoCihRepository::class);
        $useCase = new AtualizarTipoCihUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo
        );

        try {
            $useCase->executar(0, new SalvarTipoCihInput('X'));
            $this->fail('Esperava TipoCihNaoEncontradoException para id <= 0.');
        } catch (TipoCihNaoEncontradoException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $repoDuplicado = $this->createMock(TipoCihRepository::class);
        $repoDuplicado->expects($this->once())->method('existeLabelNoTenant')->willReturn(true);
        $repoDuplicado->expects($this->never())->method('atualizar');

        $useCaseDup = new AtualizarTipoCihUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repoDuplicado
        );

        $this->expectException(TipoCihDuplicadoException::class);
        $useCaseDup->executar(5, new SalvarTipoCihInput('Duplicado'));
    }

    #[Test]
    public function alternar_status_tipo_cih_delega_e_rejeita_id_invalido(): void
    {
        $esperado = new TipoCihRegistro(
            9,
            TenantId::fromInt(10),
            LabelTipoCih::fromString('Suspensão'),
            false,
            false
        );

        $repo = $this->createMock(TipoCihRepository::class);
        $repo->expects($this->once())
            ->method('alternarAtivo')
            ->with($this->callback(fn (TenantId $t) => $t->valor() === 10), 9)
            ->willReturn($esperado);

        $useCase = new AlternarStatusTipoCihUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo
        );

        $resultado = $useCase->executar(9);
        $this->assertFalse($resultado->ativo());

        $this->expectException(TipoCihNaoEncontradoException::class);
        $useCase->executar(0);
    }

    private function tenantContext(int $empresaId): TenantContext
    {
        $ctx = $this->createStub(TenantContext::class);
        $ctx->method('tenantIdAtual')->willReturn(TenantId::fromInt($empresaId));
        $ctx->method('usuarioIdAtual')->willReturn(1);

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
