<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Recrutamento;

use App\Domain\Recrutamento\Entities\CampoCustomizadoRequisicao;
use App\Domain\Recrutamento\Entities\RequisicaoVagaEstadoAprovacao;
use App\Domain\Recrutamento\Enums\DecisaoRequisicaoVaga;
use App\Domain\Recrutamento\Exceptions\CamposCustomizadosRequisicaoInvalidosException;
use App\Domain\Recrutamento\Exceptions\DecisaoRequisicaoVagaInvalidaException;
use App\Domain\Recrutamento\Exceptions\SequenciaAprovacaoRequisicaoInvalidaException;
use App\Domain\Recrutamento\Services\ValidadorCamposCustomizadosRequisicao;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RequisicaoVagaDomainTest extends TestCase
{
    #[Test]
    public function decisao_normaliza_e_rejeita_invalida(): void
    {
        $this->assertSame(DecisaoRequisicaoVaga::APROVADO, DecisaoRequisicaoVaga::fromInput(' Aprovado '));
        $this->assertSame(DecisaoRequisicaoVaga::REPROVADO, DecisaoRequisicaoVaga::fromInput('REPROVADO'));

        $this->expectException(DecisaoRequisicaoVagaInvalidaException::class);
        DecisaoRequisicaoVaga::fromInput('pendente');
    }

    #[Test]
    public function estado_aprovacao_valida_sequencia_para_rh(): void
    {
        $tenant = TenantId::fromInt(10);

        $semGestor = new RequisicaoVagaEstadoAprovacao(1, $tenant, null, null, null);
        $this->assertSame(1, $semGestor->id());
        $this->assertTrue($tenant->equals($semGestor->tenantId()));
        $this->assertNull($semGestor->statusGestor());
        $this->assertNull($semGestor->statusExtra());
        $this->assertNull($semGestor->statusRh());

        try {
            $semGestor->validarProntaParaRh(false);
            $this->fail('Esperava erro sem aprovação do gestor.');
        } catch (SequenciaAprovacaoRequisicaoInvalidaException $e) {
            $this->assertSame('Solicitação não foi aprovada pelo gestor', $e->getMessage());
        }

        $semExtra = new RequisicaoVagaEstadoAprovacao(2, $tenant, 'aprovado', null, null);
        $semExtra->validarProntaParaRh(false);

        try {
            $semExtra->validarProntaParaRh(true);
            $this->fail('Esperava erro sem aprovação extra.');
        } catch (SequenciaAprovacaoRequisicaoInvalidaException $e) {
            $this->assertSame('Solicitação não foi aprovada pela aprovação extra', $e->getMessage());
        }

        $pronta = new RequisicaoVagaEstadoAprovacao(3, $tenant, 'aprovado', 'aprovado', null);
        $pronta->validarProntaParaRh(true);
        $this->assertTrue(true);
    }

    #[Test]
    public function validador_campos_customizados_valida_obrigatorios_e_sanitiza(): void
    {
        $validador = new ValidadorCamposCustomizadosRequisicao;
        $campos = [
            new CampoCustomizadoRequisicao(1, 'Motivo', true),
            new CampoCustomizadoRequisicao(2, 'Observação', false),
            new CampoCustomizadoRequisicao(3, 'Opções', false),
        ];

        $this->assertSame('Motivo', $campos[0]->label());

        try {
            $validador->validarObrigatorios($campos, [2 => 'ok']);
            $this->fail('Esperava CamposCustomizadosRequisicaoInvalidosException.');
        } catch (CamposCustomizadosRequisicaoInvalidosException $e) {
            $this->assertArrayHasKey('custom_values.1', $e->erros());
        }

        $validador->validarObrigatorios($campos, ['1' => 'Expansão']);

        $sanitizado = $validador->sanitizar($campos, [
            '1' => 'Expansão',
            2 => '',
            3 => ['A', 'B'],
            999 => 'injetado',
        ]);

        $this->assertSame([
            '1' => 'Expansão',
            '3' => '["A","B"]',
        ], $sanitizado);
    }
}
