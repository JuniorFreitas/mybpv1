<?php

namespace Tests\Unit\Upgrade\Laravel13;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RotasRegistradasTest extends TestCase
{
    /** Rotas que já apontavam para métodos inexistentes antes do Laravel 13; não adicionar novas. */
    private const BASELINE_SEM_METODO = 'tests/fixtures/rotas-sem-metodo-baseline.txt';

    #[Test]
    public function todas_as_rotas_apontam_para_controllers_existentes(): void
    {
        $semClasse = array_filter(
            $this->acoesDeController(),
            fn (array $acao) => !class_exists($acao['classe'])
        );

        $this->assertGreaterThan(100, count(Route::getRoutes()->getRoutes()));
        $this->assertSame([], array_column($semClasse, 'descricao'));
    }

    #[Test]
    public function nenhuma_rota_nova_aponta_para_metodo_inexistente(): void
    {
        $baseline = file(base_path(self::BASELINE_SEM_METODO), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        $novas = [];
        foreach ($this->acoesDeController() as $acao) {
            if (class_exists($acao['classe']) && !method_exists($acao['classe'], $acao['metodo'])
                && !in_array($acao['descricao'], $baseline, true)) {
                $novas[] = $acao['descricao'];
            }
        }

        $this->assertSame([], $novas, implode("\n", $novas));
    }

    /** @return list<array{classe: string, metodo: string, descricao: string}> */
    private function acoesDeController(): array
    {
        $acoes = [];

        foreach (Route::getRoutes()->getRoutes() as $rota) {
            $acao = $rota->getActionName();
            if ($acao === 'Closure' || str_starts_with($acao, 'Illuminate\\')) {
                continue;
            }

            [$classe, $metodo] = array_pad(explode('@', $acao, 2), 2, '__invoke');
            $acoes[] = [
                'classe' => $classe,
                'metodo' => $metodo,
                'descricao' => implode('|', $rota->methods()) . ' ' . $rota->uri() . ' -> ' . $acao,
            ];
        }

        return $acoes;
    }
}
