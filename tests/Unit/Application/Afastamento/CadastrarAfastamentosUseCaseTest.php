<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Afastamento;

use App\Application\Afastamento\DTOs\CadastrarAfastamentosInput;
use App\Application\Afastamento\DTOs\ItemAfastamentoInput;
use App\Application\Afastamento\UseCases\CadastrarAfastamentosUseCase;
use App\Domain\Afastamento\Contracts\AfastamentoAnexoGateway;
use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Afastamento\Entities\AfastamentoParaAtualizar;
use App\Domain\Afastamento\Entities\AfastamentoParaCriar;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Afastamento\Exceptions\PeriodoAfastamentoInvalidoException;
use App\Domain\Afastamento\ValueObjects\AnexoTemporarioRef;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CadastrarAfastamentosUseCaseTest extends TestCase
{
    #[Test]
    public function cria_apenas_itens_novos_processando_anexos_dentro_da_transacao(): void
    {
        $repo = new class implements AfastamentoRepository
        {
            /** @var list<array{dados: AfastamentoParaCriar, tenant: int}> */
            public array $criados = [];

            public function historicoPertenceAoTenant(int $feedbackId, TenantId $tenantId): bool
            {
                return $feedbackId === 55 && $tenantId->valor() === 10;
            }

            public function buscarIdsExistentesNoHistorico(int $feedbackId, array $ids, TenantId $tenantId): array
            {
                return [];
            }

            public function criar(AfastamentoParaCriar $dados, TenantId $tenantId): int
            {
                $this->criados[] = ['dados' => $dados, 'tenant' => $tenantId->valor()];

                return 700 + count($this->criados);
            }

            public function atualizar(int $feedbackId, AfastamentoParaAtualizar $dados, TenantId $tenantId): bool
            {
                return false;
            }

            public function carregarHistoricoComAfastamentos(int $feedbackId, TenantId $tenantId): ?array
            {
                return null;
            }
        };

        $gateway = new class implements AfastamentoAnexoGateway
        {
            /** @var list<array{afastamento: int, id: int, chave: string, tenant: int, usuario: ?int}> */
            public array $anexados = [];

            /** @var list<array{id: int, tenant: int, usuario: ?int}> */
            public array $excluidos = [];

            public function anexarTemporario(int $afastamentoId, AnexoTemporarioRef $anexo, TenantId $tenantId, ?int $usuarioId): bool
            {
                $this->anexados[] = [
                    'afastamento' => $afastamentoId,
                    'id' => $anexo->id,
                    'chave' => $anexo->chave,
                    'tenant' => $tenantId->valor(),
                    'usuario' => $usuarioId,
                ];

                return true;
            }

            public function excluirAnexoDoTenant(int $anexoId, TenantId $tenantId, ?int $usuarioId): bool
            {
                $this->excluidos[] = [
                    'id' => $anexoId,
                    'tenant' => $tenantId->valor(),
                    'usuario' => $usuarioId,
                ];

                return true;
            }

            public function arquivoPertenceAoTenant(string $nomeArquivo, TenantId $tenantId): bool
            {
                return false;
            }
        };

        $tx = new class implements TransactionManager
        {
            public int $execucoes = 0;

            public function executar(callable $callback): mixed
            {
                $this->execucoes++;

                return $callback();
            }
        };

        $useCase = new CadastrarAfastamentosUseCase($repo, $gateway, $tx);

        $ids = $useCase->handle(new CadastrarAfastamentosInput(
            tenantId: TenantId::fromInt(10),
            feedbackIdRota: 55,
            usuarioId: 99,
            itens: [
                ItemAfastamentoInput::fromArray([
                    'novo' => false,
                    'motivo' => 'Ignorar',
                    'periodo' => '01/03/2026 até 05/03/2026',
                ]),
                ItemAfastamentoInput::fromArray([
                    'novo' => true,
                    'motivo' => 'Licença médica',
                    'observacao' => 'Obs',
                    'periodo' => '01/03/2026 até 05/03/2026',
                    'anexos' => [
                        ['id' => 11, 'chave' => 'ch-11'],
                        ['id' => 0, 'chave' => 'invalido'],
                    ],
                    'anexosDel' => [22],
                ]),
            ],
        ));

        $this->assertSame([701], $ids);
        $this->assertSame(1, $tx->execucoes);
        $this->assertCount(1, $repo->criados);
        $this->assertSame(55, $repo->criados[0]['dados']->feedbackId);
        $this->assertSame(10, $repo->criados[0]['tenant']);
        $this->assertSame([['id' => 22, 'tenant' => 10, 'usuario' => 99]], $gateway->excluidos);
        $this->assertSame([[
            'afastamento' => 701,
            'id' => 11,
            'chave' => 'ch-11',
            'tenant' => 10,
            'usuario' => 99,
        ]], $gateway->anexados);
    }

    #[Test]
    public function retorna_vazio_sem_abrir_transacao_quando_nao_ha_itens_novos(): void
    {
        $repo = $this->createStub(AfastamentoRepository::class);
        $gateway = $this->createStub(AfastamentoAnexoGateway::class);
        $tx = $this->createMock(TransactionManager::class);
        $tx->expects($this->never())->method('executar');

        $useCase = new CadastrarAfastamentosUseCase($repo, $gateway, $tx);

        $resultado = $useCase->handle(new CadastrarAfastamentosInput(
            tenantId: TenantId::fromInt(10),
            feedbackIdRota: 55,
            usuarioId: 99,
            itens: [
                ItemAfastamentoInput::fromArray([
                    'motivo' => 'Sem flag novo',
                    'periodo' => '01/03/2026 até 05/03/2026',
                ]),
            ],
        ));

        $this->assertSame([], $resultado);
    }

    #[Test]
    public function rejeita_quando_historico_pertence_a_outro_tenant(): void
    {
        $repo = $this->createMock(AfastamentoRepository::class);
        $repo->expects($this->once())
            ->method('historicoPertenceAoTenant')
            ->with(55, $this->callback(static fn (TenantId $t): bool => $t->valor() === 20))
            ->willReturn(false);

        $gateway = $this->createStub(AfastamentoAnexoGateway::class);
        $tx = $this->createMock(TransactionManager::class);
        $tx->expects($this->never())->method('executar');

        $useCase = new CadastrarAfastamentosUseCase($repo, $gateway, $tx);

        $this->expectException(HistoricoAfastamentoNaoEncontradoException::class);

        $useCase->handle(new CadastrarAfastamentosInput(
            tenantId: TenantId::fromInt(20),
            feedbackIdRota: null,
            usuarioId: 99,
            itens: [
                ItemAfastamentoInput::fromArray([
                    'novo' => true,
                    'feedback_id' => 55,
                    'motivo' => 'Licença',
                    'periodo' => '01/03/2026 até 05/03/2026',
                ]),
            ],
        ));
    }

    #[Test]
    public function rejeita_periodo_invalido_antes_de_persistir(): void
    {
        $repo = $this->createMock(AfastamentoRepository::class);
        $repo->expects($this->never())->method('criar');
        $gateway = $this->createStub(AfastamentoAnexoGateway::class);
        $tx = $this->createMock(TransactionManager::class);
        $tx->expects($this->never())->method('executar');

        $useCase = new CadastrarAfastamentosUseCase($repo, $gateway, $tx);

        $this->expectException(PeriodoAfastamentoInvalidoException::class);

        $useCase->handle(new CadastrarAfastamentosInput(
            tenantId: TenantId::fromInt(10),
            feedbackIdRota: 55,
            usuarioId: 99,
            itens: [
                ItemAfastamentoInput::fromArray([
                    'novo' => true,
                    'motivo' => 'Férias',
                    'periodo' => '15/03/2026 até 05/03/2026',
                ]),
            ],
        ));
    }
}
