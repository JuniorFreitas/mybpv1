<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Avaliacao;

use App\Domain\Avaliacao\Entities\AvaliacaoSnapshot;
use App\Domain\Avaliacao\Enums\StatusAvaliacao;
use App\Domain\Avaliacao\Exceptions\MotivoProrrogacaoInvalidoException;
use App\Domain\Avaliacao\Exceptions\PrazoAvaliacaoInvalidoException;
use App\Domain\Avaliacao\Exceptions\ReaberturaAvaliacaoNaoPermitidaException;
use App\Domain\Avaliacao\Exceptions\StatusAvaliacaoEncerradaImutavelException;
use App\Domain\Avaliacao\ValueObjects\DataPrazoAvaliacao;
use App\Domain\Avaliacao\ValueObjects\MotivoProrrogacaoAvaliacao;
use App\Domain\Shared\ValueObjects\TenantId;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AvaliacaoDomainTest extends TestCase
{
    #[Test]
    public function status_avaliacao_define_elegibilidade_de_reabertura(): void
    {
        $this->assertTrue(StatusAvaliacao::ENCERRADA->podeSerReaberta());
        $this->assertTrue(StatusAvaliacao::AGUARDANDO_INICIO->podeSerReaberta());
        $this->assertFalse(StatusAvaliacao::ABERTA->podeSerReaberta());
    }

    #[Test]
    public function motivo_prorrogacao_rejeita_vazio_e_curto_e_faz_trim(): void
    {
        $vo = MotivoProrrogacaoAvaliacao::fromString('   Prorrogação aprovada pelo RH.   ');
        $this->assertSame('Prorrogação aprovada pelo RH.', $vo->valor());

        try {
            MotivoProrrogacaoAvaliacao::fromString('   ');
            $this->fail('Deveria lançar exceção para motivo vazio.');
        } catch (MotivoProrrogacaoInvalidoException $e) {
            $this->assertSame('Informe o motivo da reabertura/prorrogação.', $e->getMessage());
        }

        try {
            MotivoProrrogacaoAvaliacao::fromString('curto');
            $this->fail('Deveria lançar exceção para motivo curto.');
        } catch (MotivoProrrogacaoInvalidoException $e) {
            $this->assertSame('O motivo deve ter pelo menos 10 caracteres.', $e->getMessage());
        }
    }

    #[Test]
    public function data_prazo_faz_parse_estrito_e_valida_limites(): void
    {
        $dataBr = DataPrazoAvaliacao::fromString('15/06/2026');
        $this->assertSame('15/06/2026', $dataBr->formatoBr());
        $this->assertSame('2026-06-15 00:00:00', $dataBr->formatoInicioDiaIso());
        $this->assertSame('2026-06-15 23:59:59', $dataBr->formatoFimDiaIso());

        $dataIso = DataPrazoAvaliacao::fromString('2026-06-15');
        $this->assertSame('15/06/2026', $dataIso->formatoBr());

        $dataDateTime = DataPrazoAvaliacao::fromString('2026-06-15 08:30:00');
        $this->assertSame('15/06/2026', $dataDateTime->formatoBr());

        $this->assertNull(DataPrazoAvaliacao::fromNullableString(null));
        $this->assertNull(DataPrazoAvaliacao::fromNullableString('   '));
        $this->assertSame('15/06/2026', DataPrazoAvaliacao::fromNullableString('2026-06-15')?->formatoBr());

        // Hoje é aceito se >= início
        $dataBr->validarComoNovaDataFim(
            new DateTimeImmutable('2026-06-15'),
            DataPrazoAvaliacao::fromString('2026-06-01')
        );

        // Passado rejeitado
        try {
            $dataBr->validarComoNovaDataFim(new DateTimeImmutable('2026-06-16'));
            $this->fail('Deveria rejeitar data no passado.');
        } catch (PrazoAvaliacaoInvalidoException $e) {
            $this->assertSame('A nova data fim deve ser hoje ou uma data futura.', $e->getMessage());
        }

        // Anterior à data início rejeitada
        try {
            $dataBr->validarComoNovaDataFim(
                new DateTimeImmutable('2026-06-01'),
                DataPrazoAvaliacao::fromString('2026-06-20')
            );
            $this->fail('Deveria rejeitar data anterior ao início.');
        } catch (PrazoAvaliacaoInvalidoException $e) {
            $this->assertSame('A nova data fim não pode ser anterior à data início.', $e->getMessage());
        }

        // Vazia rejeitada
        try {
            DataPrazoAvaliacao::fromString('   ');
            $this->fail('Deveria rejeitar data vazia.');
        } catch (PrazoAvaliacaoInvalidoException $e) {
            $this->assertSame('Informe a nova data fim do prazo.', $e->getMessage());
        }

        // Formato inválido / data inexistente rejeitada
        try {
            DataPrazoAvaliacao::fromString('31/02/2026');
            $this->fail('Deveria rejeitar 31/02/2026.');
        } catch (PrazoAvaliacaoInvalidoException $e) {
            $this->assertSame('Data do prazo inválida.', $e->getMessage());
        }
    }

    #[Test]
    public function snapshot_protege_status_encerrado_e_valida_reabertura(): void
    {
        $encerrada = new AvaliacaoSnapshot(
            id: 1,
            tenantId: TenantId::fromInt(10),
            status: StatusAvaliacao::ENCERRADA->value,
            dataInicioPrazoRaw: '2026-01-01 00:00:00',
            dataFimPrazoRaw: '2026-01-31 23:59:59',
        );

        $this->assertSame(StatusAvaliacao::ENCERRADA->value, $encerrada->validarAlteracaoManualStatus(null));
        $this->assertSame(
            StatusAvaliacao::ENCERRADA->value,
            $encerrada->validarAlteracaoManualStatus(StatusAvaliacao::ENCERRADA->value)
        );
        $encerrada->validarElegivelParaReabertura();

        try {
            $encerrada->validarAlteracaoManualStatus(StatusAvaliacao::ABERTA->value);
            $this->fail('Deveria impedir alteração manual de Encerrada para Aberta.');
        } catch (StatusAvaliacaoEncerradaImutavelException $e) {
            $this->assertSame(
                'Avaliação encerrada não pode ter o status alterado manualmente. Use Reabrir / Prorrogar.',
                $e->getMessage()
            );
        }

        $aberta = new AvaliacaoSnapshot(
            id: 2,
            tenantId: TenantId::fromInt(10),
            status: StatusAvaliacao::ABERTA->value,
            dataInicioPrazoRaw: null,
            dataFimPrazoRaw: null,
        );

        $this->assertSame(StatusAvaliacao::ENCERRADA->value, $aberta->validarAlteracaoManualStatus(StatusAvaliacao::ENCERRADA->value));

        $this->expectException(ReaberturaAvaliacaoNaoPermitidaException::class);
        $aberta->validarElegivelParaReabertura();
    }
}
