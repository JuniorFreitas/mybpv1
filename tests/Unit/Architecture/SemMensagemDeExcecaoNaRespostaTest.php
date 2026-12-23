<?php

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * E2-03 / D-015 — nenhum `return` (nem `echo`/`print`) dentro de `catch` em app/Http entrega ao cliente
 * `$e->getMessage()` — ou o stack trace, o arquivo e a linha (E1-18: `getTraceAsString()`) —, nem direto
 * nem por uma variável montada com eles (ex.: `$msg = "erro: {$e->getMessage()}"`).
 * Use `\App\Infrastructure\Shared\Errors\MensagemErroSegura::paraUsuario($e)`.
 */
class SemMensagemDeExcecaoNaRespostaTest extends TestCase
{
    /** Casos que já filtram a mensagem (comparam com um texto fixo ou só exibem em APP_DEBUG). */
    private const PERMITIDOS = [
        'app/Http/Controllers/MedidasAdministrativasController.php' => "getMessage() === 'Medida administrativa não encontrada!'",
        'app/Http/Controllers/TarefasController.php' => "config('app.debug') ? \$e->getMessage() : null",
    ];

    public function test_catch_nao_devolve_mensagem_da_excecao(): void
    {
        $raiz = dirname(__DIR__, 3);
        $achados = [];

        $arquivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz.'/app/Http'));
        foreach ($arquivos as $arquivo) {
            if ($arquivo->getExtension() !== 'php') {
                continue;
            }
            $relativo = substr($arquivo->getPathname(), strlen($raiz) + 1);
            foreach ($this->retornosQueVazam(file_get_contents($arquivo->getPathname())) as [$linha, $trecho]) {
                $permitido = self::PERMITIDOS[$relativo] ?? null;
                if ($permitido !== null && str_contains($trecho, $permitido)) {
                    continue;
                }
                $achados[] = "{$relativo}:{$linha}  {$trecho}";
            }
        }

        $this->assertSame([], $achados, "Resposta com a mensagem da exceção (use MensagemErroSegura::paraUsuario):\n".implode("\n", $achados));
    }

    public function test_detector_encontra_vazamento_direto_e_por_variavel(): void
    {
        $codigo = <<<'PHP'
        <?php
        try { x(); } catch (\Exception $e) {
            $msg = "erro: {$e->getMessage()} linha {$e->getLine()}";
            \Log::debug($msg);
            return response()->json(['msg' => $msg], 400);
        }
        try { y(); } catch (\Throwable $th) {
            return response()->json(['msg' => 'Falhou: ' . $th->getMessage()], 500);
        }
        try { z(); } catch (\Exception $e) {
            $status = $e->getMessage() === 'X' ? 404 : 400;
            \Log::error($e->getMessage());
            return response()->json(['msg' => 'ok'], $status);
        }
        try { w(); } catch (\Exception $e) {
            return response()->json(['erros' => $e->getTraceAsString()], 400);
        }
        try { v(); } catch (\Exception $e) {
            echo $e->getFile();
        }
        PHP;

        $this->assertCount(4, $this->retornosQueVazam($codigo));
    }

    /**
     * @return list<array{0:int,1:string}>
     */
    private function retornosQueVazam(string $codigo): array
    {
        $toks = token_get_all($codigo);
        $n = count($toks);
        $achados = [];

        for ($i = 0; $i < $n; $i++) {
            if (! is_array($toks[$i]) || $toks[$i][0] !== T_CATCH) {
                continue;
            }

            $var = null;
            $j = $i;
            while ($j < $n && $toks[$j] !== '{') {
                if (is_array($toks[$j]) && $toks[$j][0] === T_VARIABLE) {
                    $var = $toks[$j][1];
                }
                $j++;
            }

            $profundidade = 0;
            $fim = $j;
            for ($k = $j; $k < $n; $k++) {
                $t = $toks[$k];
                if ($t === '{' || (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
                    $profundidade++;
                } elseif ($t === '}' && --$profundidade === 0) {
                    $fim = $k;
                    break;
                }
            }

            if ($var !== null) {
                array_push($achados, ...$this->analisarCorpo($toks, $j + 1, $fim, $var));
            }
            $i = $fim;
        }

        return $achados;
    }

    /**
     * @return list<array{0:int,1:string}>
     */
    private function analisarCorpo(array $toks, int $inicio, int $fim, string $var): array
    {
        $achados = [];
        $contaminadas = [];
        $instrucao = [];
        $linha = null;
        $parenteses = 0;
        $interpolacao = 0;

        $fechar = function () use (&$instrucao, &$linha, &$contaminadas, &$achados, $var): void {
            $texto = preg_replace('/\s+/', ' ', trim(implode('', $instrucao)));
            $direto = preg_match('/'.preg_quote($var, '/').'->(getMessage|getTraceAsString|getTrace|getFile|getLine)\(\)/', $texto) === 1;
            $viaVariavel = false;
            foreach ($contaminadas as $c) {
                $viaVariavel = $viaVariavel || preg_match('/'.preg_quote($c, '/').'(?![A-Za-z0-9_])/', $texto) === 1;
            }

            if (preg_match('/^(\$\w+)\s*\.?=(?!=)/', $texto, $m) && ($direto || $viaVariavel)) {
                // Variável derivada só por comparação (ex.: $status = getMessage() === 'x' ? 404 : 400) não carrega o texto.
                if (! preg_match('/getMessage\(\)\s*[!=]==?/', $texto)) {
                    $contaminadas[$m[1]] = $m[1];
                }
            } elseif (preg_match('/^(return|echo|print)\b/', $texto) && ($direto || $viaVariavel)) {
                $achados[] = [$linha, mb_substr($texto, 0, 200)];
            }

            $instrucao = [];
            $linha = null;
        };

        for ($k = $inicio; $k < $fim; $k++) {
            $t = $toks[$k];
            if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            if ($instrucao === [] && is_array($t) && $t[0] === T_WHITESPACE) {
                continue;
            }
            $linha ??= is_array($t) ? $t[2] : null;
            $texto = is_array($t) ? $t[1] : $t;

            if (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)) {
                $interpolacao++;
            } elseif ($t === '}' && $interpolacao > 0) {
                $interpolacao--;
            } else {
                if ($t === '(' || $t === '[') {
                    $parenteses++;
                } elseif ($t === ')' || $t === ']') {
                    $parenteses--;
                } elseif (($t === '{' || $t === '}') && $parenteses === 0) {
                    $instrucao = [];
                    $linha = null;

                    continue;
                }
            }

            $instrucao[] = $texto;
            if ($t === ';' && $parenteses === 0) {
                $fechar();
            }
        }

        if ($instrucao !== []) {
            $fechar();
        }

        return $achados;
    }
}
