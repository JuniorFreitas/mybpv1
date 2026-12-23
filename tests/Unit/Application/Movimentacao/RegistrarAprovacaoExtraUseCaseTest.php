<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Movimentacao;

use App\Application\Movimentacao\DTOs\RegistrarAprovacaoExtraInput;
use App\Application\Movimentacao\UseCases\RegistrarAprovacaoExtraUseCase;
use App\Domain\Movimentacao\Contracts\AprovacaoExtraConfigRepository;
use App\Domain\Movimentacao\Contracts\MovimentacaoAprovacaoRepository;
use App\Domain\Movimentacao\Entities\ConfiguracaoAprovacaoExtra;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Movimentacao\Exceptions\AprovacaoExtraNaoConfiguradaException;
use App\Domain\Movimentacao\Exceptions\AprovadorNaoAutorizadoException;
use App\Domain\Movimentacao\Exceptions\SolicitacaoMovimentacaoNaoEncontradaException;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class RegistrarAprovacaoExtraUseCaseTest extends TestCase
{
    #[Test]
    public function registra_aprovacao_extra_quando_usuario_autorizado_do_tenant(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $configRepo = $this->createStub(AprovacaoExtraConfigRepository::class);
        $configRepo->method('buscarAtiva')->willReturn(new ConfiguracaoAprovacaoExtra($tenant10, TipoMovimentacao::DEMISSAO, 'Diretoria', true, [77]));
        $configRepo->method('usuarioPertenceAoTenant')->willReturn(true);

        $movRepo = $this->createMock(MovimentacaoAprovacaoRepository::class);
        $movRepo->expects($this->once())
            ->method('registrarAprovacaoExtra')
            ->willReturn(true);

        $tx = new class implements TransactionManager
        {
            public function executar(callable $callback): mixed
            {
                return $callback();
            }
        };

        $useCase = new RegistrarAprovacaoExtraUseCase($configRepo, $movRepo, $tx);
        $useCase->handle(new RegistrarAprovacaoExtraInput($tenant10, TipoMovimentacao::DEMISSAO, 15, 77, 'aprovado', 'De acordo'));
    }

    #[Test]
    public function rejeita_quando_nao_ha_configuracao_ativa(): void
    {
        $configRepo = $this->createStub(AprovacaoExtraConfigRepository::class);
        $configRepo->method('buscarAtiva')->willReturn(null);

        $movRepo = $this->createMock(MovimentacaoAprovacaoRepository::class);
        $movRepo->expects($this->never())->method('registrarAprovacaoExtra');

        $tx = $this->createMock(TransactionManager::class);
        $tx->expects($this->never())->method('executar');

        $useCase = new RegistrarAprovacaoExtraUseCase($configRepo, $movRepo, $tx);

        $this->expectException(AprovacaoExtraNaoConfiguradaException::class);
        $useCase->handle(new RegistrarAprovacaoExtraInput(TenantId::fromInt(10), TipoMovimentacao::FERIAS, 15, 77, 'aprovado', null));
    }

    #[Test]
    public function rejeita_quando_aprovador_nao_tem_permissao(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $configRepo = $this->createStub(AprovacaoExtraConfigRepository::class);
        $configRepo->method('buscarAtiva')->willReturn(new ConfiguracaoAprovacaoExtra($tenant10, TipoMovimentacao::FERIAS, 'Diretoria', true, [1]));
        $configRepo->method('usuarioPertenceAoTenant')->willReturn(true);
        $configRepo->method('usuarioPossuiPrivilegioRhNoTenant')->willReturn(false);

        $movRepo = $this->createMock(MovimentacaoAprovacaoRepository::class);
        $movRepo->expects($this->never())->method('registrarAprovacaoExtra');

        $tx = $this->createStub(TransactionManager::class);

        $useCase = new RegistrarAprovacaoExtraUseCase($configRepo, $movRepo, $tx);

        $this->expectException(AprovadorNaoAutorizadoException::class);
        $useCase->handle(new RegistrarAprovacaoExtraInput($tenant10, TipoMovimentacao::FERIAS, 15, 77, 'aprovado', null));
    }

    #[Test]
    public function lanca_excecao_quando_solicitacao_nao_pertence_ao_tenant(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $configRepo = $this->createStub(AprovacaoExtraConfigRepository::class);
        $configRepo->method('buscarAtiva')->willReturn(new ConfiguracaoAprovacaoExtra($tenant10, TipoMovimentacao::VALOR_EXTRA, 'Diretoria', true, [77]));
        $configRepo->method('usuarioPertenceAoTenant')->willReturn(true);

        $movRepo = $this->createStub(MovimentacaoAprovacaoRepository::class);
        $movRepo->method('registrarAprovacaoExtra')->willReturn(false);

        $tx = new class implements TransactionManager
        {
            public function executar(callable $callback): mixed
            {
                return $callback();
            }
        };

        $useCase = new RegistrarAprovacaoExtraUseCase($configRepo, $movRepo, $tx);

        $this->expectException(SolicitacaoMovimentacaoNaoEncontradaException::class);
        $useCase->handle(new RegistrarAprovacaoExtraInput($tenant10, TipoMovimentacao::VALOR_EXTRA, 999, 77, 'reprovado', 'Não encontrado'));
    }
}
