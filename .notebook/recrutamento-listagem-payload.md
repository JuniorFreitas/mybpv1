# Recrutamento: listagem e editar só com dados da tela

`POST /g/curriculos/recrutamentos/atualizar` usa `RecrutamentoCurriculoQuery` + `RecrutamentoListagemPresenter`.

- Tela: id, nome, cpf, uf_vaga, pcd, lido, created_at, ctoken, counts, vaga (nome/município/uf), feedback (selecionado/contato/interesse).
- Tenant: join `users.empresa_id` e `vagas_abertas.empresa_id` da sessão. Pessoa da empresa em vaga alheia, ou pessoa alheia em vaga local, fica de fora. O mesmo recorte vale para editar/update/lido/destroy/show/histórico.
- Exportação Excel continua em `filtro()` com colunas largas (e-mail, endereço, RG).
- `ScopeOrderFeedback` sai da listagem: o `ORDER BY` correlacionado ia até no `COUNT`.
- Appends de `Curriculo` e `FeedbackCurriculo` não serializam na listagem.

`GET /g/curriculos/recrutamentos/{id}/editar` usa `carregarEdicao()` + `RecrutamentoEditarPresenter`.

- Modal: dados pessoais/endereço, telefones (com pais/ramal/detalhe para o PUT), formação, experiências, qualificações, vaga pretendida, feedback e `usuario.nome`.
- Roundtrip do PUT: manter `vaga_id`, `vagas_abertas_id`, `cliente_id`, `telefone_id` e flags de e-mail/WhatsApp.
- `curriculo_atualizacaos` não tem coluna `id`; o select usa `curriculo_id`, `created_at`, `updated_at`.
- Não carregar `Cliente` no editar: o scope consulta `empresa_clientes` e o modal não exibe o cadastro.

`GET /g/curriculos/recrutamentos/{ctoken}` usa `carregarPdf()` + `RecrutamentoCurriculoPdfService`. Entrevista RH/Gestor abre o mesmo PDF por id numérico; a rota de Recrutamento continua só com token criptografado.

- Layout formal: partials `documento_formal_*` + `aplicarPadraoDocumento`. Sem `cabecalioEmpresa`/`rodapePdf`.
- Colunas: dados pessoais, endereço, e-mail, formação, vaga/município. Eager load de telefones, experiências, qualificações, `VagaAberta.Vaga` e `Cidade`.
- `GeradorPdfEmPartes` fica para relatórios longos; o CV é um documento único.
- Token inválido → 404. Recorte de empresa igual ao editar.

Teste: `tests/Feature/Recrutamento/RecrutamentoListagemTest.php`.
