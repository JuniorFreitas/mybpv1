<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Afastamento;

use App\Application\Afastamento\DTOs\ItemAfastamentoInput;
use App\Application\Afastamento\DTOs\SincronizarAfastamentosInput;
use App\Application\Afastamento\UseCases\SincronizarAfastamentosUseCase;
use App\Domain\Afastamento\Contracts\AfastamentoAnexoGateway;
use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Afastamento\Entities\AfastamentoParaAtualizar;
use App\Domain\Afastamento\Entities\AfastamentoParaCriar;
use App\Domain\Afastamento\Exceptions\AfastamentoNaoEncontradoException;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Afastamento\ValueObjects\AnexoTemporarioRef;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SincronizarAfastamentosUseCaseTest extends TestCase
{
    #[Test]
    public function atualiza_existentes_e_cria_novos_no_mesmo_lote(): void
    {
        $repo = new class implements AfastamentoRepository
        {
            /** @var list<AfastamentoParaAtualizar> */
            public array $atualizados = [];

            /** @var list<AfastamentoParaCriar> */
            public array $criados = [];

            public function historicoPertenceAoTenant(int $feedbackId, TenantId $tenantId): bool
            {
                return $feedbackId === 10 && $tenantId->valor() === 5;
            }

            public function buscarIdsExistentesNoHistorico(int $feedbackId, array $ids, TenantId $tenantId): array
            {
                return array_values(array_intersect([101], $ids));
            }

            public function criar(AfastamentoParaCriar $dados, TenantId $tenantId): int
            {
                $this->criados[] = $dados;

                return 202;
            }

            public function atualizar(int $feedbackId, AfastamentoParaAtualizar $dados, TenantId $tenantId): bool
            {
                $this->atualizados[] = $dados;

                return true;
            }

            public function carregarHistoricoComAfastamentos(int $feedbackId, TenantId $tenantId): ?array
            {
                return null;
            }
        };

        $gateway = new class implements AfastamentoAnexoGateway
        {
            public int $anexados = 0;

            public function anexarTemporario(int $afastamentoId, AnexoTemporarioRef $anexo, TenantId $tenantId, ?int $usuarioId): bool
            {
                $this->anexados++;

                return true;
            }

            public function excluirAnexoDoTenant(int $anexoId, TenantId $tenantId, ?int $usuarioId): bool
            {
                return true;
            }

            public function arquivoPertenceAoTenant(string $nomeArquivo, TenantId $tenantId): bool
            {
                return false;
            }
        };

        $tx = new class implements TransactionManager
        {
            public function executar(callable $callback): mixed
            {
                return $callback();
            }
        };

        $useCase = new SincronizarAfastamentosUseCase($repo, $gateway, $tx);
        $useCase->handle(new SincronizarAfastamentosInput(
            tenantId: TenantId::fromInt(5),
            feedbackId: 10,
            usuarioId: 77,
            itens: [
                ItemAfastamentoInput::fromArray([
                    'id' => 101,
                    'motivo' => 'Férias atualizadas',
                    'periodo' => '01/02/2026 até 10/02/2026',
                ]),
                ItemAfastamentoInput::fromArray([
                    'novo' => true,
                    'motivo' => 'Novo afastamento',
                    'periodo' => '15/02/2026 até 20/02/2026',
                    'anexos' => [['id' => 9, 'chave' => 'abc']],
                ]),
            ],
        ));

        $this->assertCount(1, $repo->atualizados);
        $this->assertSame(101, $repo->atualizados[0]->id);
        $this->assertCount(1, $repo->criados);
        $this->assertSame('Novo afastamento', $repo->criados[0]->motivo);
        $this->assertSame(1, $gateway->anexados);
    }

    #[Test]
    public function rejeita_quando_historico_nao_pertence_ao_tenant(): void
    {
        $repo = $this->createStub(AfastamentoRepository::class);
        $repo->method('historicoPertenceAoTenant')->willReturn(false);

        $gateway = $this->createStub(AfastamentoAnexoGateway::class);
        $tx = $this->createMock(TransactionManager::class);
        $tx->expects($this->never())->method('executar');

        $useCase = new SincronizarAfastamentosUseCase($repo, $gateway, $tx);

        $this->expectException(HistoricoAfastamentoNaoEncontradoException::class);

        $useCase->handle(new SincronizarAfastamentosInput(
            tenantId: TenantId::fromInt(5),
            feedbackId: 10,
            usuarioId: 77,
            itens: [
                ItemAfastamentoInput::fromArray([
                    'id' => 101,
                    'motivo' => 'Teste',
                    'periodo' => '01/02/2026 até 10/02/2026',
                ]),
            ],
        ));
    }

    #[Test]
    public function rejeita_quando_algum_id_editado_nao_pertence_ao_historico(): void
    {
        $repo = $this->createStub(AfastamentoRepository::class);
        $repo->method('historicoPertenceAoTenant')->willReturn(true);
        $repo->method('buscarIdsExistentesNoHistorico')->willReturn([101]);

        $gateway = $this->createStub(AfastamentoAnexoGateway::class);
        $tx = $this->createMock(TransactionManager::class);
        $tx->expects($this->never())->method('executar');

        $useCase = new SincronizarAfastamentosUseCase($repo, $gateway, $tx);

        $this->expectException(AfastamentoNaoEncontradoException::class);

        $useCase->handle(new SincronizarAfastamentosInput(
            tenantId: TenantId::fromInt(5),
            feedbackId: 10,
            usuarioId: 77,
            itens: [
                ItemAfastamentoInput::fromArray([
                    'id' => 101,
                    'motivo' => 'Meu',
                    'periodo' => '01/02/2026 até 10/02/2026',
                ]),
                ItemAfastamentoInput::fromArray([
                    'id' => 999,
                    'motivo' => 'De outro histórico',
                    'periodo' => '01/02/2026 até 10/02/2026',
                ]),
            ],
        ));
    }

    #[Test]
    public function lanca_excecao_se_repositorio_nao_conseguir_atualizar_registro(): void
    {
        $repo = $this->createStub(AfastamentoRepository::class);
        $repo->method('historicoPertenceAoTenant')->willReturn(true);
        $repo->method('buscarIdsExistentesNoHistorico')->willReturn([101]);
        $repo->method('atualizar')->willReturn(false);

        $gateway = $this->createStub(AfastamentoAnexoGateway::class);
        $tx = new class implements TransactionManager
        {
            public function executar(callable $callback): mixed
            {
                return $callback();
            }
        };

        $useCase = new SincronizarAfastamentosUseCase($repo, $gateway, $tx);

        $this->expectException(AfastamentoNaoEncontradoException::class);

        $useCase->handle(new SincronizarAfastamentosInput(
            tenantId: TenantId::fromInt(5),
            feedbackId: 10,
            usuarioId: 77,
            itens: [
                ItemAfastamentoInput::fromArray([
                    'id' => 101,
                    'motivo' => 'Meu',
                    'periodo' => '01/02/2026 até 10/02/2026',
                ]),
            ],
        ));
    }
}
