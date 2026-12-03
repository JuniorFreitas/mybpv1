# ADR-003: Idempotência, Lease com Fencing Token e Outbox Transacional

- **Status:** Aceito
- **Data:** 03/12/2026

## Contexto
AWS SQS Standard entrega mensagens com semântica *at-least-once* e possível reordenação. Além disso, falhas de rede após persistir um lote (e antes de receber o HTTP 200) ou desativação concorrente de uma conexão podem causar duplicação ou gravação indevida por um worker lento.

## Decisão
1. **Outbox transacional**: `integration_executions` e `integration_outbox` são gravadas na mesma transação `DB::transaction()`.
2. **Idempotência de execução**: constraint única `(tenant_id, operation, idempotency_key)`. Execuções manuais recebem chave própria; agendadas recebem chave por janela de tempo. Reentrega de execução em estado terminal (`succeeded`, `failed`, `cancelled`) é ignorada de forma segura.
3. **Lease + Fencing Token**: `POST /claim` valida exclusão mútua por `connection_id` no banco (nenhuma outra execução `running` com `lease_until > now()`), grava um `fencing_token` UUID novo e `lease_until = now + lease_ttl`. Todo `batches`/`complete`/`fail` exige `fencing_token` exato e lease vigente.
4. **Deduplicação de lotes e registros**: `integration_import_items` impõe unique `(execution_id, batch_id, external_id)` e `integration_mappings` impõe unique `(tenant_id, connection_id, resource_type, external_id)`.
5. **Avanço seguro de cursor**: `integration_sync_states.cursor` só avança após persistência confirmada dos lotes.

## Consequências
- **Positivas:** consistência forte sem Redis/locks distribuídos extras; proteção real contra split-brain de workers e reentregas da SQS.
- **Negativas:** ligeiro aumento na lógica transacional do `claim`/`batches`, plenamente compensado por índices compostos adequados.
