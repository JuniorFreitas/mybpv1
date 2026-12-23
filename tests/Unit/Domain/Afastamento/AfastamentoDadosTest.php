<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Afastamento;

use App\Domain\Afastamento\Entities\AfastamentoParaAtualizar;
use App\Domain\Afastamento\Entities\AfastamentoParaCriar;
use App\Domain\Afastamento\Exceptions\AfastamentoNaoEncontradoException;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Afastamento\Exceptions\MotivoAfastamentoInvalidoException;
use App\Domain\Afastamento\ValueObjects\AnexoTemporarioRef;
use App\Domain\Afastamento\ValueObjects\PeriodoAfastamento;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AfastamentoDadosTest extends TestCase
{
    #[Test]
    public function cria_anexo_temporario_ref_valido_e_descarta_incompletos_no_from_array(): void
    {
        $ref = AnexoTemporarioRef::fromArray(['id' => '12', 'chave' => ' abc-123 ']);
        $this->assertNotNull($ref);
        $this->assertSame(12, $ref->id);
        $this->assertSame('abc-123', $ref->chave);

        $this->assertNull(AnexoTemporarioRef::fromArray(['id' => 0, 'chave' => 'abc']));
        $this->assertNull(AnexoTemporarioRef::fromArray(['id' => 5, 'chave' => '   ']));
    }

    #[Test]
    public function rejeita_construtor_direto_de_anexo_temporario_invalido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new AnexoTemporarioRef(0, '');
    }

    #[Test]
    public function normaliza_dados_de_criacao_de_afastamento(): void
    {
        $periodo = PeriodoAfastamento::fromStringBr('01/04/2026 até 10/04/2026');
        $anexo = new AnexoTemporarioRef(7, 'chave-7');

        $dados = new AfastamentoParaCriar(
            feedbackId: 10,
            motivo: '  Licença médica  ',
            periodo: $periodo,
            observacao: '  Atestado  ',
            cadastradoPorId: 99,
            anexos: [$anexo],
            anexosExcluirIds: [3, 3, 0, -1, 8],
        );

        $this->assertSame(10, $dados->feedbackId);
        $this->assertSame('Licença médica', $dados->motivo);
        $this->assertSame('Atestado', $dados->observacao);
        $this->assertSame(99, $dados->cadastradoPorId);
        $this->assertCount(1, $dados->anexos);
        $this->assertSame([3, 8], $dados->anexosExcluirIds);
    }

    #[Test]
    public function rejeita_criacao_com_feedback_invalido_ou_motivo_vazio(): void
    {
        $periodo = PeriodoAfastamento::fromStringBr('01/04/2026 até 10/04/2026');

        try {
            new AfastamentoParaCriar(0, 'Férias', $periodo);
            $this->fail('Deveria rejeitar feedbackId <= 0.');
        } catch (HistoricoAfastamentoNaoEncontradoException) {
        }

        $this->expectException(MotivoAfastamentoInvalidoException::class);
        new AfastamentoParaCriar(10, '   ', $periodo);
    }

    #[Test]
    public function valida_dados_para_atualizacao_de_afastamento(): void
    {
        $periodo = PeriodoAfastamento::fromStringBr('01/05/2026 até 05/05/2026');
        $atualizar = new AfastamentoParaAtualizar(5, '  Ajuste  ', $periodo, null);

        $this->assertSame(5, $atualizar->id);
        $this->assertSame('Ajuste', $atualizar->motivo);
        $this->assertNull($atualizar->observacao);

        try {
            new AfastamentoParaAtualizar(0, 'Ajuste', $periodo);
            $this->fail('Deveria rejeitar id <= 0.');
        } catch (AfastamentoNaoEncontradoException) {
        }

        $this->expectException(MotivoAfastamentoInvalidoException::class);
        new AfastamentoParaAtualizar(5, '', $periodo);
    }
}
