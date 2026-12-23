<?php

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;

/** Dois defeitos que deixaram telas quebradas sem ninguém perceber. */
class TelasVueTest extends TestCase
{
    public function test_script_de_tela_nao_usa_a_aplicacao_como_se_fosse_o_componente(): void
    {
        $erradas = [];
        foreach ($this->entradas() as $arquivo => $codigo) {
            if (preg_match('/^const app = createApp\(/m', $codigo)
                && preg_match('/(?<![\w.])app\.(?!(mount|use|component|config|directive|provide|unmount|mixin)\b)[$a-zA-Z_]/', $codigo)) {
                $erradas[] = $arquivo;
            }
        }

        $this->assertSame([], $erradas, 'Use o retorno do mount: const raiz = app.mount(\'#app\').');
    }

    public function test_raiz_nao_tem_o_nome_de_um_componente_que_ela_usa(): void
    {
        $erradas = [];
        foreach ($this->entradas() as $arquivo => $codigo) {
            if (preg_match("/createApp\(\{\s*(?:\/\/[^\n]*\n\s*)*name:\s*'(\w+)'/", $codigo, $m)
                && preg_match("/components:\s*\{[^}]*\b{$m[1]}\b/", $codigo)) {
                $erradas[] = $arquivo;
            }
        }

        $this->assertSame([], $erradas, 'O Vue renderizaria a própria raiz sem fim (estouro de pilha).');
    }

    /** @return array<string, string> só o que entra no build */
    private function entradas(): array
    {
        $base = dirname(__DIR__, 3);
        $todas = [];
        $lista = (array) json_decode((string) file_get_contents($base.'/scripts/vite-entries.json'), true);
        array_walk_recursive($lista, function ($arquivo) use ($base, &$todas) {
            if (str_ends_with((string) $arquivo, '.js') && is_file($base.'/'.$arquivo)) {
                $todas[$arquivo] = (string) file_get_contents($base.'/'.$arquivo);
            }
        });
        $this->assertNotEmpty($todas);

        return $todas;
    }
}
