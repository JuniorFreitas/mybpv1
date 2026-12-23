<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Movimentacao;

use App\Application\Movimentacao\UseCases\ConsultarStatusAprovacaoExtraUseCase;
use App\Domain\Movimentacao\Contracts\AprovacaoExtraConfigRepository;
use App\Domain\Movimentacao\Entities\ConfiguracaoAprovacaoExtra;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ConsultarStatusAprovacaoExtraUseCaseTest extends TestCase
{
    #[Test]
    public function retorna_desabilitado_quando_nao_ha_configuracao_ativa(): void
    {
        $repo = $this->createStub(AprovacaoExtraConfigRepository::class);
        $repo->method('buscarAtiva')->willReturn(null);

        $useCase = new ConsultarStatusAprovacaoExtraUseCase($repo);
        $out = $useCase->handle(TenantId::fromInt(10), TipoMovimentacao::VALOR_EXTRA, 101);

        $this->assertFalse($out->temAprovacaoExtra);
        $this->assertFalse($out->podeAprovarExtra);
        $this->assertSame('', $out->nomeAprovacaoExtra);
    }

    #[Test]
    public function bloqueia_usuario_na_lista_quando_nao_pertence_ao_tenant_nem_tem_privilegio_rh(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $repo = $this->createStub(AprovacaoExtraConfigRepository::class);
        $repo->method('buscarAtiva')->willReturn(new ConfiguracaoAprovacaoExtra(
            tenantId: $tenant10,
            tipo: TipoMovimentacao::VALOR_EXTRA,
            nomeAprovacao: 'Diretoria',
            ativo: true,
            usuariosAutorizados: [999],
        ));
        $repo->method('usuarioPertenceAoTenant')->willReturn(false);
        $repo->method('usuarioPossuiPrivilegioRhNoTenant')->willReturn(false);

        $useCase = new ConsultarStatusAprovacaoExtraUseCase($repo);
        $out = $useCase->handle($tenant10, TipoMovimentacao::VALOR_EXTRA, 999);

        $this->assertTrue($out->temAprovacaoExtra);
        $this->assertFalse($out->podeAprovarExtra);
        $this->assertSame('Diretoria', $out->nomeAprovacaoExtra);
    }

    #[Test]
    public function permite_para_usuario_autorizado_do_tenant_ou_com_privilegio_rh(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $repoLista = $this->createStub(AprovacaoExtraConfigRepository::class);
        $repoLista->method('buscarAtiva')->willReturn(new ConfiguracaoAprovacaoExtra($tenant10, TipoMovimentacao::INTERMITENTE_FIXO, 'Comitê', true, [101]));
        $repoLista->method('usuarioPertenceAoTenant')->willReturn(true);

        $outLista = (new ConsultarStatusAprovacaoExtraUseCase($repoLista))
            ->handle($tenant10, TipoMovimentacao::INTERMITENTE_FIXO, 101);
        $this->assertTrue($outLista->podeAprovarExtra);

        $repoRh = $this->createStub(AprovacaoExtraConfigRepository::class);
        $repoRh->method('buscarAtiva')->willReturn(new ConfiguracaoAprovacaoExtra($tenant10, TipoMovimentacao::INTERMITENTE_FIXO, 'Comitê', true, []));
        $repoRh->method('usuarioPossuiPrivilegioRhNoTenant')->willReturn(true);

        $outRh = (new ConsultarStatusAprovacaoExtraUseCase($repoRh))
            ->handle($tenant10, TipoMovimentacao::INTERMITENTE_FIXO, 102);
        $this->assertTrue($outRh->podeAprovarExtra);
    }
}
