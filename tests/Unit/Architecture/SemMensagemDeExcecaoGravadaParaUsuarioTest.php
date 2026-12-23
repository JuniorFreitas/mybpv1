<?php

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * E2-15 / D-015 — jobs, comandos e services não gravam `$e->getMessage()` onde o usuário lê depois:
 * coluna `mensagem_erro` (histórico de importação), `last_error` (status de exportação devolvido ao
 * navegador) e as linhas dos relatórios de importação (`marcarFalha`, `resultadoFalha`,
 * `registrarResultado`). Use `\App\Infrastructure\Shared\Errors\MensagemErroSegura::paraGravar($e)`.
 *
 * As respostas HTTP de app/Http são cobertas por SemMensagemDeExcecaoNaRespostaTest.
 */
class SemMensagemDeExcecaoGravadaParaUsuarioTest extends TestCase
{
    private const PADROES = [
        '/\b(marcarFalha|resultadoFalha|registrarResultado)\s*\([^;]*->getMessage\(\)/',
        "/'(last_error|mensagem_erro)'\\s*=>\\s*[^,;\\]]*->getMessage\\(\\)/",
        "/\\['(last_error|mensagem_erro)'\\]\\s*=\\s*[^;]*->getMessage\\(\\)/",

        // Chaves genéricas (erro/mensagem) e respostas: valem fora de chamadas de log (ver LOG).
        "/'(erro|error|mensagem|message)'\\s*=>\\s*[^,;\\]]*->getMessage\\(\\)/",
        '/response\\(\\)\\s*->\\s*json\\([^;]*->getMessage\\(\\)/',
    ];

    /** Instrução de log/console/telemetria (no início ou logo após `{`/`}`): o texto vai para o log. */
    private const LOG = '/(^|[{}]\\s*)(\\\\?(Illuminate\\\\Support\\\\Facades\\\\)?Log::|logger\\(|report\\(|\\$this->(error|warn|info|line|comment)\\(|\\\\?(App\\\\Models\\\\)?Sistema::telegram\\()/';

    /** Casos revisados: o texto só aparece para quem roda o comando no terminal. */
    private const PERMITIDOS = [
        'app/Console/Commands/TreinamentoVencimento.php' => "'erro' => \$e->getMessage(), 'destinatarios'",
    ];

    public function test_excecao_nao_e_gravada_para_o_usuario(): void
    {
        $raiz = dirname(__DIR__, 3);
        $achados = [];

        $arquivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz.'/app', \FilesystemIterator::SKIP_DOTS));
        foreach ($arquivos as $arquivo) {
            $relativo = substr($arquivo->getPathname(), strlen($raiz) + 1);
            if ($arquivo->getExtension() !== 'php' || str_starts_with($relativo, 'app/Http/')) {
                continue; // app/Http: SemMensagemDeExcecaoNaRespostaTest
            }
            foreach ($this->gravacoes(file_get_contents($arquivo->getPathname())) as [$linha, $trecho]) {
                $permitido = self::PERMITIDOS[$relativo] ?? null;
                if ($permitido === null || ! str_contains($trecho, $permitido)) {
                    $achados[] = "{$relativo}:{$linha}  {$trecho}";
                }
            }
        }

        $this->assertSame([], $achados, "Mensagem da exceção gravada para o usuário (use MensagemErroSegura::paraGravar):\n".implode("\n", $achados));
    }

    public function test_detector_encontra_gravacoes_e_ignora_log(): void
    {
        $codigo = <<<'PHP'
        <?php
        try { x(); } catch (\Throwable $e) {
            \Log::error("falhou {$id}", ['erro' => $e->getMessage()]);
            $this->marcarFalha($e->getMessage());
            $this->updateCacheStatus('retrying', ['attempt' => 1, 'last_error' => $e->getMessage()]);
            $cache['last_error'] = $e->getMessage();
            $this->registrarResultado($dados, 'FALHA', \App\Infrastructure\Shared\Errors\MensagemErroSegura::paraGravar($e));
            $notificacao->update(['status' => 'erro', 'erro' => $e->getMessage()]);
        }
        PHP;

        $this->assertSame([4, 5, 6, 8], array_column($this->gravacoes($codigo), 0));
    }

    /**
     * @return list<array{0:int,1:string}>
     */
    private function gravacoes(string $codigo): array
    {
        $limpo = $this->semComentarios($codigo);
        $achados = [];
        $deslocamento = 0;

        foreach (preg_split('/(?<=;)/', $limpo) as $instrucao) {
            $inicio = $deslocamento + strlen($instrucao) - strlen(ltrim($instrucao));
            $deslocamento += strlen($instrucao);
            $texto = preg_replace('/\s+/', ' ', trim($instrucao));
            if (preg_match(self::LOG, $texto)) {
                continue;
            }

            foreach (self::PADROES as $padrao) {
                if (preg_match($padrao, $texto)) {
                    $achados[] = [substr_count($limpo, "\n", 0, $inicio) + 1, mb_substr($texto, 0, 160)];
                    break;
                }
            }
        }

        return $achados;
    }

    /** Troca comentários por espaços do mesmo tamanho (mantém as posições e as quebras de linha). */
    private function semComentarios(string $codigo): string
    {
        $saida = '';
        foreach (token_get_all($codigo) as $t) {
            if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                $saida .= preg_replace('/[^\n]/', ' ', $t[1]);
            } else {
                $saida .= is_array($t) ? $t[1] : $t;
            }
        }

        return $saida;
    }
}
