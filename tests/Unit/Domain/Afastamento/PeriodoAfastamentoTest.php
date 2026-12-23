<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Afastamento;

use App\Domain\Afastamento\Exceptions\PeriodoAfastamentoInvalidoException;
use App\Domain\Afastamento\ValueObjects\PeriodoAfastamento;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PeriodoAfastamentoTest extends TestCase
{
    #[Test]
    public function cria_periodo_valido_a_partir_de_string_br(): void
    {
        $periodo = PeriodoAfastamento::fromStringBr(' 05/02/2026 até 15/02/2026 ');

        $this->assertSame('2026-02-05', $periodo->dataInicioIso());
        $this->assertSame('2026-02-15', $periodo->dataFimIso());
        $this->assertSame('05/02/2026', $periodo->dataInicioBr());
        $this->assertSame('15/02/2026', $periodo->dataFimBr());
        $this->assertSame('05/02/2026 até 15/02/2026', $periodo->formatarBr());
        $this->assertSame(11, $periodo->quantidadeDias());
    }

    #[Test]
    public function cria_periodo_valido_a_partir_de_datas_do_banco_e_compara_igualdade(): void
    {
        $doBanco = PeriodoAfastamento::fromDatasBanco('2026-03-01 00:00:00', '2026-03-01');
        $daString = PeriodoAfastamento::fromStringBr('01/03/2026 até 01/03/2026');

        $this->assertSame(1, $doBanco->quantidadeDias());
        $this->assertTrue($doBanco->equals($daString));
    }

    #[Test]
    public function rejeita_string_sem_separador_ate(): void
    {
        $this->expectException(PeriodoAfastamentoInvalidoException::class);
        PeriodoAfastamento::fromStringBr('05/02/2026 - 15/02/2026');
    }

    #[Test]
    public function rejeita_data_inexistente_como_31_de_fevereiro(): void
    {
        $this->expectException(PeriodoAfastamentoInvalidoException::class);
        PeriodoAfastamento::fromStringBr('31/02/2026 até 05/03/2026');
    }

    #[Test]
    public function rejeita_data_vazia(): void
    {
        $this->expectException(PeriodoAfastamentoInvalidoException::class);
        PeriodoAfastamento::fromDatasBanco('', '2026-03-05');
    }

    #[Test]
    public function rejeita_data_inicial_maior_que_data_final_em_ambos_construtores(): void
    {
        try {
            PeriodoAfastamento::fromStringBr('10/03/2026 até 05/03/2026');
            $this->fail('Deveria rejeitar data inicial > data final em fromStringBr');
        } catch (PeriodoAfastamentoInvalidoException) {
        }

        $this->expectException(PeriodoAfastamentoInvalidoException::class);
        PeriodoAfastamento::fromDatasBanco('2026-03-10', '2026-03-05');
    }
}
