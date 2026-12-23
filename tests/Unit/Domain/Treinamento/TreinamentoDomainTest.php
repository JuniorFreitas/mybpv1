<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Treinamento;

use App\Domain\Treinamento\Exceptions\PadraoTreinamentoInvalidoException;
use App\Domain\Treinamento\Services\FormatadorLotacaoLabel;
use App\Domain\Treinamento\Services\GeradorSlugPadraoTreinamento;
use App\Domain\Treinamento\ValueObjects\DadosPadraoTreinamento;
use App\Domain\Treinamento\ValueObjects\LotacaoPadraoTreinamento;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TreinamentoDomainTest extends TestCase
{
    #[Test]
    public function lotacao_cria_matriz_ou_filial_e_rejeita_id_invalido(): void
    {
        $matriz = LotacaoPadraoTreinamento::matriz();
        $this->assertSame([
            'is_matriz' => true,
            'cliente_filial_id' => null,
            'lotacao_key' => 'matriz',
        ], $matriz->toArray());

        $filial = LotacaoPadraoTreinamento::filial(7);
        $this->assertSame([
            'is_matriz' => false,
            'cliente_filial_id' => 7,
            'lotacao_key' => 'f:7',
        ], $filial->toArray());

        $this->expectException(PadraoTreinamentoInvalidoException::class);
        LotacaoPadraoTreinamento::filial(0);
    }

    #[Test]
    public function dados_padrao_normaliza_deduplica_e_valida_regras(): void
    {
        $dados = DadosPadraoTreinamento::criar(
            nome: '  Padrão Indústria  ',
            ativo: true,
            temCarteira: true,
            carteiraId: 3,
            temEtiquetaBloqueio: false,
            etiquetaId: 99,
            lotacoesRaw: [
                ['is_matriz' => true],
                ['is_matriz' => 'true'],
                ['is_matriz' => false, 'cliente_filial_id' => 10],
                ['is_matriz' => false, 'cliente_filial_id' => 10],
            ],
            vencimentoIdsRaw: [5, '5', 0, -2, 8],
        );

        $this->assertSame('Padrão Indústria', $dados->nome);
        $this->assertSame(3, $dados->carteiraTreinamentoId);
        $this->assertNull($dados->etiquetaBloqueioId);
        $this->assertCount(2, $dados->lotacoes);
        $this->assertSame([10], $dados->idsFiliais());
        $this->assertSame([5, 8], $dados->vencimentoIds);
        $this->assertSame('Padrão Indústria', $dados->atributosPersistiveis()['nome']);

        $casosInvalidos = [
            ['campo' => 'nome', 'args' => ['   ', true, false, null, false, null, [['is_matriz' => true]], []]],
            ['campo' => 'carteira_treinamento_id', 'args' => ['X', true, true, null, false, null, [['is_matriz' => true]], []]],
            ['campo' => 'etiqueta_bloqueio_id', 'args' => ['X', true, false, null, true, 0, [['is_matriz' => true]], []]],
            ['campo' => 'lotacoes', 'args' => ['X', true, false, null, false, null, [], []]],
            ['campo' => 'lotacoes', 'args' => ['X', true, false, null, false, null, ['invalido'], []]],
        ];

        foreach ($casosInvalidos as $caso) {
            try {
                DadosPadraoTreinamento::criar(...$caso['args']);
                $this->fail("Esperava exceção no campo {$caso['campo']}.");
            } catch (PadraoTreinamentoInvalidoException $e) {
                $this->assertSame($caso['campo'], $e->campo);
            }
        }
    }

    #[Test]
    public function gerador_slug_normaliza_acentos_limita_tamanho_e_resolve_colisao(): void
    {
        $existentes = ['padrao-sao-paulo', 'padrao-sao-paulo-2'];
        $slug = GeradorSlugPadraoTreinamento::gerarUnico(
            'Padrão São Paulo!',
            static fn (string $c): bool => in_array($c, $existentes, true)
        );
        $this->assertSame('padrao-sao-paulo-3', $slug);

        $fallback = GeradorSlugPadraoTreinamento::gerarUnico('!!!', static fn (): bool => false);
        $this->assertSame('padrao', $fallback);

        $longo = GeradorSlugPadraoTreinamento::gerarUnico(
            str_repeat('a', 60),
            static fn (string $c): bool => $c === str_repeat('a', GeradorSlugPadraoTreinamento::MAX_TAMANHO)
        );
        $this->assertSame(50, strlen($longo));
        $this->assertStringEndsWith('-2', $longo);
    }

    #[Test]
    public function formatador_lotacao_label_trata_combinacoes(): void
    {
        $this->assertSame('Matriz - 12.345.678/0001-99', FormatadorLotacaoLabel::formatar(' Matriz ', ' 12.345.678/0001-99 '));
        $this->assertSame('Matriz', FormatadorLotacaoLabel::formatar('Matriz', ''));
        $this->assertSame('12.345.678/0001-99', FormatadorLotacaoLabel::formatar('', '12.345.678/0001-99'));
        $this->assertSame('Não informado', FormatadorLotacaoLabel::formatar(' ', ' '));
    }
}
