<?php

namespace Tests\Unit\Architecture;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * E2-04 — `env()` só dentro de config/. Fora dele, com `php artisan config:cache` e variáveis
 * vindas de um .env, a chamada volta null. Leia o valor com `config('arquivo.chave')`.
 *
 * O Larastan (`larastan.noEnvCallsOutsideOfConfig`) cobre app/ e routes/; este teste cobre
 * também as views Blade (compiladas antes de analisar) e database/.
 */
class SemEnvForaDeConfigTest extends TestCase
{
    private const PASTAS = ['app', 'bootstrap', 'database', 'routes', 'resources/views'];

    public function test_nenhum_env_fora_de_config(): void
    {
        $raiz = base_path();
        $achados = [];

        foreach (self::PASTAS as $pasta) {
            $arquivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz.'/'.$pasta, \FilesystemIterator::SKIP_DOTS));
            foreach ($arquivos as $arquivo) {
                $caminho = $arquivo->getPathname();
                $relativo = substr($caminho, strlen($raiz) + 1);
                if ($arquivo->getExtension() !== 'php' || str_starts_with($relativo, 'bootstrap/cache/')) {
                    continue;
                }

                $codigo = file_get_contents($caminho);
                if (str_ends_with($caminho, '.blade.php')) {
                    $codigo = Blade::compileString($codigo);
                }

                foreach ($this->linhasComEnv($codigo) as $linha) {
                    $achados[] = str_ends_with($caminho, '.blade.php') ? $relativo : "{$relativo}:{$linha}";
                }
            }
        }

        $this->assertSame([], array_values(array_unique($achados)), "env() fora de config/ (use config()):\n".implode("\n", array_unique($achados)));
    }

    public function test_detector_ignora_comentario_metodo_e_texto(): void
    {
        $codigo = <<<'PHP'
        <?php
        // env('NO_COMENTARIO')
        $a = $obj->env('METODO');
        $b = Foo::env('ESTATICO');
        $c = 'env("TEXTO")';
        $d = env('REAL');
        $e = \env('REAL_COM_BARRA');
        PHP;

        $this->assertSame([6, 7], $this->linhasComEnv($codigo));
        $this->assertCount(1, $this->linhasComEnv(Blade::compileString("<a href=\"{{ env('APP_URL') }}\">x</a>")));
    }

    /**
     * @return list<int>
     */
    private function linhasComEnv(string $codigo): array
    {
        $toks = array_values(array_filter(
            token_get_all($codigo),
            fn ($t) => ! is_array($t) || ! in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
        ));
        $linhas = [];

        foreach ($toks as $i => $t) {
            $ehEnv = is_array($t)
                && (($t[0] === T_STRING && strtolower($t[1]) === 'env') || ($t[0] === T_NAME_FULLY_QUALIFIED && strtolower($t[1]) === '\\env'));
            if (! $ehEnv || ($toks[$i + 1] ?? null) !== '(') {
                continue;
            }

            $anterior = $toks[$i - 1] ?? null;
            if (is_array($anterior) && in_array($anterior[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true)) {
                continue;
            }

            $linhas[] = $t[2];
        }

        return $linhas;
    }
}
