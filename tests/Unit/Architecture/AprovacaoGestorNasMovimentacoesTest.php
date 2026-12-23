<?php

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * E1-19 / D-020 — toda aprovação na etapa do gestor (individual e em massa) das movimentações passa
 * pela regra única
 * `App\Domain\Movimentacao\Services\AprovacaoGestor` (a Transferência, pelo próprio fluxo).
 * Antes, Férias aprovava como gestor sem checar nada e a aprovação em massa não checava permissão em
 * nenhuma movimentação. Método novo de aprovação de gestor entra nesta lista.
 */
class AprovacaoGestorNasMovimentacoesTest extends TestCase
{
    /** controller => [método => trecho que precisa aparecer no corpo] */
    private const METODOS = [
        'AdmissoesPrevistaController' => ['aprovar' => 'garantirAprovacaoDoGestor(', 'atualizacaoStatus' => 'garantirAprovacaoDoGestor('],
        'DemissaoPrevistaController' => ['aprovar' => 'garantirAprovacaoDoGestor(', 'atualizacaoStatus' => 'executarAprovacaoEmLote('],
        'FeriasPrevistaController' => ['aprovarGestor' => 'garantirAprovacaoDoGestor(', 'atualizacaoStatus' => 'executarAprovacaoEmLote('],
        'IntermitenteFixoPrevistaController' => ['aprovar' => 'garantirAprovacaoDoGestor(', 'atualizacaoStatus' => 'executarAprovacaoEmLote('],
        'ValorExtraPrevistaController' => ['aprovar' => 'garantirAprovacaoDoGestor(', 'atualizacaoStatus' => 'executarAprovacaoEmLote('],
        'MudancaCargoController' => ['aprovarGestor' => 'garantirAprovacaoDoGestor('],
        'TransferenciaPrevistaController' => [
            'aprovar' => 'podeAprovarGestorOrigem(',
            'aprovarGestorDestino' => 'podeAprovarGestorDestino(',
            'aprovarGestorUnico' => 'podeAprovarGestorUnico(',
            'atualizacaoStatus' => 'podeAprovarGestorOrigem(',
        ],
    ];

    public function test_aprovacoes_de_gestor_checam_quem_pode_aprovar(): void
    {
        $faltando = [];
        foreach (self::METODOS as $controller => $metodos) {
            $codigo = (string) file_get_contents(dirname(__DIR__, 3)."/app/Http/Controllers/{$controller}.php");
            foreach ($metodos as $metodo => $trecho) {
                $corpo = $this->corpoDoMetodo($codigo, $metodo);
                if ($corpo === null || ! str_contains($corpo, $trecho)) {
                    $faltando[] = "{$controller}::{$metodo} sem {$trecho}";
                }
            }
        }

        $this->assertSame([], $faltando);
    }

    /** A aprovação em massa que passa pelo caso de uso é conferida lá. */
    public function test_caso_de_uso_de_aprovacao_em_lote_aplica_a_regra(): void
    {
        $codigo = (string) file_get_contents(dirname(__DIR__, 3).'/app/Application/Movimentacao/UseCases/AprovarMovimentacoesEmLoteUseCase.php');

        $this->assertStringContainsString('AprovacaoGestor::garantir(', $codigo);
    }

    private function corpoDoMetodo(string $codigo, string $metodo): ?string
    {
        if (! preg_match('/public function '.preg_quote($metodo, '/').'\(/', $codigo, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $inicio = strpos($codigo, '{', $m[0][1]);
        $nivel = 0;
        for ($i = $inicio, $n = strlen($codigo); $i < $n; $i++) {
            $nivel += $codigo[$i] === '{' ? 1 : ($codigo[$i] === '}' ? -1 : 0);
            if ($nivel === 0) {
                return substr($codigo, $inicio, $i - $inicio + 1);
            }
        }

        return null;
    }
}
