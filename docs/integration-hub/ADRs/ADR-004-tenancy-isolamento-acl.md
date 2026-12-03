# ADR-004: Isolamento Multi-Tenant Fail-Closed e Integração com ACL do MyBP

- **Status:** Aceito
- **Data:** 03/12/2026

## Contexto
O MyBP atende múltiplos clientes na mesma base (`clientes.id` = `users.empresa_id`, tipo `unsignedBigInteger`). O PRD exige isolamento absoluto entre clientes, sem confiar em `tenant_id` vindo do navegador ou isoladamente da fila, reutilizando a ACL existente (`habilidades` + `CarregaHabilidades`).

## Decisão
1. Toda tabela de dados por cliente do Integration Hub possui `tenant_id` (`unsignedBigInteger`) indexado e usa `IntegrationTenantTrait` + `IntegrationTenantScope` (fail-closed: sem usuário autenticado em contexto HTTP, aplica `0 = 1`; com usuário autenticado, aplica `table.tenant_id = auth()->user()->empresa_id`).
2. Na camada de serviço, consultas que relacionam conexão, execução, feature, prévia e mapeamento validam explicitamente `tenant_id` igual entre as entidades (prevenção de IDOR e vínculo cruzado).
3. Criar 3 habilidades na tabela `habilidades`:
   - `administracao_hub_integracoes`: administrador autorizado do cliente (configurar conexão, credenciais write-only, capacidades, testar, histórico, prévia/mapeamento).
   - `administracao_hub_integracoes_operar`: operador autorizado (disparar sincronização manual e consultar histórico/prévia do próprio tenant).
   - `administracao_hub_integracoes_plataforma`: administrador de plataforma (`empresa_id === User::MYBP_EMPRESA_ID`), gerenciar catálogo e diagnóstico sem nunca visualizar senhas.

## Consequências
- **Positivas:** aderência total ao modelo ACL do MyBP sem criar sistema paralelo de permissões; proteção em profundidade contra vazamento entre clientes.
- **Negativas:** exige atribuir as habilidades aos papéis apropriados na implantação de clientes piloto (documentado no Runbook).
