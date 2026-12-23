<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Movimentacao;

use App\Application\Movimentacao\DTOs\AprovarEmLoteInput;
use App\Application\Movimentacao\UseCases\AprovarMovimentacoesEmLoteUseCase;
use App\Domain\Movimentacao\Contracts\MovimentacaoAprovacaoRepository;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Movimentacao\Exceptions\AprovadorNaoAutorizadoException;
use App\Domain\Movimentacao\Exceptions\StatusAprovacaoInvalidoException;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AprovarMovimentacoesEmLoteUseCaseTest extends TestCase
{
    #[Test]
    public function aprova_lote_valido_dentro_da_transacao(): void
    {
        $repo = $this->createMock(MovimentacaoAprovacaoRepository::class);
        $repo->expects($this->once())
            ->method('atualizarStatusGestorEmLote')
            ->willReturn(2);

        $tx = new class implements TransactionManager
        {
            public int $execucoes = 0;

            public function executar(callable $callback): mixed
            {
                $this->execucoes++;

                return $callback();
            }
        };

        $useCase = new AprovarMovimentacoesEmLoteUseCase($repo, $tx);
        $qtd = $useCase->handle(new AprovarEmLoteInput(
            tenantId: TenantId::fromInt(10),
            tipo: TipoMovimentacao::DEMISSAO,
            aprovadorId: 50,
            status: 'aprovado',
            observacao: 'Ok',
            selecionados: [[1, 2]],
            aprovadorEhRh: true,
        ));

        $this->assertSame(2, $qtd);
        $this->assertSame(1, $tx->execucoes);
    }

    #[Test]
    public function retorna_zero_sem_abrir_transacao_quando_lote_esta_vazio(): void
    {
        $repo = $this->createMock(MovimentacaoAprovacaoRepository::class);
        $repo->expects($this->never())->method('atualizarStatusGestorEmLote');

        $tx = $this->createMock(TransactionManager::class);
        $tx->expects($this->never())->method('executar');

        $useCase = new AprovarMovimentacoesEmLoteUseCase($repo, $tx);
        $qtd = $useCase->handle(new AprovarEmLoteInput(
            tenantId: TenantId::fromInt(10),
            tipo: TipoMovimentacao::FERIAS,
            aprovadorId: 50,
            status: 'reprovado',
            observacao: null,
            selecionados: [],
        ));

        $this->assertSame(0, $qtd);
    }

    #[Test]
    public function recusa_o_lote_inteiro_se_houver_solicitacao_de_outro_gestor(): void
    {
        $repo = $this->createMock(MovimentacaoAprovacaoRepository::class);
        $repo->method('gestoresEscolhidos')->willReturn([50, 51]);
        $repo->expects($this->never())->method('atualizarStatusGestorEmLote');

        $tx = new class implements TransactionManager
        {
            public function executar(callable $callback): mixed
            {
                return $callback();
            }
        };

        $this->expectException(AprovadorNaoAutorizadoException::class);

        (new AprovarMovimentacoesEmLoteUseCase($repo, $tx))->handle(new AprovarEmLoteInput(
            tenantId: TenantId::fromInt(10),
            tipo: TipoMovimentacao::DEMISSAO,
            aprovadorId: 50,
            status: 'aprovado',
            observacao: null,
            selecionados: [[1, 2]],
            aprovadorPodeAprovarPorGestor: true,
        ));
    }

    #[Test]
    public function rejeita_status_invalido_antes_da_transacao(): void
    {
        $repo = $this->createStub(MovimentacaoAprovacaoRepository::class);
        $tx = $this->createMock(TransactionManager::class);
        $tx->expects($this->never())->method('executar');

        $useCase = new AprovarMovimentacoesEmLoteUseCase($repo, $tx);

        $this->expectException(StatusAprovacaoInvalidoException::class);
        $useCase->handle(new AprovarEmLoteInput(
            tenantId: TenantId::fromInt(10),
            tipo: TipoMovimentacao::DEMISSAO,
            aprovadorId: 50,
            status: 'qualquer',
            observacao: null,
            selecionados: [[1]],
        ));
    }
}
