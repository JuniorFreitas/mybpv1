<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Identidade;

use App\Domain\Identidade\Entities\PapelSnapshot;
use App\Domain\Identidade\Exceptions\PapelDadosInvalidosException;
use App\Domain\Identidade\Exceptions\PapelMasterProtegidoException;
use App\Domain\Identidade\Exceptions\PapelNaoEncontradoException;
use App\Domain\Identidade\Services\FiltroHabilidadesPermitidas;
use App\Domain\Identidade\ValueObjects\DadosPapel;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class IdentidadeDomainTest extends TestCase
{
    #[Test]
    public function dados_papel_normaliza_e_valida_tamanho_minimo(): void
    {
        $dados = DadosPapel::criar('  RH Analista  ', '  Acesso ao módulo de RH  ', true, '   ');
        $this->assertSame('RH Analista', $dados->nome);
        $this->assertSame('Acesso ao módulo de RH', $dados->descricao);
        $this->assertTrue($dados->ativo);
        $this->assertNull($dados->email);

        $comEmail = DadosPapel::criar('Gestor', 'Gestão de equipe', false, '  gestor@ex.com  ');
        $this->assertSame('gestor@ex.com', $comEmail->email);

        try {
            DadosPapel::criar('ab', 'Descrição válida', true);
            $this->fail('Deveria rejeitar nome curto.');
        } catch (PapelDadosInvalidosException $e) {
            $this->assertSame('Informe um nome com pelo menos 3 caracteres.', $e->getMessage());
        }

        $this->expectException(PapelDadosInvalidosException::class);
        DadosPapel::criar('Nome válido', 'ok', true);
    }

    #[Test]
    public function snapshot_protege_tenant_e_papel_master(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $normal = new PapelSnapshot(1, $tenant10, 'RH', 'Desc', true, false);
        $normal->validarMutavelNoTenant($tenant10);

        try {
            $normal->validarMutavelNoTenant($tenant20);
            $this->fail('Deveria rejeitar outro tenant.');
        } catch (PapelNaoEncontradoException) {
            $this->assertTrue(true);
        }

        $master = new PapelSnapshot(2, $tenant10, 'Master', 'Desc', true, true);
        $this->expectException(PapelMasterProtegidoException::class);
        $master->validarMutavelNoTenant($tenant10);
    }

    #[Test]
    public function filtro_habilidades_extrai_marcadas_aplica_teto_master_e_inclui_obrigatoria(): void
    {
        $ids = FiltroHabilidadesPermitidas::extrairIdsMarcados([
            ['id' => 2, 'acesso' => true],
            ['id' => 3, 'acesso' => 'true'],
            ['id' => 4, 'acesso' => false],
            ['id' => 0, 'acesso' => true],
            'invalido',
            ['id' => 2, 'acesso' => true],
        ]);
        $this->assertSame([2, 3], $ids);

        // Teto master permite apenas [2], exclui [3], adiciona obrigatória [1]
        $filtradas = FiltroHabilidadesPermitidas::aplicarTetoMasterEObrigatoria([2, 3], [2], 1);
        $this->assertSame([2, 1], $filtradas);

        // Fail-closed: sem teto master retorna apenas obrigatória
        $failClosed = FiltroHabilidadesPermitidas::aplicarTetoMasterEObrigatoria([2, 3], [], 1);
        $this->assertSame([1], $failClosed);
    }
}
