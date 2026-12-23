<?php

namespace Tests\Support;

use Database\Factories\EmpresaFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;

/** Todas as tabelas do sistema em SQLite em memória (só estrutura), com as funções do MySQL mais usadas. */
trait BancoCompleto
{
    protected function criarBancoCompleto(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('A regressão só roda em SQLite em memória (AGENTS.md §16).');
        }

        $pdo = DB::connection()->getPdo();
        $pdo->exec((string) file_get_contents(base_path('tests/Support/esquema/completo.sql')));
        FuncoesMysql::registrar($pdo);
    }

    /** Empresa e usuário com grupo ativo, o mínimo para o sistema reconhecer o login. */
    protected function criarEmpresaEUsuario(): array
    {
        $empresa = EmpresaFactory::new()->create();
        $papel = DB::table('papeis')->insertGetId(['nome' => 'Regressão', 'descricao' => 'Regressão', 'ativo' => true, 'empresa_id' => $empresa->id]);

        // Como no sistema real, a empresa enxerga a si mesma na carteira de clientes.
        DB::table('empresa_clientes')->insert(['empresa_id' => $empresa->id, 'cliente_id' => $empresa->id]);

        return [$empresa, UserFactory::new()->daEmpresa($empresa)->create(['grupo_id' => $papel])];
    }

    /** Insere uma linha preenchendo sozinho as colunas obrigatórias que o teste não informou. */
    protected function inserir(string $tabela, array $dados = []): int
    {
        foreach (DB::select("pragma table_info(\"{$tabela}\")") as $coluna) {
            if ($coluna->notnull && $coluna->dflt_value === null && ! $coluna->pk && ! array_key_exists($coluna->name, $dados)) {
                $dados[$coluna->name] = $coluna->type === 'text' ? 'x' : 1;
            }
        }

        return (int) DB::table($tabela)->insertGetId($dados);
    }
}
