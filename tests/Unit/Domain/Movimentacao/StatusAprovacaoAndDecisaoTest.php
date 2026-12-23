<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Movimentacao;

use App\Domain\Movimentacao\Entities\ConfiguracaoAprovacaoExtra;
use App\Domain\Movimentacao\Enums\StatusAprovacao;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Movimentacao\Exceptions\AprovadorNaoAutorizadoException;
use App\Domain\Movimentacao\Exceptions\StatusAprovacaoInvalidoException;
use App\Domain\Movimentacao\ValueObjects\DecisaoAprovacao;
use App\Domain\Movimentacao\ValueObjects\LoteAprovacaoIds;
use App\Domain\Shared\ValueObjects\TenantId;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class StatusAprovacaoAndDecisaoTest extends TestCase
{
    #[Test]
    public function normaliza_e_valida_status_aprovacao(): void
    {
        $this->assertSame(StatusAprovacao::APROVADO, StatusAprovacao::fromInput('  APROVADO '));
        $this->assertSame(StatusAprovacao::REPROVADO, StatusAprovacao::fromInput('reprovado'));
        $this->assertNull(StatusAprovacao::tryFromInput(null));
        $this->assertNull(StatusAprovacao::tryFromInput('pendente'));

        $this->expectException(StatusAprovacaoInvalidoException::class);
        StatusAprovacao::fromInput('invalido');
    }

    #[Test]
    public function cria_decisao_de_aprovacao_e_rejeita_aprovador_invalido(): void
    {
        $data = new DateTimeImmutable('2026-12-18 10:15:00');
        $decisao = new DecisaoAprovacao(StatusAprovacao::APROVADO, 42, '  Ok  ', $data);

        $this->assertSame(StatusAprovacao::APROVADO, $decisao->status);
        $this->assertSame(42, $decisao->aprovadorId);
        $this->assertSame('Ok', $decisao->observacao);
        $this->assertSame('2026-12-18 10:15:00', $decisao->dataHoraBanco());

        $semObs = new DecisaoAprovacao(StatusAprovacao::REPROVADO, 42);
        $this->assertNull($semObs->observacao);

        $this->expectException(AprovadorNaoAutorizadoException::class);
        new DecisaoAprovacao(StatusAprovacao::APROVADO, 0);
    }

    #[Test]
    public function extrai_lote_de_ids_no_formato_aninhado_e_plano(): void
    {
        $aninhado = LoteAprovacaoIds::fromSelecionados([[10, '20', 10, 0, -5, 'abc']]);
        $this->assertSame([10, 20], $aninhado->ids());
        $this->assertFalse($aninhado->estaVazio());

        $plano = LoteAprovacaoIds::fromSelecionados([1, 2, 2]);
        $this->assertSame([1, 2], $plano->ids());

        $vazio = LoteAprovacaoIds::fromSelecionados([]);
        $this->assertSame([], $vazio->ids());
        $this->assertTrue($vazio->estaVazio());
    }

    #[Test]
    public function verifica_lista_autorizada_da_configuracao_de_aprovacao_extra(): void
    {
        $config = new ConfiguracaoAprovacaoExtra(
            tenantId: TenantId::fromInt(10),
            tipo: TipoMovimentacao::DEMISSAO,
            nomeAprovacao: 'Diretoria',
            ativo: true,
            usuariosAutorizados: [5, 9],
        );

        $this->assertTrue($config->usuarioNaListaAutorizada(5));
        $this->assertFalse($config->usuarioNaListaAutorizada(7));
        $this->assertFalse($config->usuarioNaListaAutorizada(0));

        $inativa = new ConfiguracaoAprovacaoExtra(TenantId::fromInt(10), TipoMovimentacao::FERIAS, 'Dir', false, [5]);
        $this->assertFalse($inativa->usuarioNaListaAutorizada(5));
    }
}
