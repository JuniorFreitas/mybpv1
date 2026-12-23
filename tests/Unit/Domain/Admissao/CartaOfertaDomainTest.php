<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Admissao;

use App\Domain\Admissao\Entities\CartaOfertaSnapshot;
use App\Domain\Admissao\Enums\DecisaoRhCartaOferta;
use App\Domain\Admissao\Enums\StatusCartaOferta;
use App\Domain\Admissao\Exceptions\CandidatoSemEmailException;
use App\Domain\Admissao\Exceptions\CartaOfertaEstadoInvalidoException;
use App\Domain\Admissao\Exceptions\CartaOfertaExpiradaException;
use App\Domain\Admissao\Exceptions\CartaOfertaNaoEncontradaException;
use App\Domain\Admissao\Exceptions\DecisaoCartaOfertaInvalidaException;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CartaOfertaDomainTest extends TestCase
{
    #[Test]
    public function decisao_rh_aceita_apenas_aceito_ou_recusado(): void
    {
        $this->assertSame(DecisaoRhCartaOferta::ACEITO_RH, DecisaoRhCartaOferta::fromInput(' Aceito pelo RH '));
        $this->assertSame(DecisaoRhCartaOferta::RECUSADO_RH, DecisaoRhCartaOferta::fromInput('Recusado pelo RH'));

        $this->expectException(DecisaoCartaOfertaInvalidaException::class);
        DecisaoRhCartaOferta::fromInput('Aprovado');
    }

    #[Test]
    public function snapshot_valida_regras_de_envio_assinatura_e_resposta_rh(): void
    {
        $tenant = TenantId::fromInt(10);

        $validaEnvio = new CartaOfertaSnapshot(1, $tenant, 'tok-1', StatusCartaOferta::PENDENTE_ANEXO->value, 'MyBPIN', 50, 'cand@ex.com');
        $validaEnvio->validarParaEnvioAssinatura();
        $this->assertSame(1, $validaEnvio->id());
        $this->assertTrue($tenant->equals($validaEnvio->tenantId()));
        $this->assertSame('tok-1', $validaEnvio->token());
        $this->assertSame(StatusCartaOferta::PENDENTE_ANEXO->value, $validaEnvio->status());
        $this->assertSame('MyBPIN', $validaEnvio->local());
        $this->assertSame(50, $validaEnvio->curriculoId());
        $this->assertSame('cand@ex.com', $validaEnvio->candidatoEmail());
        $this->assertFalse($validaEnvio->ehOrigemSgi());

        $semCurriculo = new CartaOfertaSnapshot(2, $tenant, 'tok-2', StatusCartaOferta::PENDENTE_ANEXO->value, 'SGI', null, null);
        $this->assertTrue($semCurriculo->ehOrigemSgi());
        try {
            $semCurriculo->validarParaEnvioAssinatura();
            $this->fail('Esperava CartaOfertaNaoEncontradaException.');
        } catch (CartaOfertaNaoEncontradaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $jaEnviada = new CartaOfertaSnapshot(3, $tenant, 'tok-3', StatusCartaOferta::AGUARDANDO_RH->value, 'MyBPIN', 50, 'cand@ex.com');
        try {
            $jaEnviada->validarParaEnvioAssinatura();
            $this->fail('Esperava CartaOfertaEstadoInvalidoException.');
        } catch (CartaOfertaEstadoInvalidoException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $semEmail = new CartaOfertaSnapshot(4, $tenant, 'tok-4', StatusCartaOferta::PENDENTE_ANEXO->value, 'MyBPIN', 50, '  ');
        try {
            $semEmail->validarParaEnvioAssinatura();
            $this->fail('Esperava CandidatoSemEmailException.');
        } catch (CandidatoSemEmailException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $jaEnviada->validarParaRespostaRh();

        $expirada = new CartaOfertaSnapshot(5, $tenant, 'tok-5', StatusCartaOferta::EXPIRADO->value, 'MyBPIN', 50, 'cand@ex.com');
        try {
            $expirada->validarParaRespostaRh();
            $this->fail('Esperava CartaOfertaExpiradaException.');
        } catch (CartaOfertaExpiradaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->expectException(CartaOfertaEstadoInvalidoException::class);
        $validaEnvio->validarParaRespostaRh();
    }
}
