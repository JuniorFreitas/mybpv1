<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Cih;

use App\Application\Cih\DTOs\AprovarCihInput;
use App\Application\Cih\UseCases\AprovarCihUseCase;
use App\Domain\Cih\Contracts\CihAprovacaoRepository;
use App\Domain\Cih\Contracts\NotificadorAprovacaoCih;
use App\Domain\Cih\Entities\AprovacaoCihResultado;
use App\Domain\Cih\Enums\EtapaAprovacaoCih;
use App\Domain\Cih\Exceptions\AprovacaoCihNaoAutorizadaException;
use App\Domain\Cih\Exceptions\CihNaoEncontradoException;
use App\Domain\Cih\ValueObjects\DecisaoAprovacaoCih;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AprovarCihUseCaseTest extends TestCase
{
    #[Test]
    public function aprova_como_gestor_e_notifica_apos_commit(): void
    {
        $resultado = new AprovacaoCihResultado(
            15,
            TenantId::fromInt(10),
            EtapaAprovacaoCih::GESTOR,
            'aprovado',
            22,
            '2026-12-18 11:00:00',
        );

        $repo = $this->createMock(CihAprovacaoRepository::class);
        $repo->expects($this->once())
            ->method('registrarAprovacao')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                15,
                22,
                $this->callback(fn (DecisaoAprovacaoCih $d) => $d->ehEtapaGestor() && $d->decisao() === 'aprovado'),
                '2026-12-18 11:00:00',
            )
            ->willReturn($resultado);

        $notificador = $this->createMock(NotificadorAprovacaoCih::class);
        $notificador->expects($this->once())
            ->method('notificar')
            ->with($resultado, 'centro_de_custo');

        $useCase = new AprovarCihUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo,
            $notificador,
        );

        $res = $useCase->executar(new AprovarCihInput(
            cihId: 15,
            usuarioId: 22,
            cihGestorId: 22,
            podeAprovarComoAdmin: false,
            podeAprovarComoRh: false,
            status: 'aprovado',
            obsAprovacao: 'Ok',
            respostaRh: null,
            obsRh: null,
            dataHoraIso: '2026-12-18 11:00:00',
            modeloCihConfig: 'centro_de_custo',
        ));

        $this->assertSame(EtapaAprovacaoCih::GESTOR, $res->etapa());
    }

    #[Test]
    public function admin_pode_aprovar_etapa_gestor_de_outro_gestor(): void
    {
        $resultado = new AprovacaoCihResultado(
            15,
            TenantId::fromInt(10),
            EtapaAprovacaoCih::GESTOR,
            'reprovado',
            99,
            '2026-12-18 11:00:00',
        );

        $repo = $this->createMock(CihAprovacaoRepository::class);
        $repo->expects($this->once())->method('registrarAprovacao')->willReturn($resultado);

        $notificador = $this->createMock(NotificadorAprovacaoCih::class);
        $notificador->expects($this->once())->method('notificar');

        $useCase = new AprovarCihUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo,
            $notificador,
        );

        $res = $useCase->executar(new AprovarCihInput(
            cihId: 15,
            usuarioId: 99,
            cihGestorId: 22,
            podeAprovarComoAdmin: true,
            podeAprovarComoRh: false,
            status: 'reprovado',
            obsAprovacao: 'Sem anexo',
            respostaRh: null,
            obsRh: null,
            dataHoraIso: '2026-12-18 11:00:00',
            modeloCihConfig: 'area',
        ));

        $this->assertSame('reprovado', $res->decisao());
    }

    #[Test]
    public function bloqueia_gestor_sem_responsabilidade_e_rh_sem_permissao_antes_de_transacao(): void
    {
        $repo = $this->createMock(CihAprovacaoRepository::class);
        $repo->expects($this->never())->method('registrarAprovacao');

        $notificador = $this->createMock(NotificadorAprovacaoCih::class);
        $notificador->expects($this->never())->method('notificar');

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

        $useCase = new AprovarCihUseCase($this->tenantContext(10), $tx, $repo, $notificador);

        try {
            $useCase->executar(new AprovarCihInput(
                cihId: 15,
                usuarioId: 88,
                cihGestorId: 22,
                podeAprovarComoAdmin: false,
                podeAprovarComoRh: false,
                status: 'aprovado',
                obsAprovacao: null,
                respostaRh: null,
                obsRh: null,
                dataHoraIso: '2026-12-18 11:00:00',
            ));
            $this->fail('Esperava AprovacaoCihNaoAutorizadaException para gestor diferente.');
        } catch (AprovacaoCihNaoAutorizadaException $e) {
            $this->assertSame('Você só pode aprovar CIH sob sua responsabilidade.', $e->getMessage());
        }

        try {
            $useCase->executar(new AprovarCihInput(
                cihId: 15,
                usuarioId: 22,
                cihGestorId: 22,
                podeAprovarComoAdmin: true,
                podeAprovarComoRh: false,
                status: null,
                obsAprovacao: null,
                respostaRh: 'aprovado',
                obsRh: 'bypass',
                dataHoraIso: '2026-12-18 11:00:00',
            ));
            $this->fail('Esperava AprovacaoCihNaoAutorizadaException para RH sem permissão.');
        } catch (AprovacaoCihNaoAutorizadaException $e) {
            $this->assertSame('Sem permissão para aprovação pelo RH.', $e->getMessage());
        }

        $this->assertSame(0, $txCalls);
    }

    #[Test]
    public function rejeita_cih_id_invalido(): void
    {
        $repo = $this->createMock(CihAprovacaoRepository::class);
        $repo->expects($this->never())->method('registrarAprovacao');

        $notificador = $this->createStub(NotificadorAprovacaoCih::class);

        $useCase = new AprovarCihUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo,
            $notificador,
        );

        $this->expectException(CihNaoEncontradoException::class);
        $useCase->executar(new AprovarCihInput(
            cihId: 0,
            usuarioId: 22,
            cihGestorId: 22,
            podeAprovarComoAdmin: false,
            podeAprovarComoRh: true,
            status: null,
            obsAprovacao: null,
            respostaRh: 'aprovado',
            obsRh: 'Ok',
            dataHoraIso: '2026-12-18 11:00:00',
        ));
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
