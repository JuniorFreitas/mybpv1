<?php

namespace Tests\Unit\Architecture;

use Tests\TestCase;

/**
 * E2-07 (etapa 6) — fora de `app/Http` (jobs, comandos, services) ninguém chama `logout()`.
 * O `logout()` troca o `remember_token` do usuário: numa rotina que "loga" um usuário só para ter
 * contexto, o "lembrar-me" dele caía a cada execução. Use `App\Infrastructure\Shared\Tenant\ComoUsuario` (ou
 * `App\Infrastructure\Shared\Queue\NaEmpresa`, quando só a empresa importa).
 */
class SemLogoutForaDoHttpTest extends TestCase
{
    public function test_nenhum_logout_fora_do_http(): void
    {
        $raiz = base_path();
        $achados = [];

        $arquivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz.'/app', \FilesystemIterator::SKIP_DOTS));
        foreach ($arquivos as $arquivo) {
            $relativo = substr($arquivo->getPathname(), strlen($raiz) + 1);
            if ($arquivo->getExtension() !== 'php' || str_starts_with($relativo, 'app/Http/')) {
                continue;
            }

            foreach ($this->linhasComLogout((string) file_get_contents($arquivo->getPathname())) as $linha) {
                $achados[] = "{$relativo}:{$linha}";
            }
        }

        $this->assertSame([], $achados, "logout() fora de app/Http (use ComoUsuario):\n".implode("\n", $achados));
    }

    public function test_detector_ignora_comentario_e_texto(): void
    {
        $codigo = <<<'PHP'
        <?php
        // Auth::logout();
        $a = 'auth()->logout()';
        Auth::logout();
        auth()->logout();
        $this->guard()->logout();
        PHP;

        $this->assertSame([4, 5, 6], $this->linhasComLogout($codigo));
    }

    /** @return list<int> */
    private function linhasComLogout(string $codigo): array
    {
        $tokens = array_values(array_filter(
            token_get_all($codigo),
            fn ($t) => ! is_array($t) || ! in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
        ));

        $linhas = [];
        foreach ($tokens as $i => $token) {
            if (! is_array($token) || $token[0] !== T_STRING || strtolower($token[1]) !== 'logout') {
                continue;
            }
            $antes = $tokens[$i - 1] ?? null;
            $depois = $tokens[$i + 1] ?? null;
            if (is_array($antes) && in_array($antes[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON], true) && $depois === '(') {
                $linhas[] = $token[2];
            }
        }

        return $linhas;
    }
}
