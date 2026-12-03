# ADR-005: Credenciais Write-Only via AWS SSM Parameter Store SecureString

- **Status:** Aceito
- **Data:** 03/12/2026

## Contexto
O conector VR Pontomais (quando autorizado) e outros provedores exigem credenciais por cliente. O PRD exige que senhas sejam write-only, nunca persistidas em texto puro no banco, nunca retornadas em API, logs ou fila SQS, e armazenadas em SSM Parameter Store Standard `SecureString` com chave gerenciada `aws/ssm`.

## Decisão
1. Definir a interface `CredentialStoreInterface` (DIP):
   - `AwsSsmCredentialStore` (produção/homologação): grava JSON `{"username":"...","password":"..."}` em `/mybp/{env}/integrations/tenant-{tenantId}/conn-{connectionId}/v{version}` como `Type=SecureString` (chave padrão `aws/ssm`), sobrescrevendo apenas novas versões e deletando a referência anterior após persistir a nova `credential_ref` no banco.
   - `EncryptedLocalCredentialStore` (exclusivamente para `local`/`testing`, bloqueado com exceção se `app()->environment('production')`): armazena blob criptografado via `Crypt::encryptString` em arquivo/cache efêmero local para testes sem custo AWS.
2. O banco guarda apenas `credential_ref` (string do caminho) e `credential_version` (inteiro), além de `has_credentials` booleano derivado na API.
3. A Lambda recebe `credential_ref` exclusivamente como resposta de um `POST /claim` validado, lê do SSM em tempo de execução (`WithDecryption=true`), mantém somente em memória durante a invocação e nunca registra em log.

## Consequências
- **Positivas:** custo mínimo (SSM Standard é gratuito e `aws/ssm` não cobra chave CMK mensal), rotação auditável e superfície mínima de vazamento.
- **Negativas:** depende de IAM bem escopado no ECS (somente `PutParameter`/`DeleteParameter`) e na Lambda (somente `GetParameter`).
