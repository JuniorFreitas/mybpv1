<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Cih;

use App\Domain\Cih\Entities\AprovacaoCihResultado;
use App\Domain\Cih\Entities\TipoCihRegistro;
use App\Domain\Cih\Enums\EtapaAprovacaoCih;
use App\Domain\Cih\Exceptions\DecisaoCihInvalidaException;
use App\Domain\Cih\Exceptions\LabelTipoCihInvalidoException;
use App\Domain\Cih\ValueObjects\DecisaoAprovacaoCih;
use App\Domain\Cih\ValueObjects\LabelTipoCih;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LabelTipoCihAndDecisaoTest extends TestCase
{
    #[Test]
    public function label_normaliza_espacos_e_valida_limites(): void
    {
        $a = LabelTipoCih::fromString('  Falta Justificada  ');
        $b = LabelTipoCih::fromString('Falta Justificada');
        $c = LabelTipoCih::fromString('Atraso');

        $this->assertSame('Falta Justificada', $a->valor());
        $this->assertSame('Falta Justificada', (string) $a);
        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
    }

    #[Test]
    public function label_rejeita_vazio_ou_maior_que_250_caracteres(): void
    {
        try {
            LabelTipoCih::fromString('   ');
            $this->fail('Esperava LabelTipoCihInvalidoException para label vazio.');
        } catch (LabelTipoCihInvalidoException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->expectException(LabelTipoCihInvalidoException::class);
        LabelTipoCih::fromString(str_repeat('A', 251));
    }

    #[Test]
    public function decisao_identifica_etapa_gestor_e_rh(): void
    {
        $gestor = DecisaoAprovacaoCih::fromRaw(' aprovado ', 'Obs gestor', null, null);
        $this->assertSame(EtapaAprovacaoCih::GESTOR, $gestor->etapa());
        $this->assertTrue($gestor->ehEtapaGestor());
        $this->assertFalse($gestor->ehEtapaRh());
        $this->assertSame('aprovado', $gestor->decisao());
        $this->assertSame('Obs gestor', $gestor->observacao());

        $rh = DecisaoAprovacaoCih::fromRaw('aprovado', 'Obs gestor', ' reprovado ', 'Obs RH');
        $this->assertSame(EtapaAprovacaoCih::RH, $rh->etapa());
        $this->assertFalse($rh->ehEtapaGestor());
        $this->assertTrue($rh->ehEtapaRh());
        $this->assertSame('reprovado', $rh->decisao());
        $this->assertSame('Obs RH', $rh->observacao());
    }

    #[Test]
    public function decisao_rejeita_vazia_ou_acima_do_limite(): void
    {
        try {
            DecisaoAprovacaoCih::fromRaw('   ', null, null, null);
            $this->fail('Esperava DecisaoCihInvalidaException para status gestor vazio.');
        } catch (DecisaoCihInvalidaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->expectException(DecisaoCihInvalidaException::class);
        DecisaoAprovacaoCih::fromRaw(null, null, str_repeat('x', 61), null);
    }

    #[Test]
    public function entidades_expoem_propriedades_imutaveis(): void
    {
        $tenantId = TenantId::fromInt(10);
        $label = LabelTipoCih::fromString('Hora Extra');

        $tipo = new TipoCihRegistro(5, $tenantId, $label, true, false);
        $this->assertSame(5, $tipo->id());
        $this->assertTrue($tenantId->equals($tipo->tenantId()));
        $this->assertTrue($label->equals($tipo->label()));
        $this->assertTrue($tipo->ativo());
        $this->assertFalse($tipo->anexoObrigatorio());

        $aprovacao = new AprovacaoCihResultado(
            cihId: 99,
            tenantId: $tenantId,
            etapa: EtapaAprovacaoCih::RH,
            decisao: 'aprovado',
            aprovadorId: 77,
            dataAprovacaoIso: '2026-12-18 10:00:00',
        );
        $this->assertSame(99, $aprovacao->cihId());
        $this->assertTrue($tenantId->equals($aprovacao->tenantId()));
        $this->assertSame(EtapaAprovacaoCih::RH, $aprovacao->etapa());
        $this->assertSame('aprovado', $aprovacao->decisao());
        $this->assertSame(77, $aprovacao->aprovadorId());
        $this->assertSame('2026-12-18 10:00:00', $aprovacao->dataAprovacaoIso());
    }
}
