<?php

namespace Tests\Feature\Regressao;

use App\Http\Middleware\CheckPasswordReset;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\BancoCompleto;
use Tests\TestCase;

/**
 * Toda listagem é pesquisada com texto e com parâmetros estranhos. A consulta só roda quando há filtro, por isso
 * a varredura com corpo vazio não pegava busca apontando para coluna que não existe.
 */
class BuscasDasListagensTest extends TestCase
{
    use BancoCompleto;

    private const LISTA = __DIR__.'/../../fixtures/regressao/busca-com-erro.txt';

    #[Test]
    public function nenhuma_listagem_quebra_ao_pesquisar(): void
    {
        config(['activitylog.enabled' => false]);
        $this->criarBancoCompleto();
        [, $usuario] = $this->criarEmpresaEUsuario();
        Gate::before(fn () => true);
        $this->withoutMiddleware(CheckPasswordReset::class);

        $corpo = ['campoBusca' => "d'Ávila 100%", 'ordem' => 'qualquer', 'ordenacao' => 'qualquer', 'campoCPF' => '000.000.000-00', 'page' => 1, 'pages' => 20];
        $erros = [];
        $listagens = 0;
        foreach (Route::getRoutes() as $rota) {
            $uri = $rota->uri();
            if (! in_array('POST', $rota->methods(), true) || ! str_starts_with($uri, 'g/') || str_contains($uri, '{') || ! str_ends_with($uri, '/atualizar')) {
                continue;
            }
            $listagens++;
            if ($this->actingAs($usuario)->postJson($uri, $corpo)->status() >= 500) {
                $erros[] = $uri;
            }
        }
        sort($erros);
        if (getenv('ATUALIZAR_REGRESSAO')) {
            file_put_contents(self::LISTA, implode('', array_map(fn ($l) => "{$l}\n", $erros)));
        }
        $conhecidas = is_file(self::LISTA) ? array_filter(explode("\n", (string) file_get_contents(self::LISTA))) : [];

        $this->assertGreaterThan(60, $listagens);
        $this->assertSame([], array_values(array_diff($erros, $conhecidas)), 'Listagem quebra ao pesquisar.');
        $this->assertSame([], array_values(array_diff($conhecidas, $erros)), 'Já resolvido: tire de busca-com-erro.txt.');
    }
}
