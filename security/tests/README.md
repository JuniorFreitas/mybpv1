# Security Test Suites — MyBPIN

Todos os testes de segurança rodam **exclusivamente em memória** (SQLite `:memory:` via `phpunit.xml`) e nunca acessam o banco de dados real.

## Suíte Principal da Auditoria DevTeam
- `tests/Feature/Security/DevTeamSecurityAuditRemediationTest.php` (14 testes / 64 asserções)

## Suítes de Segurança Complementares Existentes
- `tests/Unit/Tenant/ScopeEmpresaFailClosedTest.php`
- `tests/Unit/Tenant/ScopeClientesEmpresaIsolamentoTest.php`
- `tests/Unit/Architecture/WithoutGlobalScopesHeuristicTest.php`
- `tests/Unit/Support/SafeHtmlSanitizerTest.php`
- `tests/Unit/Rules/RecaptchaFailClosedTest.php`
- `tests/Feature/UsuarioIdorTenantTest.php`
- `tests/Feature/SegurancaIdorRegressaoTest.php`
- `tests/Feature/PortalVagasBffIdorTest.php`
- `tests/Feature/Auth/MfaLoginWebTest.php`
- `tests/Feature/Security/OcorrenciaRespostaXssTest.php`
- `tests/Feature/Security/LegacyVagaApiSegurancaTest.php`
- `tests/Feature/Security/PerfilUsuarioSegurancaTest.php`

## Execução

```bash
php -d memory_limit=512M ./vendor/bin/phpunit tests/Feature/Security/DevTeamSecurityAuditRemediationTest.php
```
