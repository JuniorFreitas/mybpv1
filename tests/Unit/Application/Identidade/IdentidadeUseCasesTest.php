<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Identidade;

use App\Application\Identidade\DTOs\SalvarPapelInput;
use App\Application\Identidade\UseCases\AlternarStatusPapelUseCase;
use App\Application\Identidade\UseCases\AtualizarPapelUseCase;
use App\Application\Identidade\UseCases\CriarPapelUseCase;
use App\Application\Identidade\UseCases\ExcluirPapelUseCase;
use App\Application\Identidade\UseCases\ResolverHabilidadesPapelUseCase;
use App\Domain\Identidade\Contracts\PapelRepository;
use App\Domain\Identidade\Entities\PapelSnapshot;
use App\Domain\Identidade\Exceptions\PapelMasterProtegidoException;
use App\Domain\Identidade\Exceptions\PapelNaoEncontradoException;
use App\Domain\Identidade\ValueObjects\DadosPapel;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class IdentidadeUseCasesTest extends TestCase
{
    private function fakeTx(): TransactionManager
    {
        return new class implements TransactionManager
        {
            public function executar(callable $operacao): mixed
            {
                return $operacao();
            }
        };
    }

    #[Test]
    public function criar_papel_aplica_teto_master_e_executa_em_transacao(): void
    {
        $tenantId = TenantId::fromInt(10);
        $repo = $this->createMock(PapelRepository::class);
        $repo->method('listarIdsHabilidadesDoMasterNoTenant')->with($tenantId)->willReturn([2]);
        $repo->method('buscarIdHabilidadePorNome')->with('usuario_alterar-senha')->willReturn(1);
        $repo->expects($this->once())
            ->method('criarComHabilidades')
            ->with(
                $tenantId,
                $this->callback(fn (DadosPapel $d): bool => $d->nome === 'Analista RH' && $d->ativo === true),
                [2, 1],
            )
            ->willReturn(55);

        $resolver = new ResolverHabilidadesPapelUseCase($repo);
        $useCase = new CriarPapelUseCase($repo, $resolver, $this->fakeTx());

        $id = $useCase->executar($tenantId, SalvarPapelInput::fromArray(
            ['nome' => 'Analista RH', 'descricao' => 'Perfil RH', 'ativo' => true],
            [['id' => 2, 'acesso' => true], ['id' => 99, 'acesso' => true]],
        ));

        $this->assertSame(55, $id);
    }

    #[Test]
    public function atualizar_alternar_e_excluir_validam_tenant_e_master(): void
    {
        $tenantId = TenantId::fromInt(10);

        $repoOk = $this->createMock(PapelRepository::class);
        $repoOk->method('buscarPorIdNoTenant')->willReturn(new PapelSnapshot(5, $tenantId, 'RH', 'Desc', true, false));
        $repoOk->method('listarIdsHabilidadesDoMasterNoTenant')->willReturn([2]);
        $repoOk->method('buscarIdHabilidadePorNome')->willReturn(1);
        $repoOk->expects($this->once())->method('atualizarComHabilidades');
        $repoOk->expects($this->once())->method('alternarAtivo')->with($tenantId, 5)->willReturn(false);
        $repoOk->expects($this->once())->method('excluir')->with($tenantId, 5);

        $resolver = new ResolverHabilidadesPapelUseCase($repoOk);
        (new AtualizarPapelUseCase($repoOk, $resolver, $this->fakeTx()))->executar(
            $tenantId,
            5,
            SalvarPapelInput::fromArray(['nome' => 'RH Novo', 'descricao' => 'Desc Nova', 'ativo' => true], [['id' => 2, 'acesso' => true]])
        );
        $this->assertFalse((new AlternarStatusPapelUseCase($repoOk, $this->fakeTx()))->executar($tenantId, 5));
        (new ExcluirPapelUseCase($repoOk, $this->fakeTx()))->executar($tenantId, 5);

        // Inexistente -> PapelNaoEncontradoException
        $repoNull = $this->createStub(PapelRepository::class);
        $repoNull->method('buscarPorIdNoTenant')->willReturn(null);
        $resolverNull = new ResolverHabilidadesPapelUseCase($repoNull);

        foreach ([
            fn () => (new AtualizarPapelUseCase($repoNull, $resolverNull, $this->fakeTx()))->executar($tenantId, 9, SalvarPapelInput::fromArray(['nome' => 'Abc', 'descricao' => 'Def', 'ativo' => true])),
            fn () => (new AlternarStatusPapelUseCase($repoNull, $this->fakeTx()))->executar($tenantId, 9),
            fn () => (new ExcluirPapelUseCase($repoNull, $this->fakeTx()))->executar($tenantId, 9),
        ] as $call) {
            try {
                $call();
                $this->fail('Deveria lançar PapelNaoEncontradoException.');
            } catch (PapelNaoEncontradoException) {
                $this->assertTrue(true);
            }
        }

        // Master -> PapelMasterProtegidoException
        $repoMaster = $this->createStub(PapelRepository::class);
        $repoMaster->method('buscarPorIdNoTenant')->willReturn(new PapelSnapshot(1, $tenantId, 'Master', 'Desc', true, true));
        $this->expectException(PapelMasterProtegidoException::class);
        (new ExcluirPapelUseCase($repoMaster, $this->fakeTx()))->executar($tenantId, 1);
    }
}
