<?php

namespace Tests\Feature\Regressao;

use App\Http\Middleware\CheckPasswordReset;
use App\Models\Cliente;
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
use Tests\Support\BancoCompleto;
use Tests\TestCase;

/**
 * Regressão de rotas: chama TODAS as rotas do sistema, com o banco vazio (só uma empresa e um usuário).
 *
 * Cada classe filha define quem chama e o que é aceitável. O que já fugia da regra fica em
 * `tests/fixtures/regressao/<nome>.txt`; essa lista só pode diminuir. Rota nova entra sozinha: se ela
 * quebrar ou ficar aberta, o teste falha. Para regenerar de propósito:
 *
 *   ATUALIZAR_REGRESSAO=1 vendor/bin/phpunit tests/Feature/Regressao
 */
abstract class RegressaoDeRotas extends TestCase
{
    use BancoCompleto;

    /** Ferramentas de terceiros e encerramento de sessão. */
    private const IGNORAR = '~^(horizon|telescope|_debugbar|_ignition|sanctum|broadcasting|apps?/)|(^|/)logout$~';

    protected Cliente $empresa;

    protected User $usuario;

    /** As classes filhas ligam para chamar como o usuário logado. */
    protected bool $logado = false;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false, 'activitylog.enabled' => false, 'broadcasting.default' => 'null', 'logging.default' => 'null']);
        $this->criarBancoCompleto();
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        Notification::fake();
        foreach (array_keys(config('filesystems.disks')) as $disco) {
            Storage::fake($disco);
        }
        $this->withoutMiddleware([CheckPasswordReset::class, ThrottleRequests::class, ThrottleRequestsWithRedis::class]);

        [$this->empresa, $this->usuario] = $this->criarEmpresaEUsuario();
    }

    abstract protected function lista(): string;

    abstract protected function aceitavel(int $status): bool;

    protected function prepararChamador(): void {}

    public function test_todas_as_rotas(): void
    {
        $this->prepararChamador();
        $fora = [];
        $distribuicao = [];
        foreach ($this->rotas() as $chave => [$metodo, $uri]) {
            $status = $this->chamar($metodo, $uri);
            $distribuicao[$status] = ($distribuicao[$status] ?? 0) + 1;
            if (! $this->aceitavel($status)) {
                $fora[$chave] = "{$chave} {$status}";
            }
        }
        ksort($fora);
        ksort($distribuicao);
        // Guarda contra o teste passar sem testar: se o login se perder, quase tudo vira 401/302.
        $this->conferirAlcance($distribuicao);

        $arquivo = base_path("tests/fixtures/regressao/{$this->lista()}.txt");
        if (getenv('ATUALIZAR_REGRESSAO')) {
            file_put_contents($arquivo, implode("\n", $fora).($fora ? "\n" : ''));
        }
        $conhecidas = [];
        foreach (is_file($arquivo) ? file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $linha) {
            $conhecidas[substr($linha, 0, (int) strrpos($linha, ' '))] = $linha;
        }

        $novas = array_values(array_diff_key($fora, $conhecidas));
        $this->assertSame([], $novas, "Rota fora da regra (corrija; só registre na lista se for de propósito):\n".implode("\n", $novas));
        $resolvidas = array_values(array_diff_key($conhecidas, $fora));
        $this->assertSame([], $resolvidas, "Rota que já atende à regra: tire da lista {$this->lista()}.txt:\n".implode("\n", $resolvidas));
    }

    /** @param array<int, int> $distribuicao status => quantidade */
    protected function conferirAlcance(array $distribuicao): void {}

    /** @return array<string, array{0: string, 1: string}> */
    private function rotas(): array
    {
        $rotas = [];
        foreach (Route::getRoutes() as $rota) {
            /** @var Rota $rota */
            $uri = $rota->uri();
            if (preg_match(self::IGNORAR, $uri)) {
                continue;
            }
            $caminho = preg_replace('/\{[^}]+\?\}/', '', $uri);
            $caminho = preg_replace('/\{[^}]+\}/', '1', (string) $caminho);
            foreach (array_diff($rota->methods(), ['HEAD', 'OPTIONS', 'PATCH']) as $metodo) {
                $rotas["{$metodo} {$uri}"] = [$metodo, '/'.trim((string) $caminho, '/')];
            }
        }
        ksort($rotas);

        return $rotas;
    }

    private function chamar(string $metodo, string $uri): int
    {
        $nivelBuffer = ob_get_level();
        // Uma rota não pode trocar quem chama a próxima (nem o guard padrão, que rotas de API trocam).
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        if ($this->logado) {
            $this->actingAs($this->usuario->fresh() ?? $this->usuario, 'web');
        }
        DB::beginTransaction();
        try {
            ob_start();
            $status = $this->json($metodo, $uri, [], $metodo === 'GET' ? ['Accept' => 'text/html'] : [])->baseResponse->getStatusCode();
        } catch (\Throwable) {
            $status = 599;
        } finally {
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
