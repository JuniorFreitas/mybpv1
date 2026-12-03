# ADR-002: Autenticação da API Interna via HMAC-SHA256 + Anti-Replay

- **Status:** Aceito
- **Data:** 03/12/2026

## Contexto
O worker Go na Lambda não acessa o banco do MyBP diretamente; toda interação (`claim`, `batches`, `complete`, `fail`) ocorre via HTTPS sobre `/api/v3/internal/integrations/*`. O PRD proíbe reutilizar tokens globais legados (`X_API_TOKEN`) e exige proteção contra replay e suporte a rotação sem indisponibilidade.

## Decisão
Implementar autenticação por assinatura **HMAC-SHA256** dedicada com:
- `X-Mybp-Key-Id` (suporta chave `current` e `previous` para rotação zero-downtime)
- `X-Mybp-Timestamp` (UTC epoch em segundos, janela ±300s)
- `X-Mybp-Nonce` (UUID único por request, registrado em cache por 600s para bloqueio de replay)
- `X-Mybp-Content-SHA256` (hash SHA-256 do payload bruto)
- `X-Mybp-Signature` (`HMAC-SHA256(secret, "{METHOD}\n{PATH}\n{TIMESTAMP}\n{NONCE}\n{CONTENT_SHA256}")`)

A verificação usa comparação em tempo constante (`hash_equals` / `hmac.Equal`). A assinatura autentica apenas o executor; a autorização de escopo de tenant e conexão é sempre validada no banco pelo `execution_id`.

## Consequências
- **Positivas:** sem chamadas extras de OAuth a cada lote, proteção criptográfica de integridade do corpo e anti-replay, rotação simples via SSM Parameter Store.
- **Negativas:** exige sincronia razoável de relógio (NTP padrão AWS/ECS satisfaz folgadamente ±300s).
