<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\SaudeOcupacional;

use App\Domain\SaudeOcupacional\Entities\ExameEncaminhamentoRef;
use App\Domain\SaudeOcupacional\Entities\ResultadoExameRegistro;
use App\Domain\SaudeOcupacional\Enums\UnidadePeriodicidadeAso;
use App\Domain\SaudeOcupacional\Exceptions\DataExameInvalidaException;
use App\Domain\SaudeOcupacional\Exceptions\PeriodicidadeAsoInvalidaException;
use App\Domain\SaudeOcupacional\ValueObjects\AnexoResultadoExameRef;
use App\Domain\SaudeOcupacional\ValueObjects\DataExame;
use App\Domain\SaudeOcupacional\ValueObjects\PeriodicidadeAso;
use App\Domain\Shared\ValueObjects\TenantId;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PeriodicidadeEDataExameTest extends TestCase
{
    #[Test]
    public function periodicidade_calcula_vencimento_em_anos_menos_um_dia_e_em_dias(): void
    {
        $padrao = PeriodicidadeAso::padrao();
        $this->assertSame(UnidadePeriodicidadeAso::ANOS, $padrao->unidade());
        $this->assertSame(1, $padrao->valor());
        $this->assertSame(
            '14/03/2025',
            $padrao->calcularDataVencimento(new DateTimeImmutable('2024-03-15'))->format('d/m/Y')
        );

        $bianual = PeriodicidadeAso::from(UnidadePeriodicidadeAso::ANOS, 2);
        $this->assertSame(
            '14/03/2026',
            $bianual->calcularDataVencimento(new DateTimeImmutable('2024-03-15'))->format('d/m/Y')
        );

        $dias = PeriodicidadeAso::from(UnidadePeriodicidadeAso::fromInput(' DIAS '), 10);
        $this->assertSame(
            '11/01/2024',
            $dias->calcularDataVencimento(new DateTimeImmutable('2024-01-01'))->format('d/m/Y')
        );
    }

    #[Test]
    public function periodicidade_rejeita_unidade_ou_valor_invalido(): void
    {
        try {
            UnidadePeriodicidadeAso::fromInput('meses');
            $this->fail('Esperava PeriodicidadeAsoInvalidaException para unidade inválida.');
        } catch (PeriodicidadeAsoInvalidaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->expectException(PeriodicidadeAsoInvalidaException::class);
        PeriodicidadeAso::from(UnidadePeriodicidadeAso::DIAS, 0);
    }

    #[Test]
    public function data_exame_aceita_br_e_iso_e_rejeita_data_inexistente(): void
    {
        $br = DataExame::fromString(' 15/03/2026 ');
        $this->assertSame('15/03/2026', $br->formatoBr());
        $this->assertSame('2026-03-15', $br->formatoIso());

        $iso = DataExame::fromString('2026-12-01');
        $this->assertSame('01/12/2026', $iso->formatoBr());
        $this->assertSame('2026-12-01', $iso->formatoIso());

        $this->expectException(DataExameInvalidaException::class);
        DataExame::fromString('31/02/2026');
    }

    #[Test]
    public function anexo_ref_e_entidades_expoem_propriedades(): void
    {
        $this->assertNull(AnexoResultadoExameRef::tryFromArray(['id' => 0, 'chave' => 'abc']));
        $this->assertNull(AnexoResultadoExameRef::tryFromArray(['id' => 5, 'chave' => '   ']));

        $ref = AnexoResultadoExameRef::tryFromArray([
            'id' => '12',
            'chave' => ' chave-12 ',
            'nome' => ' aso.pdf ',
        ]);
        $this->assertNotNull($ref);
        $this->assertSame(12, $ref->id());
        $this->assertSame('chave-12', $ref->chave());
        $this->assertSame('aso.pdf', $ref->nome());

        $tenant = TenantId::fromInt(10);
        $enc = new ExameEncaminhamentoRef(50, $tenant, 300, 2);
        $this->assertSame(50, $enc->exameFuncionarioId());
        $this->assertTrue($tenant->equals($enc->tenantId()));
        $this->assertSame(300, $enc->feedbackId());
        $this->assertSame(2, $enc->exameTipoId());

        $reg = new ResultadoExameRegistro(88, $tenant, 50, 300, true, true, false, '15/03/2026', '14/03/2027');
        $this->assertSame(88, $reg->id());
        $this->assertTrue($tenant->equals($reg->tenantId()));
        $this->assertSame(50, $reg->exameFuncionarioId());
        $this->assertSame(300, $reg->feedbackId());
        $this->assertTrue($reg->exameRealizado());
        $this->assertTrue($reg->atual());
        $this->assertFalse($reg->vencido());
        $this->assertSame('15/03/2026', $reg->dataRealizacaoBr());
        $this->assertSame('14/03/2027', $reg->dataVencimentoBr());
    }
}
