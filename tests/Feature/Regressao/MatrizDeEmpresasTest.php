<?php

namespace Tests\Feature\Regressao;

use App\Http\Middleware\CheckPasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route as Rota;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use ReflectionNamedType;
use Tests\Support\BancoCompleto;
use Tests\TestCase;

/**
 * Toda rota que recebe um registro com `empresa_id` (ler, alterar ou excluir) é chamada por um usuário com TODAS as
 * permissões, apontando para um registro de outra empresa. Não pode responder com sucesso nem mudar o registro.
 * Só cobre parâmetros ligados a um Model; número solto no endereço precisa de teste próprio.
 */
class MatrizDeEmpresasTest extends TestCase
{
    use BancoCompleto;

    private const LISTA = __DIR__.'/../../fixtures/regressao/outra-empresa.txt';

    public function test_registro_de_outra_empresa_nao_abre_nem_muda(): void
    {
        config(['activitylog.enabled' => false]);
        $this->criarBancoCompleto();
        [, $usuario] = $this->criarEmpresaEUsuario();
        [$outra] = $this->criarEmpresaEUsuario();
        Gate::before(fn () => true);
        $this->withoutMiddleware(CheckPasswordReset::class);

        $achados = [];
        $testadas = 0;
        foreach (Route::getRoutes() as $rota) {
            $alvo = str_starts_with($rota->uri(), 'g/') ? $this->modeloDaRota($rota) : null;
            if ($alvo === null) {
                continue;
            }
            [$parametro, $modelo] = $alvo;
            $metodo = $rota->methods()[0];
            $nivel = DB::transactionLevel();

            DB::beginTransaction();
            try {
                $id = $this->inserir($modelo->getTable(), ['empresa_id' => $outra->id]);
                // Há modelo cuja chave é a própria empresa (ex.: configurações da empresa).
                $id = $modelo->getKeyName() === 'empresa_id' ? $outra->id : $id;
                $antes = (array) DB::table($modelo->getTable())->where($modelo->getKeyName(), $id)->first();
                $this->assertNotEmpty($antes, "Registro de teste não encontrado em {$modelo->getTable()}.");
                $chave = $antes[$modelo->getRouteKeyName()] ?? $id;
                $uri = preg_replace('/\{[^}]+\}/', '1', str_replace('{'.$parametro.'}', (string) $chave, $rota->uri()));

                $resposta = $this->actingAs($usuario)->json($metodo, $uri, []);
                $depois = DB::table($modelo->getTable())->where($modelo->getKeyName(), $id)->first();
                $testadas++;

                if ($depois === null || (array) $depois != $antes) {
                    $achados[] = "{$metodo} {$rota->uri()} mudou o registro";
                } elseif ($resposta->status() >= 200 && $resposta->status() < 300) {
                    $achados[] = "{$metodo} {$rota->uri()} respondeu {$resposta->status()}";
                }
            } finally {
                while (DB::transactionLevel() > $nivel) {
                    DB::rollBack();
                }
            }
        }

        $this->assertGreaterThan(80, $testadas, 'Poucas rotas exercitadas: a varredura deixou de funcionar.');
        $this->conferirLista($achados);
    }

    /** @return array{0: string, 1: Model}|null */
    private function modeloDaRota(Rota $rota): ?array
    {
        if (! str_contains($rota->getActionName(), '@')) {
            return null;
        }
        foreach ($rota->signatureParameters() as $p) {
            $tipo = $p->getType() instanceof ReflectionNamedType ? $p->getType()->getName() : '';
            if (! is_subclass_of($tipo, Model::class)) {
                continue;
            }
            $modelo = new $tipo;
            foreach ($rota->parameterNames() as $nome) {
                if (strcasecmp(str_replace('_', '', $nome), str_replace('_', '', $p->getName())) === 0 && Schema::hasColumn($modelo->getTable(), 'empresa_id')) {
                    return [$nome, $modelo];
                }
            }
        }

        return null;
    }

    /** @param list<string> $achados */
    private function conferirLista(array $achados): void
    {
        sort($achados);
        if (getenv('ATUALIZAR_REGRESSAO')) {
            file_put_contents(self::LISTA, implode('', array_map(fn ($l) => "{$l}\n", $achados)));
        }
        $conhecidos = is_file(self::LISTA) ? array_filter(explode("\n", (string) file_get_contents(self::LISTA))) : [];

        $this->assertSame([], array_values(array_diff($achados, $conhecidos)), 'Rota alcança registro de outra empresa.');
        $this->assertSame([], array_values(array_diff($conhecidos, $achados)), 'Já resolvido: tire de outra-empresa.txt.');
    }
}
