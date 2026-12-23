<?php

namespace Tests\Unit\Architecture;

use Tests\TestCase;

/**
 * E2-07 / D-021 — fora de `app/Http`, ninguém "loga" um usuário (`login()`, `loginUsingId()`,
 * `onceUsingId()`): job que precisa de usuário usa o middleware `App\Infrastructure\Shared\Queue\ComoQuemPediu`
 * (ou `App\Infrastructure\Shared\Tenant\ComoUsuario`); job que só precisa da empresa usa `App\Infrastructure\Shared\Queue\NaEmpresa`.
 *
 * A lista abaixo é o que já existia quando a regra entrou e **só pode diminuir**.
 */
class SemLoginForaDoHttpTest extends TestCase
{
    /** Comandos de importação/ajuste rodados à mão e o `withLogin()` sem uso do filtro de treinamentos. */
    private const LOGIN_PERMITIDO = [
        'app/Console/Commands/AjustaDadosColaboradores.php',
        'app/Console/Commands/Aval90dias.php',
        'app/Console/Commands/BenchExportDownloadCommand.php',
        'app/Console/Commands/ImportaAdmissaoMaxtec.php',
        'app/Console/Commands/ImportaTreinamento.php',
        'app/Console/Commands/ImportaTreinamentos.php',
        'app/Console/Commands/ImportarAdmissoesCommand.php',
        'app/Services/Treinamento/FeedbackCurriculoFilter.php',
    ];

    public function test_nenhum_login_fora_do_http_alem_dos_que_ja_existiam(): void
    {
        $achados = [];
        foreach ($this->arquivosPhp('app') as $relativo => $codigo) {
            if (str_starts_with($relativo, 'app/Http/')) {
                continue;
            }
            if ($this->chamadas($codigo, ['login', 'loginusingid', 'onceusingid']) !== []) {
                $achados[] = $relativo;
            }
        }

        $novos = array_values(array_diff($achados, self::LOGIN_PERMITIDO));
        $this->assertSame([], $novos, "Login fora de app/Http (use o middleware ComoQuemPediu ou ComoUsuario):\n".implode("\n", $novos));

        $saiu = array_values(array_diff(self::LOGIN_PERMITIDO, $achados));
        $this->assertSame([], $saiu, "Já não fazem login: tire da lista LOGIN_PERMITIDO:\n".implode("\n", $saiu));
    }

    public function test_detector_de_login_ignora_comentario_e_texto(): void
    {
        $codigo = <<<'PHP'
        <?php
        // Auth::login($u);
        $a = 'auth()->loginUsingId(1)';
        Auth::loginUsingId(1);
        auth()->login($u);
        \Auth::onceUsingId(2);
        $this->login();
        PHP;

        $this->assertSame([4, 5, 6, 7], $this->chamadas($codigo, ['login', 'loginusingid', 'onceusingid']));
    }

    /** @return array<string, string> caminho relativo => código */
    private function arquivosPhp(string $pasta): array
    {
        $raiz = base_path();
        $arquivos = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz.'/'.$pasta, \FilesystemIterator::SKIP_DOTS)) as $arquivo) {
            if ($arquivo->getExtension() === 'php') {
                $arquivos[substr($arquivo->getPathname(), strlen($raiz) + 1)] = (string) file_get_contents($arquivo->getPathname());
            }
        }
        ksort($arquivos);

        return $arquivos;
    }

    /**
     * Linhas com chamada `->nome(` / `::nome(` (ignora comentário e texto).
     *
     * @param  list<string>  $nomes  em minúsculas
     * @return list<int>
     */
    private function chamadas(string $codigo, array $nomes): array
    {
        $tokens = array_values(array_filter(
            token_get_all($codigo),
            fn ($t) => ! is_array($t) || ! in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
        ));

        $linhas = [];
        foreach ($tokens as $i => $token) {
            if (! is_array($token) || $token[0] !== T_STRING || ! in_array(strtolower($token[1]), $nomes, true)) {
                continue;
            }
            $antes = $tokens[$i - 1] ?? null;
            if (is_array($antes) && in_array($antes[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON], true) && ($tokens[$i + 1] ?? null) === '(') {
                $linhas[] = $token[2];
            }
        }

        return $linhas;
    }
}
