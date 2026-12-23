<?php

namespace Tests\Feature\Regressao;

use App\Http\Middleware\CheckPasswordReset;
use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Routing\Route as Rota;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\BancoCompleto;
use Tests\TestCase;

/**
 * Matriz de permissões, pelo caminho real (grupo → habilidades → gate), para toda rota protegida por
 * `can:` ou por `config/permissoes_rotas.php`:
 *  - quem tem TODAS as permissões menos a da rota é barrado;
 *  - quem tem SÓ a permissão da rota não é barrado.
 * Rota protegida nova entra sozinha. O que já exige uma segunda permissão fica em `permissao-extra.txt`.
 */
class MatrizDePermissoesTest extends TestCase
{
    use BancoCompleto;

    private const BARRADO = [401, 403, 404, 419];

    private User $usuario;

    /** @var array<string, int> nome da permissão => id */
    private array $habilidades = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false, 'broadcasting.default' => 'null', 'logging.default' => 'null']);
        $this->criarBancoCompleto();
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        Notification::fake();
        foreach (array_keys(config('filesystems.disks')) as $disco) {
            Storage::fake($disco);
        }
        $this->withoutMiddleware([CheckPasswordReset::class, ThrottleRequests::class, ThrottleRequestsWithRedis::class]);
        [, $this->usuario] = $this->criarEmpresaEUsuario();
    }

    /** @var array<string, int> */
    private array $transacaoDesbalanceada = [];

    public function test_sem_a_permissao_barra_e_com_ela_libera(): void
    {
        $rotas = $this->rotasProtegidas();
        $this->assertGreaterThan(400, count($rotas), 'As rotas protegidas não foram encontradas.');

        $nomes = array_unique(array_merge(...array_column($rotas, 2)));
        foreach ($nomes as $nome) {
            $this->habilidades[$nome] = DB::table('habilidades')->insertGetId(['nome' => $nome, 'descricao' => $nome]);
        }

        $vazou = [];
        $extra = [];
        $liberadas = 0;
        foreach ($rotas as $chave => [$metodo, $uri, $exigidas]) {
            $status = $this->chamarCom(array_diff($nomes, $exigidas), $metodo, $uri);
            if (! in_array($status, self::BARRADO, true)) {
                $vazou[] = "{$chave} [".implode(',', $exigidas)."] {$status}";
            }

            $status = $this->chamarCom($exigidas, $metodo, $uri);
            if ($status === 403) {
                $extra[$chave] = "{$chave} [".implode(',', $exigidas).']';
            } elseif ($status < 400) {
                $liberadas++;
            }
        }

        $this->assertSame([], $vazou, "Respondeu para quem não tem a permissão:\n".implode("\n", $vazou));
        // Guarda contra o teste passar sem testar (login perdido barraria tudo).
        $this->assertGreaterThan(150, $liberadas, 'Quase nada liberou: o login ou os gates não funcionaram.');

        $this->assertSame([], array_keys($this->transacaoDesbalanceada), 'Rota com transação desbalanceada (nível final): '.json_encode($this->transacaoDesbalanceada));

        ksort($extra);
        $arquivo = base_path('tests/fixtures/regressao/permissao-extra.txt');
        if (getenv('ATUALIZAR_REGRESSAO')) {
            file_put_contents($arquivo, implode("\n", $extra).($extra ? "\n" : ''));
        }
        $conhecidas = is_file($arquivo) ? file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        $this->assertSame([], array_values(array_diff($extra, $conhecidas)), 'Barrou quem tem a permissão da rota.');
        $this->assertSame([], array_values(array_diff($conhecidas, $extra)), 'Já libera: tire de permissao-extra.txt.');
    }

    /** @return array<string, array{0: string, 1: string, 2: list<string>}> */
    private function rotasProtegidas(): array
    {
        $rotas = [];
        $mapa = config('permissoes_rotas');
        foreach (Route::getRoutes() as $rota) {
            /** @var Rota $rota */
            $exigidas = [];
            foreach ($rota->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'can:')) {
                    $exigidas[] = explode(',', substr($middleware, 4))[0];
                }
            }
            $exigidas = array_values(array_unique(array_merge($exigidas, $mapa[$rota->getActionName()] ?? [])));
            if ($exigidas === [] || str_starts_with($rota->uri(), 'horizon')) {
                continue;
            }
            $caminho = preg_replace(['/\{[^}]+\?\}/', '/\{[^}]+\}/'], ['', '1'], $rota->uri());
            foreach (array_diff($rota->methods(), ['HEAD', 'OPTIONS', 'PATCH']) as $metodo) {
                $rotas["{$metodo} {$rota->uri()}"] = [$metodo, '/'.trim((string) $caminho, '/'), $exigidas];
            }
        }
        ksort($rotas);

        return $rotas;
    }

    /** @param array<int, string> $permissoes */
    private function chamarCom(array $permissoes, string $metodo, string $uri): int
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $nivelBuffer = ob_get_level();
        DB::beginTransaction();
        try {
            DB::table('papeis_habilidades')->delete();
            DB::table('papeis_habilidades')->insert(array_map(
                fn (string $nome) => ['papel_id' => $this->usuario->grupo_id, 'habilidade_id' => $this->habilidades[$nome]],
                array_values($permissoes)
            ));
            $this->actingAs(User::withoutGlobalScopes()->findOrFail($this->usuario->id), 'web');
            ob_start();
            $status = $this->json($metodo, $uri, [], $metodo === 'GET' ? ['Accept' => 'text/html'] : [])->baseResponse->getStatusCode();
        } catch (HttpException $e) {
            $status = $e->getStatusCode();
        } finally {
            // A rota tem de devolver a transação como recebeu: commit ou rollback sobrando grava dado pela metade.
            if (DB::transactionLevel() !== 1) {
                $this->transacaoDesbalanceada["{$metodo} {$uri}"] = DB::transactionLevel();
            }
            while (ob_get_level() > $nivelBuffer) {
                ob_end_clean();
            }
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        }

        return $status;
    }
}
