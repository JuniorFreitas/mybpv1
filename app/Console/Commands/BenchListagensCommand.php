<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Bench\CatalogoListagens;
use App\Support\Bench\ComparadorSnapshots;
use App\Support\Bench\EstatisticasAmostra;
use App\Support\Bench\ExecutorListagem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Bench periódico das listagens: tempo, queries, SQL e memória.
 *
 * Exemplos:
 *  php artisan mybp:bench-listagens --user=adriano.marques --label=depois
 *  php artisan mybp:bench-listagens --compare=storage/app/bench/antes.json --contra=storage/app/bench/depois.json
 */
class BenchListagensCommand extends Command
{
    protected $signature = 'mybp:bench-listagens
        {--user= : ID ou login do usuário autenticado no bench}
        {--empresa= : Se não houver --user, usa o primeiro usuário ativo da empresa}
        {--cenario=* : Chaves do catálogo (vazio = todas)}
        {--pages=20 : Itens por página no cenário padrão}
        {--teto : Também mede pages=500 para evidenciar o teto P4}
        {--pages-teto=500 : Valor de pages no cenário teto}
        {--warmup=1 : Requests descartadas antes da amostra}
        {--iterations=5 : Repetições usadas na mediana}
        {--label=atual : Rótulo do snapshot}
        {--output= : Caminho do JSON (default storage/app/bench/label-sha.json)}
        {--compare= : Snapshot anterior (antes)}
        {--contra= : Snapshot posterior (depois)}
        {--force : Permite rodar fora de local/testing}';

    protected $description = 'Mede tempo, queries, SQL e memória das listagens para comparar ganhos';

    public function handle(ExecutorListagem $executor): int
    {
        if ($this->option('compare') || $this->option('contra')) {
            return $this->compararSnapshots();
        }

        if (!$this->ambientePermitido()) {
            $this->error('Bench de listagens só roda em local/testing. Use --force se for homologação consciente.');

            return self::FAILURE;
        }

        if (config('database.default') === 'sqlite') {
            $this->error('Este bench mede o MySQL local. PHPUnit/SQLite não serve como proxy de tempo.');

            return self::FAILURE;
        }

        $user = $this->resolverUsuario();
        if (!$user) {
            $this->error('Informe --user=ID|login ou --empresa=ID com um usuário ativo.');

            return self::FAILURE;
        }

        if (method_exists($user, 'needsPasswordReset') && $user->needsPasswordReset()) {
            $this->error('O usuário informado precisa redefinir a senha; escolha outro --user.');

            return self::FAILURE;
        }

        $pages = max(1, (int) $this->option('pages'));
        $pagesTeto = max(1, (int) $this->option('pages-teto'));
        $warmup = max(0, (int) $this->option('warmup'));
        $iterations = max(1, (int) $this->option('iterations'));
        $cenarios = CatalogoListagens::filtrar(
            array_values(array_filter((array) $this->option('cenario'))),
            (bool) $this->option('teto'),
            $pages,
            $pagesTeto
        );

        if ($cenarios === []) {
            $this->error('Nenhum cenário encontrado. Use --cenario=historico (veja o catálogo no código).');

            return self::FAILURE;
        }

        $executor->autenticar($user);

        $this->info('=== Bench de listagens ===');
        $this->line('user_id     : ' . $user->id);
        $this->line('empresa_id  : ' . $user->empresa_id);
        $this->line('label       : ' . $this->option('label'));
        $this->line('warmup      : ' . $warmup);
        $this->line('iterations  : ' . $iterations);
        $this->line('pages       : ' . $pages . ((bool) $this->option('teto') ? " + teto {$pagesTeto}" : ''));
        $this->newLine();

        $resultadoCenarios = [];
        $falhas = 0;

        foreach ($cenarios as $chave => $cenario) {
            $this->output->write("→ {$chave} {$cenario['uri']} ");
            for ($i = 0; $i < $warmup; $i++) {
                $executor->executar($cenario['uri'], $cenario['payload']);
            }

            $amostras = [];
            for ($i = 0; $i < $iterations; $i++) {
                $amostras[] = $executor->executar($cenario['uri'], $cenario['payload']);
            }

            $status = $amostras[array_key_last($amostras)]['status'];
            if ($status !== 200) {
                $falhas++;
            }

            $this->line(sprintf(
                'HTTP %d  %.1f ms  %d queries',
                $status,
                EstatisticasAmostra::mediana(array_column($amostras, 'ms')),
                (int) EstatisticasAmostra::mediana(array_column($amostras, 'queries'))
            ));

            $resultadoCenarios[$chave] = [
                'nome' => $cenario['nome'],
                'grupo' => $cenario['grupo'],
                'uri' => $cenario['uri'],
                'status' => $status,
                'total' => $amostras[array_key_last($amostras)]['total'],
                'bytes' => $amostras[array_key_last($amostras)]['bytes'],
                'mediana_ms' => round(EstatisticasAmostra::mediana(array_column($amostras, 'ms')), 2),
                'mediana_queries' => round(EstatisticasAmostra::mediana(array_column($amostras, 'queries')), 2),
                'mediana_sql_ms' => round(EstatisticasAmostra::mediana(array_column($amostras, 'sql_ms')), 2),
                'mediana_mem_kb' => round(EstatisticasAmostra::mediana(array_column($amostras, 'mem_kb')), 1),
                'amostras' => array_map(static fn (array $a) => [
                    'status' => $a['status'],
                    'ms' => round($a['ms'], 2),
                    'queries' => $a['queries'],
                    'sql_ms' => round($a['sql_ms'], 2),
                    'mem_kb' => round($a['mem_kb'], 1),
                ], $amostras),
            ];
        }

        $snapshot = [
            'versao' => 1,
            'gerado_em' => now()->toIso8601String(),
            'label' => (string) $this->option('label'),
            'git' => $this->gitMeta(),
            'user_id' => $user->id,
            'empresa_id' => $user->empresa_id,
            'pages' => $pages,
            'warmup' => $warmup,
            'iterations' => $iterations,
            'conexao' => config('database.default'),
            'cenarios' => $resultadoCenarios,
        ];

        $this->table(
            ['cenário', 'HTTP', 'total', 'ms', 'queries', 'SQL ms', 'mem KB'],
            collect($resultadoCenarios)->map(fn (array $c, string $chave) => [
                $chave,
                (string) $c['status'],
                $c['total'] === null ? '-' : (string) $c['total'],
                number_format($c['mediana_ms'], 1, ',', '.'),
                number_format($c['mediana_queries'], 0, ',', '.'),
                number_format($c['mediana_sql_ms'], 1, ',', '.'),
                number_format($c['mediana_mem_kb'], 0, ',', '.'),
            ])->values()->all()
        );

        $path = $this->caminhoSaida();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);

