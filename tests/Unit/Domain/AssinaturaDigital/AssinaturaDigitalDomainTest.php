<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\AssinaturaDigital;

use App\Domain\AssinaturaDigital\Entities\DocumentoAssinaturaSnapshot;
use App\Domain\AssinaturaDigital\Enums\StatusDocumentoAssinatura;
use App\Domain\AssinaturaDigital\Exceptions\ConfiguracaoCotaAssinaturaInvalidaException;
use App\Domain\AssinaturaDigital\Exceptions\DocumentoAssinaturaNaoEncontradoException;
use App\Domain\AssinaturaDigital\Exceptions\DocumentoAssinaturaStatusInvalidoException;
use App\Domain\AssinaturaDigital\Services\MascaradorEvidenciaAssinatura;
use App\Domain\AssinaturaDigital\ValueObjects\ConfiguracaoCotaAssinatura;
use App\Domain\AssinaturaDigital\ValueObjects\IdentificadorDocumentoAssinatura;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AssinaturaDigitalDomainTest extends TestCase
{
    #[Test]
    public function status_define_transicoes_permitidas(): void
    {
        $this->assertTrue(StatusDocumentoAssinatura::RASCUNHO->podeSerCancelado());
        $this->assertTrue(StatusDocumentoAssinatura::EM_ASSINATURA->podeSerCancelado());
        $this->assertFalse(StatusDocumentoAssinatura::ENVIADO->podeSerCancelado());
        $this->assertFalse(StatusDocumentoAssinatura::CONCLUIDO->podeSerCancelado());
        $this->assertFalse(StatusDocumentoAssinatura::EXPIRADO->podeSerCancelado());
        $this->assertFalse(StatusDocumentoAssinatura::CANCELADO->podeSerCancelado());

        $this->assertTrue(StatusDocumentoAssinatura::EM_ASSINATURA->podeReenviarEmail());
        $this->assertFalse(StatusDocumentoAssinatura::RASCUNHO->podeReenviarEmail());

        $this->assertTrue(StatusDocumentoAssinatura::CONCLUIDO->podeBaixarAssinado());
        $this->assertFalse(StatusDocumentoAssinatura::EM_ASSINATURA->podeBaixarAssinado());
    }

    #[Test]
    public function identificador_aceita_id_positivo_ou_token_e_rejeita_invalidos(): void
    {
        $porId = IdentificadorDocumentoAssinatura::fromMixed('42');
        $this->assertTrue($porId->isIdNumerico());
        $this->assertSame(42, $porId->id());
        $this->assertNull($porId->token());

        $porToken = IdentificadorDocumentoAssinatura::fromMixed('  abc-token-123  ');
        $this->assertFalse($porToken->isIdNumerico());
        $this->assertNull($porToken->id());
        $this->assertSame('abc-token-123', $porToken->token());

        foreach ([null, '', '   ', '0', 0] as $invalido) {
            try {
                IdentificadorDocumentoAssinatura::fromMixed($invalido);
                $this->fail('Deveria lançar exceção para identificador inválido.');
            } catch (DocumentoAssinaturaNaoEncontradoException $e) {
                $this->assertSame('Documento não encontrado.', $e->getMessage());
            }
        }
    }

    #[Test]
    public function configuracao_cota_normaliza_ids_e_rejeita_limite_negativo(): void
    {
        $config = ConfiguracaoCotaAssinatura::criar(50, [5, 2, 5, 0, -1, '3'], [9, 1, 9]);
        $this->assertSame(50, $config->limiteMensal);
        $this->assertSame([2, 3, 5], $config->alertaUserIds);
        $this->assertSame([1, 9], $config->alertaGrupoIds);

        $semLimite = ConfiguracaoCotaAssinatura::criar(null, [], []);
        $this->assertNull($semLimite->limiteMensal);

        $this->expectException(ConfiguracaoCotaAssinaturaInvalidaException::class);
        ConfiguracaoCotaAssinatura::criar(-1, [], []);
    }

    #[Test]
    public function mascarador_aplica_regras_lgpd_para_cpf_e_ip(): void
    {
        $this->assertTrue(MascaradorEvidenciaAssinatura::exibirCompleto(null));
        $this->assertTrue(MascaradorEvidenciaAssinatura::exibirCompleto(true));
        $this->assertFalse(MascaradorEvidenciaAssinatura::exibirCompleto(false));

        $this->assertNull(MascaradorEvidenciaAssinatura::mascararCpf(null, false));
        $this->assertNull(MascaradorEvidenciaAssinatura::mascararCpf('', false));
        $this->assertSame('111.444.777-35', MascaradorEvidenciaAssinatura::mascararCpf('111.444.777-35', true));
        $this->assertSame('***.***.***-**', MascaradorEvidenciaAssinatura::mascararCpf('111.444.777-35', false));

        $this->assertNull(MascaradorEvidenciaAssinatura::mascararIp(null, false));
        $this->assertSame('189.10.10.10', MascaradorEvidenciaAssinatura::mascararIp('189.10.10.10', true));
        $this->assertSame('189.10.10.***', MascaradorEvidenciaAssinatura::mascararIp('189.10.10.10', false));
        $this->assertSame(
            '2001:0db8:85a3:0000:****:****:****:****',
            MascaradorEvidenciaAssinatura::mascararIp('2001:0db8:85a3:0000:0000:8a2e:0370:7334', false)
        );
        $this->assertSame('desconhecido', MascaradorEvidenciaAssinatura::mascararIp('desconhecido', false));
    }

    #[Test]
    public function snapshot_valida_cancelamento_e_reenvio(): void
    {
        $emAssinatura = new DocumentoAssinaturaSnapshot(1, TenantId::fromInt(10), 'tok', 'em_assinatura', null);
        $emAssinatura->validarCancelamento();
        $emAssinatura->validarReenvioEmail();

        $concluido = new DocumentoAssinaturaSnapshot(2, TenantId::fromInt(10), 'tok2', 'concluido', 99);

        try {
            $concluido->validarCancelamento();
            $this->fail('Deveria impedir cancelamento de concluído.');
        } catch (DocumentoAssinaturaStatusInvalidoException $e) {
            $this->assertSame('Este documento não pode ser cancelado.', $e->getMessage());
        }

        $this->expectException(DocumentoAssinaturaStatusInvalidoException::class);
        $concluido->validarReenvioEmail();
    }
}
