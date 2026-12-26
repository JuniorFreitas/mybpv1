# Processo de admissão: listagem, editar, PDF e tenant

`POST /g/admissao/atualizar` usa `AdmissaoProcessoFiltroQuery` + `AdmissaoProcessoListagemPresenter`.

- Tela: id, `vaga_aberta_municipio`, `fc_token`, resultado integrado, currículo (id/nome/cpf/pcd/foto/tel), admissão (status/cargo/centro/ASO/demissão).
- `vaga_aberta` não serializa. `PaginacaoListagem::porPagina` corta `pages` em 100.
- Foto 3x4: cache acima de 24KB é miss; resize falho não grava o original. Miss devolve URL do thumb.
- Tenant explícito: `feedback_curriculos.empresa_id` e `vagas_abertas.empresa_id` da sessão. Exportação CSV (`JobExportaAdmissoes`) relê `filtro()` depois do login e amplia select/with.

`GET /g/admissao/admissao/{id}/editar` carrega por `empresa_id` + id (`string`, sem route binding) e `AdmissaoProcessoEditPresenter` devolve o contrato do PUT.

- Sem `empresa_id`, flags de e-mail, `Cliente` e `VagaAberta` no JSON. Label da vaga vai em `autocomplete_label_vaga_modal`.
- `admissoes` continua sem `empresa_id`; o recorte vem do feedback.

`GET /g/admissao/{fc_token}/pdf` usa `AdmissaoFichaPdfService` + `AdmissaoFichaQuery`. Layout formal (`documento_formal_*` + `aplicarPadraoDocumento`). Token inválido ou ficha de outra empresa → 404.

- Query: colunas impressas, `TelPrincipal` no eager load, `withoutGlobalScope(ScopeOrderFeedback)`.
- “Teste aplicado” imprime `qual_teste`; “Resultado teste prático” imprime `parecer_final_teste`.
- Blade acessa `parecerRh`/`parecerTecnica`/`parecerRota`/`parecerTeste` com o mesmo nome do `with()`; senão o Eloquent recarrega `select *`.
- Foto de impressão: `Foto3x4ListagemCache::paraPdf` lê o original só para redimensionar 240x320 e nunca embute o arquivo original. Thumb de listagem 72x96 fica pequeno demais para a ficha.
- Teste SQLite precisa da tabela `cliente_logotipo` porque `Sistema::getEmpresa` carrega o logo.

Anexos 3x4 (`FotocurriculoAnexoAcesso`): temporário só para quem enviou; arquivo definitivo só se `documentos_curriculos` ligar a um feedback/usuário da empresa. GET anexo segue autenticado + tenant porque Histórico e Carteira de etiquetas usam a mesma URL.

Teste: `tests/Feature/Admissao/AdmissaoProcessoListagemTest.php`.
