# Bench de listagens

Medição periódica de ganho: `php artisan mybp:bench-listagens`.

- Código: `app/Console/Commands/BenchListagensCommand.php`, `app/Support/Bench/*`
- Doc: `docs/BENCH_LISTAGENS.md`
- Skill: `.cursor/skills/mybp-bench-listagens/SKILL.md`

## Gotchas

- PHPUnit SQLite não mede tempo de MySQL.
- Listagens reais são POST `/g/.../atualizar` (não o GET da view).
- Auth no kernel: login + sessão no request; CSRF via `_token`.
- Working tree suja: não checkout `master` por cima. Snapshot JSON em `storage/app/bench/` (Docker local: volume `.deploy/storage/app`).
- Signature Artisan: não usar `{sha}` na descrição da option — o Symfony interpreta como argumento obrigatório.
- Container `mybpdp` não tem binário `git` nem `shell_exec`; SHA/branch vêm da leitura de `.git/HEAD`.
- Login local da sessão anterior (`adriano.marques`) pode não existir; `--empresa=104` escolhe o Administrador ativo.
- Recusar produção por padrão (`APP_ENV` local/testing).
- Tenant extra pode subir ms; P1 aparece na queda de queries; P4 no `--teto`.