        $this->newLine();
        $this->info('Snapshot: ' . $path);
        $this->comment('Compare com: php artisan mybp:bench-listagens --compare=ANTES.json --contra=' . $path);
        if ($falhas > 0) {
            $this->warn("{$falhas} cenário(s) não retornaram HTTP 200 (permissão ou rota). Os demais seguem válidos.");
        }

        return $falhas === count($resultadoCenarios) ? self::FAILURE : self::SUCCESS;
    }

    private function compararSnapshots(): int
    {
        $antesPath = (string) $this->option('compare');
        $depoisPath = (string) $this->option('contra');
        if ($antesPath === '' || $depoisPath === '') {
            $this->error('Comparação exige --compare=antes.json e --contra=depois.json');

            return self::FAILURE;
        }

        $antes = $this->lerSnapshot($antesPath);
        $depois = $this->lerSnapshot($depoisPath);
        if ($antes === null || $depois === null) {
            return self::FAILURE;
        }

        if (($antes['empresa_id'] ?? null) !== ($depois['empresa_id'] ?? null)) {
            $this->warn('Os snapshots são de empresas diferentes; o ganho de tempo não é comparável.');
        }

        $this->info('=== Comparação de bench ===');
        $this->line('antes  : ' . ($antes['label'] ?? '?') . ' @ ' . ($antes['git']['sha'] ?? '?'));
        $this->line('depois : ' . ($depois['label'] ?? '?') . ' @ ' . ($depois['git']['sha'] ?? '?'));
        $this->newLine();

        $linhas = ComparadorSnapshots::comparar($antes, $depois);
        $this->table(
            ['cenário', 'ms antes', 'ms depois', 'ganho %', 'q antes', 'q depois', 'SQL antes', 'SQL depois'],
            collect($linhas)->map(fn (array $l) => [
                $l['cenario'],
                $this->fmt($l['ms_antes']),
                $this->fmt($l['ms_depois']),
                $l['ganho_ms_pct'] === null ? '-' : number_format($l['ganho_ms_pct'], 1, ',', '.') . '%',
                $this->fmt($l['queries_antes'], 0),
                $this->fmt($l['queries_depois'], 0),
                $this->fmt($l['sql_antes']),
                $this->fmt($l['sql_depois']),
            ])->all()
        );

        $this->comment('Ganho positivo = depois ficou menor (mais rápido ou menos queries).');
        $this->comment('Tenant extra pode subir alguns ms e ainda assim ser o resultado correto.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lerSnapshot(string $path): ?array
    {
        $absoluto = $this->absoluto($path);
        if (!is_file($absoluto)) {
            $this->error("Snapshot não encontrado: {$path}");

            return null;
        }

        $json = json_decode((string) file_get_contents($absoluto), true);
        if (!is_array($json) || !isset($json['cenarios'])) {
            $this->error("Snapshot inválido: {$path}");

            return null;
        }

        return $json;
    }

    private function resolverUsuario(): ?User
    {
        $userOpt = trim((string) $this->option('user'));
        if ($userOpt !== '') {
            $query = User::query()->where('ativo', true);
            if (ctype_digit($userOpt)) {
                return $query->whereKey((int) $userOpt)->first();
            }

            return $query->where('login', $userOpt)->first();
        }

        $empresa = (int) $this->option('empresa');
        if ($empresa <= 0) {
            return null;
        }

        return User::query()
            ->where('empresa_id', $empresa)
            ->where('ativo', true)
            ->whereIn('tipo', [User::ADMINISTRADOR, User::SUPORTE, User::FUNCIONARIO])
            ->orderByRaw("CASE tipo WHEN 'Administrador' THEN 0 WHEN 'Suporte' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->first();
    }

    private function ambientePermitido(): bool
    {
        if ($this->option('force')) {
            return true;
        }

        return app()->environment(['local', 'testing']);
    }

    /**
     * @return array{sha: string, branch: string, dirty: bool|null}
     */
    private function gitMeta(): array
    {
        $viaBinario = $this->git('rev-parse --short HEAD');
        if ($viaBinario !== '') {
            return [
                'sha' => $viaBinario,
                'branch' => $this->git('rev-parse --abbrev-ref HEAD'),
                'dirty' => $this->git('status --porcelain') !== '',
            ];
        }

        return $this->gitMetaPorArquivo();
    }

    /**
     * O container local não tem o binário git; lê .git direto.
     *
     * @return array{sha: string, branch: string, dirty: bool|null}
     */
    private function gitMetaPorArquivo(): array
    {
        $gitDir = base_path('.git');
        $head = is_file($gitDir . '/HEAD') ? trim((string) file_get_contents($gitDir . '/HEAD')) : '';
        $branch = '';
        $sha = '';

        if (str_starts_with($head, 'ref:')) {
            $ref = trim(substr($head, 4));
            $branch = str_starts_with($ref, 'refs/heads/') ? substr($ref, strlen('refs/heads/')) : $ref;
            $refFile = $gitDir . '/' . $ref;
            if (is_file($refFile)) {
                $sha = substr(trim((string) file_get_contents($refFile)), 0, 7);
            }
        } elseif ($head !== '') {
            $sha = substr($head, 0, 7);
            $branch = 'detached';
        }

        return [
            'sha' => $sha,
            'branch' => $branch,
            'dirty' => null,
        ];
    }

    private function git(string $args): string
    {
        try {
            $result = Process::path(base_path())->run('git ' . $args);
        } catch (\Throwable) {
            return '';
        }

        if (!$result->successful()) {
            return '';
        }

        return trim($result->output());
    }

    private function caminhoSaida(): string
    {
        $output = trim((string) $this->option('output'));
        if ($output !== '') {
            return $this->absoluto($output);
        }

        $label = preg_replace('/[^a-zA-Z0-9._-]+/', '-', (string) $this->option('label')) ?: 'atual';
        $sha = $this->gitMeta()['sha'] ?: 'semgit';

        return storage_path('app/bench/' . $label . '-' . $sha . '.json');
    }

    private function absoluto(string $path): string
    {
        if ($path !== '' && $path[0] === '/') {
            return $path;
        }

        return base_path($path);
    }

    private function fmt(mixed $valor, int $dec = 1): string
    {
        if ($valor === null) {
            return '-';
        }

        return number_format((float) $valor, $dec, ',', '.');
    }
}
