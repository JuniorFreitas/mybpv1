# documentos-legais-busca

Busca das listagens de Contrato, Documentos Empresa e SSMA.

- Contrato guarda nome/CNPJ/CPF em `documento_contratos.dados_cadastrais` (JSON), não em colunas próprias.
- Empresa/SSMA identificam a parte por `contrato_id`; sem contrato, o nome exibido vem de `clientes` da empresa logada.
- Helper: `app/Support/DocumentosLegaisBusca.php` — sempre filtra `empresa_id` do usuário autenticado; contrato de outra empresa não entra no `whereHas`; nome da própria empresa usa `EXISTS` em `clientes.id = empresa_id`.
- Controllers: `DocumentosLegaisContratoController::filtro()`, `DocumentosLegaisEmpresaController::filtro()`, `DocumentosLegaisSsmaController::filtro()`
- `GET /g/cloud` redireciona para o primeiro Cloud ativo com slug da empresa logada (`clouds.empresa_id`); a view `g.cloud.index` exige `$cloud` (`CloudController::index()` / `getSingle()`).
- Relatório de vencimento de férias: `admissoes` não tem `empresa_id`; isolar por `ferias_calculo_avos.empresa_id`, `feedback_curriculos.empresa_id` e `ferias.empresa_id`.
