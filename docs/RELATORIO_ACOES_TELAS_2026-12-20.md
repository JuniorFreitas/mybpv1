# Relatório das ações por tela — mybp-test (20/12/2026)

Gerado a partir da execução gravada em vídeo (`tests/e2e/video/acoes.spec.ts`), com os quatro usuários de teste. Serviços externos desligados. O robô só altera e exclui registros que ele mesmo criou (nome começa com `QAVIDEO`).

## Resumo

| Perfil | Telas | Erro do sistema | Recusado pelo sistema (validação ou aviso) | Bloqueado por permissão | O robô não conseguiu concluir | Não executado de propósito | OK |
|---|---|---|---|---|---|---|---|
| bpse-completo | 106 | 5 | 34 | 18 | 22 | 21 | 320 |
| bpse-restrito | 31 | 3 | 7 | 135 | 9 | 5 | 76 |
| cmpc-completo | 74 | 10 | 22 | 69 | 15 | 18 | 230 |
| cmpc-restrito | 33 | 7 | 10 | 137 | 11 | 10 | 77 |

## Erro do sistema (13)

| Tela | Ação | Detalhe | Perfis | Foto |
|---|---|---|---|---|
| /g/bp-chamados/widget-token | Abrir tela | status 503 | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |  |
| /g/controle-ponto/configuracoes › Perimetros | Cadastrar (Adicionar perímetro) | erro de JavaScript: L is not defined | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-61-1.jpg) |
| /g/controle-ponto/folha-ponto/relatorio-sintetico | Exportar: GERAR RELATÓRIO | ERRO na nova aba: ERRO INTERNO 500 Algo deu errado Ocorreu um erro inesperado ao processar sua so | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-66-1.jpg) |
| /g/controle-ponto/folha-ponto/relatorio-sintetico | Exportar: GERAR RELATÓRIO | ERRO na nova aba: ACESSO NEGADO 403 Você não tem permissão Esta área exige autorização. Se você a | bpse-restrito | [ver](../output/playwright/acoes/evidencias/bpse-restrito-13-1.jpg) |
| /g/curriculos/recrutamentos | Exportar: Exportar Excel | 500 em POST /g/curriculos/recrutamentos/export | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-45-1.jpg) |
| /g/entrevistas/parecer_rh | Exportar: Gerar PDF | ERRO na nova aba: ERRO INTERNO 500 Algo deu errado Ocorreu um erro inesperado ao processar sua so | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-77-1.jpg) |
| /g/entrevistas/parecer_rh | Exportar: Exportar Excel 0 | 500 em POST /g/entrevistas/parecer_rh/export | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-50-2.jpg) |
| /g/entrevistas/parecer-entrevista-tecnica | Exportar: Exportar Excel 0 | 500 em POST /g/entrevistas/parecer-entrevista-tecnica/export | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-47-1.jpg) |
| /g/entrevistas/parecer-teste-pratico | Exportar: Exportar Excel 0 | 500 em POST /g/entrevistas/parecer-teste-pratico/export | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-49-1.jpg) |
| /g/entrevistas/resultado-integrado | Exportar: Exportar Excel 0 | 500 em POST /g/entrevistas/resultado-integrado/export | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-51-1.jpg) |
| /g/portaria | Exportar: EXPORTAR EXCEL 0 | 500 em POST /g/portaria/export | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-58-2.jpg) |
| /g/relatorios/avaliacao-de-experiencia | Exportar: Exportar Excel | 500 em POST /g/relatorios/avaliacao-de-experiencia/exportar | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-93-1.jpg) |
| /g/relatorios/centrodecusto | Exportar: Exportar PDF | 500 em POST /g/relatorios/centrodecusto/pdf | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-63-1.jpg) |

## Recusado pelo sistema (validação ou aviso) (49)

| Tela | Ação | Detalhe | Perfis | Foto |
|---|---|---|---|---|
| /g/administracao/aprovacao-extra-config | Cadastrar (Cadastrar) | 422 em POST /g/administracao/aprovacao-extra-config: Já existe uma configuração para este tipo de processo | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-2-1.jpg) |
| /g/administracao/atareuniao | Cadastrar (Cadastrar Ata de Reunião) | 400 em POST /g/administracao/atareuniao: Erro ao Salvar Ata de Reunião / O campo assuntos é obrigatório. / O campo tipos é obrigatório. / O campo acoes é obrigatório. / O campo participantes é obrigatório. | bpse-completo, bpse-restrito, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-3-1.jpg) |
| /g/administracao/documentoslegais/contrato | Cadastrar (Cadastrar) | a tela não enviou: × Existem campos obrigatórios não preenchidos | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-6-1.jpg) |
| /g/administracao/documentoslegais/formacontrato | Editar | 405 em GET /g/administracao/documentoslegais/formacontrato/{id}: The GET method is not supported for route g/administracao/documentoslegais/formacontrato/7. Supported methods: PUT, PATCH. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-8-1.jpg) |
| /g/administracao/documentoslegais/ssma | Cadastrar (Cadastrar) | a tela não enviou: × Existem campos obrigatórios não preenchidos | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-9-1.jpg) |
| /g/administracao/documentoslegais/tipodocumento | Editar | 405 em GET /g/administracao/documentoslegais/tipodocumento/{id}: The GET method is not supported for route g/administracao/documentoslegais/tipodocumento/11. Supported methods: PUT, PATCH. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-10-1.jpg) |
| /g/administracao/documentoslegais/tiposervico | Editar | 405 em GET /g/administracao/documentoslegais/tiposervico/{id}: The GET method is not supported for route g/administracao/documentoslegais/tiposervico/10. Supported methods: PUT, PATCH. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-11-1.jpg) |
| /g/administracao/fornecedor | Cadastrar (Cadastrar) | a tela não enviou: × Verificar os erros | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-12-1.jpg) |
| /g/administracao/gestor-aprovacao-config | Cadastrar (Cadastrar) | a tela não enviou: × Preencha todos os campos obrigatórios | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-13-1.jpg) |
| /g/administracao/planejamentodiario | Cadastrar (Cadastrar Planejamento Diário) | 400 em POST /g/administracao/planejamentodiario: Erro ao Salvar Planejamento Diário / O campo tarefas é obrigatório. / O campo data é obrigatório. | bpse-completo, bpse-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-15-1.jpg) |
| /g/admissao/admissao | Cadastrar (Admissão avulsa) | a tela não enviou: Número *, RG, Agência *, Conta * | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-16-1.jpg) |
| /g/admissao/admissao | Cadastrar (Admissão avulsa) | a tela não enviou: Número *, RG, Número Crachá, Agência *, Conta * | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-5-1.jpg) |
| /g/admissao/documentos/carta-oferta | Cadastrar (Nova carta) | a tela não enviou: × Selecione o candidato e a vaga aberta. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-17-1.jpg) |
| /g/apontamento/cih | Cadastrar (Cadastrar) | a tela não enviou: × Selecione o gestor de aprovação × O Campo Gestor não pode ficar vazio Erro × O Campo Gestor não pode ficar vazio Erro | bpse-completo, bpse-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-20-1.jpg) |
| /g/apontamento/cih | Visualizar (só abrir) | 404 em GET /g/apontamento/cih/anexo/41ZgG3Htz9ZGAj4L0cg9ouDkvZeBajlYXcST7SHa_p.jpg:  | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-20-2.jpg) |
| /g/apontamento/cih | Cadastrar (Cadastrar) | a tela não enviou: × Adicione o colaborador | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-7-1.jpg) |
| /g/apontamento/cih | Exportar: Exportar Excel 0 | ×Selecione um periodo por favor! | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-7-3.jpg) |
| /g/apontamento/intermitente | Cadastrar (Convocar) | a tela não enviou: × Verificar os erros | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-21-1.jpg) |
| /g/apontamento/intermitente | Cadastrar (Convocar) | 400 em POST /g/apontamento/intermitente: Erro ao Salvar Informações / O campo colaboradores é obrigatório. | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-8-1.jpg) |
| /g/cadastro/avaliacoes/avaliacaotipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliacaotipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliacaotipo/23. Supported methods: PUT, PATCH. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-25-1.jpg) |
| /g/cadastro/avaliacoes/avaliacaotipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliacaotipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliacaotipo/21. Supported methods: PUT, PATCH. | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-12-1.jpg) |
| /g/cadastro/avaliacoes/avaliacaotipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliacaotipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliacaotipo/19. Supported methods: PUT, PATCH. | cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-restrito-7-1.jpg) |
| /g/cadastro/avaliacoes/avaliacaotopico | Cadastrar (Cadastrar) | 400 em POST /g/cadastro/avaliacoes/avaliacaotopico: ERRO: O Tópico QAVIDEO BC265584 deve ter pelo menos 1(um) subtópico | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-26-1.jpg) |
| /g/cadastro/avaliacoes/avaliadores | Abrir tela | × Ocorreu um erro avaliacao_id: O campo avaliacao id é obrigatório. | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-27-1.jpg) |
| /g/cadastro/avaliacoes/avaliadortipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliadortipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliadortipo/19. Supported methods: PUT, PATCH. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-28-1.jpg) |
| /g/cadastro/avaliacoes/avaliadortipo | Editar e salvar | 404 em PUT /g/cadastro/avaliacoes/avaliadortipo/undefined: No query results for model [App\Models\AvaliacaoAvaliadoresTipos] undefined | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-15-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacao | Editar e salvar | a tela não enviou: × Informe o fluxo da avaliação | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-17-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliacaotipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliacaotipo/24. Supported methods: PUT, PATCH. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-31-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliacaotipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliacaotipo/22. Supported methods: PUT, PATCH. | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-18-2.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliacaotipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliacaotipo/20. Supported methods: PUT, PATCH. | cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-restrito-9-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacaotopico | Cadastrar (Cadastrar) | 400 em POST /g/cadastro/avaliacoes/avaliacaotopico: ERRO: O Tópico QAVIDEO CC198216 deve ter pelo menos 1(um) subtópico | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-19-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliadores | Abrir tela | × Ocorreu um erro avaliacao_id: O campo avaliacao id é obrigatório. | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-33-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliadortipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliadortipo/20. Supported methods: PUT, PATCH. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-34-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliadortipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliadortipo/18. Supported methods: PUT, PATCH. | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-21-1.jpg) |
| /g/cadastro/empresa-exame | Cadastrar (Cadastrar) | 400 em POST /g/cadastro/empresa-exame: Erro ao cadastrar Empresa / O campo dados.email não contém um endereço de email válido. | bpse-completo, cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-41-1.jpg) |
| /g/cadastro/empresa-temporaria | Cadastrar (Cadastrar) | 400 em POST /g/cadastro/empresa-temporaria: Erro ao cadastrar Empresa Temporaria / O campo dados.email não contém um endereço de email válido. | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-42-1.jpg) |
| /g/cadastro/provas | Cadastrar (Cadastrar) | 400 em POST /g/cadastro/provas: ERRO: É necessário inserir Questões | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-47-1.jpg) |
| /g/cadastro/vagas-abertas | Cadastrar (Cadastrar Vaga Aberta) | a tela não enviou: × O campo vaga não pode ficar vazio Erro × O Campo Cidade não pode ficar vazio Erro × O Campo Vaga não pode ficar vazio Erro × O Campo Cidade não pode ficar vazio Erro × O Campo Vaga não pode ficar vazio Erro | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-52-1.jpg) |
| /g/controle-ponto/escalas | Cadastrar (Adicionar escala) | 400 em POST /g/controle-ponto/escalas: Não foi possível concluir a operação. Se o problema continuar, informe ao suporte o código YPRPBAOR. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-62-1.jpg) |
| /g/controle-ponto/feriados | Cadastrar (Cadastrar) | 400 em POST /g/controle-ponto/feriados: Erro ao cadastrar feriado / O campo data é obrigatório. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-63-1.jpg) |
| /g/fluxo-caixa | Cadastrar (Novo lançamento) | a tela não enviou: validação sem mensagem | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-79-1.jpg) |
| /g/ocorrencia | Cadastrar (Nova Ocorrência) | 400 em POST /g/ocorrencia: Houve um erro por favor tente novamente! | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-82-1.jpg) |
| /g/ocorrencia | Cadastrar (Nova Ocorrência) | a tela não enviou: × O Campo Usuário não pode ficar vazio Erro | bpse-restrito | [ver](../output/playwright/acoes/evidencias/bpse-restrito-25-1.jpg) |
| /g/planejamento/movimentacao | Cadastrar (Solicitar) | a tela não enviou: × Campo COLABORADOR não pode ficar vazio × O Campo Gestor não pode ficar vazio Erro × O Campo Colaborador não pode ficar vazio Erro | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-85-1.jpg) |
| /g/planejamento/movimentacao | Cadastrar (Solicitar) | a tela não enviou: × Campo COLABORADOR não pode ficar vazio × O Campo Gestor não pode ficar vazio Erro × O Campo Colaborador não pode ficar vazio Erro × O Campo Gestor não pode ficar vazio Erro | bpse-restrito, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-restrito-26-1.jpg) |
| /g/planejamento/requisicao-vaga | Cadastrar (Solicitar) | a tela não enviou: × Campo CARGO não pode ficar vazio × O Campo GESTOR DA VAGA não pode ficar vazio Erro × O Campo CARGO não pode ficar vazio Erro × O Campo GESTOR DA VAGA não pode ficar vazio Erro × O Campo CARGO não pode ficar vazio Erro | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-86-1.jpg) |
| /g/plano-conta | Cadastrar (Cadastrar) | 400 em POST /g/plano-conta: Erro ao cadastrar plano de conta / O campo categoria plano id deve conter um número superior ou igual a 1. | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-88-1.jpg) |
| /g/preadmissao | Visualizar documentos (só abrir) | 404 em GET /documentos/anexo/Vp4ynrsrs8779lkopTAiv96ADgDAgPpeSXE548MY_p.jpg:  | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-91-1.jpg) |
| /g/usuarios | Cadastrar (Criar novo usuário) | 400 em POST /g/usuarios: Erro ao cadastrar usuário / O campo login não contém um endereço de email válido. | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-104-1.jpg) |

## O robô não conseguiu concluir (33)

| Tela | Ação | Detalhe | Perfis | Foto |
|---|---|---|---|---|
| /g/administracao/aprovacao-extra-config | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-2-1.jpg) |
| /g/administracao/documentoslegais/empresa | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-7-1.jpg) |
| /g/admissao/admissao | Exportar: Exportar Excel 0 | botão desabilitado (exige seleção antes) | bpse-completo, cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-16-2.jpg) |
| /g/apontamento/cih | Exportar: Exportar PDF | clicou e nada foi baixado nem enviado | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-20-3.jpg) |
| /g/apontamento/cih | Exportar: Exportar Excel 0 | clicou e nada foi baixado nem enviado | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-20-4.jpg) |
| /g/apontamento/cih | Exportar: Exportar PDF | botão desabilitado (exige seleção antes) | bpse-restrito, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-restrito-4-2.jpg) |
| /g/apontamento/cih | Exportar: Exportar Excel 0 | botão desabilitado (exige seleção antes) | bpse-restrito, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-restrito-4-3.jpg) |
| /g/cadastro/avaliacoes/avaliacao | Editar e salvar | não encontrei o botão de salvar (formulário em etapas ou desabilitado) | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-24-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacao | Cadastrar (Cadastrar) | não encontrei o botão de salvar (formulário em etapas ou desabilitado) | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-30-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Ativar/inativar | clicou na situação e nada foi enviado | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-18-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacaotopico | Cadastrar (Cadastrar) | não encontrei o botão de salvar (formulário em etapas ou desabilitado) | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-32-1.jpg) |
| /g/cadastro/documentos-preadmissao | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-39-1.jpg) |
| /g/certificado | Exportar: Certificados 0 | botão desabilitado (exige seleção antes) | bpse-completo, cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-53-1.jpg) |
| /g/clouds/cadastro | Cadastrar (Novo Cloud) | o botão não abriu janela nem outra página | bpse-completo, bpse-restrito, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-56-1.jpg) |
| /g/clouds/cadastro | Editar (só abrir) | não abriu nada | bpse-completo, bpse-restrito, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-56-2.jpg) |
| /g/clouds/configuracoes | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | bpse-completo, bpse-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-57-1.jpg) |
| /g/clouds/configuracoes | Excluir | sem resposta do servidor | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-42-1.jpg) |
| /g/controle-ponto/ponto-eletronico | Cadastrar (Registrar ponto) | formulário sem campos preenchíveis | bpse-completo, bpse-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-68-1.jpg) |
| /g/entrevistas/entrevista-rh | Exportar: Exportar Excel 0 | botão desabilitado (exige seleção antes) | bpse-completo, bpse-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-73-1.jpg) |
| /g/entrevistas/parecer-rota | Exportar: Exportar Excel 0 | clicou e nada foi baixado nem enviado | cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-restrito-19-1.jpg) |
| /g/planejamento/movimentacao | Exportar: Exportar Excel | botão desabilitado (exige seleção antes) | bpse-restrito, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-restrito-26-2.jpg) |
| /g/planejamento/requisicao-vaga | Exportar: Exportar Excel | botão desabilitado (exige seleção antes) | cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-restrito-25-2.jpg) |
| /g/planejamento/requisicao-vaga/configurar-campos | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | bpse-completo, cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-87-1.jpg) |
| /g/portaria | Exportar: Imprimir 0 | botão desabilitado (exige seleção antes) | bpse-completo, cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-89-1.jpg) |
| /g/posadmissao | Exportar: Exportar Excel 0 | botão desabilitado (exige seleção antes) | bpse-completo, cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/bpse-completo-90-1.jpg) |
| /g/relatorios/efetivo | Exportar: Exportar Excel | clicou e nada foi baixado nem enviado | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-65-1.jpg) |
| /g/relatorios/ferias | Exportar: Exportar Excel | botão desabilitado (exige seleção antes) | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-97-1.jpg) |
| /g/relatorios/medidasadministrativas | Exportar: Exportar Excel | botão desabilitado (exige seleção antes) | bpse-completo, cmpc-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-98-1.jpg) |
| /g/relatorios/vencimento-ferias | Exportar: Exportar Excel | botão desabilitado (exige seleção antes) | cmpc-completo | [ver](../output/playwright/acoes/evidencias/cmpc-completo-68-1.jpg) |
| /g/relatorios/vencimento-treinamento | Exportar: Exportar Excel | botão desabilitado (exige seleção antes) | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-100-1.jpg) |
| /g/treinamento | Exportar: Exportar Excel | clicou e nada foi baixado nem enviado | cmpc-completo, cmpc-restrito | [ver](../output/playwright/acoes/evidencias/cmpc-completo-71-1.jpg) |
| /g/treinamento/import › Importação | Exportar: Baixar modelo Excel | botão desabilitado ou coberto | bpse-restrito | [ver](../output/playwright/acoes/evidencias/bpse-restrito-29-1.jpg) |
| /g/weekly-report | Cadastrar (Criar novo quadro) | o botão não abriu janela nem outra página | bpse-completo | [ver](../output/playwright/acoes/evidencias/bpse-completo-105-1.jpg) |

## Não executado de propósito (30)

| Tela | Ação | Detalhe | Perfis | Foto |
|---|---|---|---|---|
| /g/administracao/fornecedor | Ativo | agiria sobre registro já existente | bpse-completo |  |
| /g/admissao/import | Importar arquivo | importação exige planilha preenchida com dados válidos | bpse-completo |  |
| /g/cadastro/avaliacoes/avaliacao | Associar avaliadores | ação de fluxo (envio/mudança de situação) não automatizada | cmpc-completo |  |
| /g/cadastro/avaliacoes/avaliacao | Reabrir / Prorrogar | ação de fluxo (envio/mudança de situação) não automatizada | cmpc-completo |  |
| /g/cadastro/avaliacoes/avaliacaotopico | Inativo | agiria sobre registro já existente | bpse-completo |  |
| /g/cadastro/avaliacoes/avaliacaotopico | Ativo | agiria sobre registro já existente | cmpc-completo, cmpc-restrito |  |
| /g/cadastro/avaliacoes/performance/avaliacao | Associar avaliadores | ação de fluxo (envio/mudança de situação) não automatizada | cmpc-completo |  |
| /g/cadastro/avaliacoes/performance/avaliacao | Reabrir / Prorrogar | ação de fluxo (envio/mudança de situação) não automatizada | cmpc-completo |  |
| /g/cadastro/empresa-exame | Ativo | agiria sobre registro já existente | bpse-completo, cmpc-completo, cmpc-restrito |  |
| /g/cadastro/empresa-temporaria | Ativo | agiria sobre registro já existente | cmpc-completo |  |
| /g/cadastro/vagas-abertas | Ativo site | agiria sobre registro já existente | bpse-completo, bpse-restrito |  |
| /g/cadastro/vagas-abertas | Ativo sistema | agiria sobre registro já existente | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |  |
| /g/cadastro/vagas-abertas | Inativo site | agiria sobre registro já existente | cmpc-completo, cmpc-restrito |  |
| /g/clouds/cadastro | Ativo | agiria sobre registro já existente | bpse-completo, bpse-restrito, cmpc-completo |  |
| /g/controle-ponto/configuracoes › Perimetros | Excluir | só há registro que já existia; nada foi excluído | bpse-completo |  |
| /g/controle-ponto/escalas | Excluir | só há registro que já existia; nada foi excluído | bpse-completo |  |
| /g/controle-ponto/feriados | Ativo | agiria sobre registro já existente | bpse-completo |  |
| /g/controle-ponto/feriados | Excluir | só há registro que já existia; nada foi excluído | bpse-completo |  |
| /g/curriculos/recrutamentos | Excluir | só há registro que já existia; nada foi excluído | bpse-completo, cmpc-completo, cmpc-restrito |  |
| /g/entrevistas/parecer-teste-pratico | Entrevistar | agiria sobre registro já existente | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |  |
| /g/ocorrencia | Exibir | agiria sobre registro já existente | bpse-completo, bpse-restrito |  |
| /g/planejamento/movimentacao | Enviar para assinatura | agiria sobre registro já existente | bpse-completo |  |
| /g/portaria | Atualizar dados | agiria sobre registro já existente | bpse-completo, cmpc-completo, cmpc-restrito |  |
| /g/posadmissao | Gerar Documento Demissão | agiria sobre registro já existente | bpse-completo, cmpc-completo, cmpc-restrito |  |
| /g/posadmissao | Desmobilizar | agiria sobre registro já existente | bpse-completo, cmpc-completo, cmpc-restrito |  |
| /g/posadmissao | Remover Demissão | só há registro que já existia; nada foi excluído | bpse-completo, cmpc-completo |  |
| /g/preadmissao | Reenviar e-mail | agiria sobre registro já existente | bpse-completo, cmpc-completo |  |
| /g/preadmissao | Finalizar | agiria sobre registro já existente | cmpc-restrito |  |
| /g/usuarios | Ativo | agiria sobre registro já existente | bpse-completo |  |
| /g/usuarios | Inativo | agiria sobre registro já existente | cmpc-completo |  |

## Bloqueios que merecem conferência (18)

Negados apesar de o perfil ter a permissão da tela, ou negados depois de a tela abrir.

| Tela | Ação | Detalhe | Perfis |
|---|---|---|---|
| /g/acesso-clinica | Abrir tela | abriu, mas negou a chamada POST /g/acesso-clinica/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliacaotipo | Ativar/inativar | 403 PUT /g/cadastro/avaliacoes/avaliacaotipo/{id}/ativa-desativa This action is unauthorized. | cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacaotopico | Cadastrar (Cadastrar) | 403 em POST /g/cadastro/avaliacoes/avaliacaotopico | cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacaotopico | Editar (só abrir) | 403 em GET /g/cadastro/avaliacoes/avaliacaotopico/{id}/editar: This action is unauthorized. | cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Ativar/inativar | 403 PUT /g/cadastro/avaliacoes/avaliacaotipo/{id}/ativa-desativa This action is unauthorized. | cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliacaotopico | Cadastrar (Cadastrar) | 403 em POST /g/cadastro/avaliacoes/avaliacaotopico | cmpc-restrito |
| /g/cadastro/carteirastreinamento | Abrir tela | 403 mesmo tendo a permissão | bpse-completo, cmpc-completo |
| /g/cadastro/carteirastreinamento/empresas | Abrir tela | 403 mesmo tendo a permissão | bpse-completo, cmpc-completo |
| /g/cadastro/etiquetasbloqueio | Abrir tela | 403 mesmo tendo a permissão | bpse-completo, cmpc-completo |
| /g/clouds/cadastro | Abrir tela | 403 mesmo tendo a permissão | cmpc-restrito |
| /g/configuracoes/whatsapp | Abrir tela | 403 mesmo tendo a permissão | bpse-restrito, cmpc-restrito |
| /g/configuracoes/whatsapp/config | Abrir tela | 403 mesmo tendo a permissão | bpse-restrito, cmpc-restrito |
| /g/configuracoes/whatsapp/templates | Abrir tela | 403 mesmo tendo a permissão | bpse-restrito, cmpc-restrito |
| /g/configuracoes/whatsapp/tipos | Abrir tela | 403 mesmo tendo a permissão | bpse-restrito, cmpc-restrito |
| /g/configuracoes/whatsapp/usuarios-notificacoes | Abrir tela | 403 mesmo tendo a permissão | bpse-restrito, cmpc-restrito |
| /g/relatorios/nps | Abrir tela | 403 mesmo tendo a permissão | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/relatorios/nps/ciclos | Abrir tela | 403 mesmo tendo a permissão | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/usuario/whatsapp-preferencias | Abrir tela | 403 mesmo tendo a permissão | bpse-restrito, cmpc-completo, cmpc-restrito |

## Telas bloqueadas por falta de permissão — esperado (150)

| Tela | Perfis bloqueados |
|---|---|
| /g/acesso-clinica | bpse-restrito, cmpc-restrito |
| /g/administracao/aniversariante-mensagem/dados | cmpc-restrito |
| /g/administracao/aniversariantes | cmpc-restrito |
| /g/administracao/aprovacao-extra-config | bpse-restrito |
| /g/administracao/aprovacao-extra-config/buscar-por-tipo | bpse-restrito |
| /g/administracao/aprovacao-extra-config/listar | bpse-restrito |
| /g/administracao/aprovacao-extra-config/listar-usuarios | bpse-restrito |
| /g/administracao/aprovacao-extra-config/tipos-processo | bpse-restrito |
| /g/administracao/atareuniao | cmpc-restrito |
| /g/administracao/carta-oferta-template | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/carta-oferta-template/dados | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/carta-oferta-template/historico | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/carta-oferta-template/padrao | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/clientes | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/clientes/buscar-cnpj | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/clientes/buscar-cpf | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documento-assinatura | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documento-assinatura/config | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documento-assinatura/solicitantes | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documentoslegais/contrato | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documentoslegais/contrato/buscar-cnpj | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documentoslegais/contrato/buscar-cpf | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documentoslegais/empresa | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documentoslegais/formacontrato | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documentoslegais/ssma | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documentoslegais/tipodocumento | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/documentoslegais/tiposervico | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/fornecedor | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/fornecedor/buscar-cnpj | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/fornecedor/buscar-cpf | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/gestor-aprovacao-config | bpse-restrito, cmpc-restrito |
| /g/administracao/gestor-aprovacao-config/buscar-por-tipo | bpse-restrito, cmpc-restrito |
| /g/administracao/gestor-aprovacao-config/listar | bpse-restrito, cmpc-restrito |
| /g/administracao/gestor-aprovacao-config/listar-usuarios | bpse-restrito, cmpc-restrito |
| /g/administracao/gestor-aprovacao-config/tipos-processo | bpse-restrito, cmpc-restrito |
| /g/administracao/pesquisaclima | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/pesquisaclima/atualizar | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/administracao/planejamentodiario | cmpc-completo, cmpc-restrito |
| /g/admissao/admissao | bpse-restrito |
| /g/admissao/admissao/novo | bpse-restrito |
| /g/admissao/dados-demitido-via-privilegio | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/admissao/documentos/carta-oferta | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/admissao/documentos/carta-oferta/buscar-curriculos | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/admissao/import | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/admissao/listSelects | bpse-restrito |
| /g/admissao/script | bpse-restrito |
| /g/apontamento/intermitente | bpse-restrito |
| /g/cadastro/areas | bpse-restrito |
| /g/cadastro/aso-periodicidade | bpse-restrito |
| /g/cadastro/aso-periodicidade/historico | bpse-restrito |
| /g/cadastro/aso-periodicidade/listar | bpse-restrito |
| /g/cadastro/avaliacoes/avaliacao | bpse-restrito, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacaotipo | bpse-restrito |
| /g/cadastro/avaliacoes/avaliacaotopico | bpse-restrito |
| /g/cadastro/avaliacoes/avaliadores | bpse-restrito, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliadortipo | bpse-restrito, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliar | cmpc-restrito |
| /g/cadastro/avaliacoes/avaliar/lista/listavaliacoes | cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliacao | bpse-restrito, cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | bpse-restrito |
| /g/cadastro/avaliacoes/performance/avaliacaotopico | bpse-restrito |
| /g/cadastro/avaliacoes/performance/avaliadores | bpse-restrito, cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliadortipo | bpse-restrito, cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliar | cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliar/lista/listavaliacoes | cmpc-restrito |
| /g/cadastro/beneficios | bpse-restrito, cmpc-restrito |
| /g/cadastro/carteirastreinamento | bpse-restrito, cmpc-restrito |
| /g/cadastro/carteirastreinamento/empresas | bpse-restrito, cmpc-restrito |
| /g/cadastro/carteirastreinamento/lista | bpse-restrito, cmpc-restrito |
| /g/cadastro/centrocusto | bpse-restrito, cmpc-restrito |
| /g/cadastro/departamento | bpse-restrito, cmpc-restrito |
| /g/cadastro/documentos-preadmissao | bpse-restrito, cmpc-restrito |
| /g/cadastro/dossietipos | bpse-restrito, cmpc-restrito |
| /g/cadastro/empresa-exame | bpse-restrito |
| /g/cadastro/empresa-temporaria | bpse-restrito, cmpc-restrito |
| /g/cadastro/empresatreinamento | bpse-restrito, cmpc-restrito |
| /g/cadastro/etiquetasbloqueio | bpse-restrito, cmpc-restrito |
| /g/cadastro/etiquetasbloqueio/lista | bpse-restrito, cmpc-restrito |
| /g/cadastro/instrutor | bpse-restrito, cmpc-restrito |
| /g/cadastro/padroestreinamento | bpse-restrito, cmpc-restrito |
| /g/cadastro/padroestreinamento/opcoes-formulario | bpse-restrito, cmpc-restrito |
| /g/cadastro/projetos | bpse-restrito, cmpc-restrito |
| /g/cadastro/provas | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cadastro/tipocih | bpse-restrito, cmpc-restrito |
| /g/cadastro/treinamentoindustria | bpse-restrito, cmpc-restrito |
| /g/cadastro/treinamentosgi | bpse-restrito, cmpc-restrito |
| /g/certificado | bpse-restrito |
| /g/classificacao-plano-conta | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cliente-logo | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cloud | cmpc-restrito |
| /g/clouds/configuracoes | cmpc-restrito |
| /g/configuracoes/notificacoes | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/configuracoes/notificacoes/candidatos | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/configuracoes/notificacoes/centros-custo | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/configuracoes/notificacoes/grupos | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/configuracoes/notificacoes/tipos | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/controle-exames | bpse-restrito, cmpc-restrito |
| /g/controle-exames/carregaResposta | bpse-restrito, cmpc-restrito |
| /g/controle-ponto/ajustar-jornadas | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/controle-ponto/configuracoes | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/controle-ponto/escalas | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/controle-ponto/feriados | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/controle-ponto/folha-manual | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/controle-ponto/folha-ponto | cmpc-completo, cmpc-restrito |
| /g/controle-ponto/folha-ponto/relatorio-sintetico | cmpc-completo, cmpc-restrito |
| /g/controle-ponto/folha-ponto/relatorio-sintetico/exportacao | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/controle-ponto/ocorrencias_jornadas | cmpc-completo, cmpc-restrito |
| /g/controle-ponto/ponto-eletronico | cmpc-completo, cmpc-restrito |
| /g/controle-ponto/ponto-eletronico/init | cmpc-completo, cmpc-restrito |
| /g/curriculos/curriculos-selecionados | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/entrevista-gestor | cmpc-completo, cmpc-restrito |
| /g/entrevistas/entrevista-gestor/export | cmpc-completo, cmpc-restrito |
| /g/entrevistas/entrevista-rh | cmpc-completo, cmpc-restrito |
| /g/entrevistas/entrevista-rh/export | cmpc-completo, cmpc-restrito |
| /g/entrevistas/resultado-integrado | cmpc-restrito |
| /g/fluxo-caixa | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/fluxo-caixa/buscaNomePlanoConta | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/formas-pagamento | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/galeria | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/habilidades | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/historico | bpse-restrito |
| /g/ocorrencia | cmpc-completo, cmpc-restrito |
| /g/ocorrencia/listaSetoresTags | cmpc-completo, cmpc-restrito |
| /g/papeis | bpse-restrito, cmpc-restrito |
| /g/papeis/novo | bpse-restrito, cmpc-restrito |
| /g/planejamento/mobilizacao | bpse-restrito |
| /g/planejamento/mobilizacao/get-projetos | bpse-restrito |
| /g/planejamento/movimentacao/valor-extra-prevista | cmpc-restrito |
| /g/planejamento/requisicao-vaga/configurar-campos | bpse-restrito |
| /g/plano-conta | bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/portaria | bpse-restrito |
| /g/posadmissao | bpse-restrito |
| /g/preadmissao | bpse-restrito |
| /g/relatorios/aniversariantes | bpse-restrito, cmpc-restrito |
| /g/relatorios/avaliacao-de-experiencia | bpse-restrito, cmpc-restrito |
| /g/relatorios/avaliacao-de-experiencia/dados | bpse-restrito, cmpc-restrito |
| /g/relatorios/avaliacao-de-experiencia/status-exportacao | bpse-restrito, cmpc-restrito |
| /g/relatorios/centrodecusto | bpse-restrito, cmpc-restrito |
| /g/relatorios/controleusuarios | bpse-restrito, cmpc-restrito |
| /g/relatorios/efetivo | bpse-restrito, cmpc-restrito |
| /g/relatorios/ferias | bpse-restrito, cmpc-restrito |
| /g/relatorios/medidasadministrativas | bpse-restrito, cmpc-restrito |
| /g/relatorios/tipos-exames | bpse-restrito, cmpc-restrito |
| /g/relatorios/vencimento-ferias | bpse-restrito, cmpc-restrito |
| /g/relatorios/vencimento-treinamento | bpse-restrito, cmpc-restrito |
| /g/relatorios/vencimentoasos | bpse-restrito, cmpc-restrito |
| /g/testemunhal | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/usuarios | bpse-restrito, cmpc-restrito |
| /g/usuarios/whatsapp-preferencias/modelo | bpse-restrito, cmpc-restrito |
| /g/weekly-report | bpse-restrito, cmpc-completo, cmpc-restrito |

## Botões que o perfil restrito não recebe (12)

O completo executou a ação e o restrito, na mesma tela, não teve o botão. Pode também ser falta de registro na listagem.

| Tela | Ação | Perfil |
|---|---|---|
| /g/administracao/atareuniao | Editar (só abrir) | bpse-restrito |
| /g/administracao/atareuniao | Exportar: Gerar PDF | bpse-restrito |
| /g/cadastro/avaliacoes/avaliar | Exportar: Exportar PDF | bpse-restrito |
| /g/cadastro/avaliacoes/performance/avaliar | Exportar: Exportar PDF | bpse-restrito |
| /g/controle-ponto/ocorrencias_jornadas | Cadastrar (Cadastrar) | bpse-restrito |
| /g/controle-ponto/ocorrencias_jornadas | Excluir | bpse-restrito |
| /g/curriculos/recrutamentos | Excluir | bpse-restrito |
| /g/planejamento/movimentacao | Exportar: Aviso Prévio (PDF) | bpse-restrito |
| /g/treinamento/import › Importação | Exportar: Baixando… | bpse-restrito |
| /g/entrevistas/parecer_rh | Editar (só abrir) | cmpc-restrito |
| /g/planejamento/movimentacao | Exportar: Aviso Prévio (PDF) | cmpc-restrito |
| /g/treinamento/import › Importação | Exportar: Baixando… | cmpc-restrito |

## Tudo que passou

| Tela | Ação | Perfis |
|---|---|---|
| /g/administracao/aniversariantes | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo |
| /g/administracao/aniversariantes | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo |
| /g/administracao/aprovacao-extra-config | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/administracao/aprovacao-extra-config | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/administracao/aprovacao-extra-config | Cadastrar (Cadastrar) | bpse-completo |
| /g/administracao/atareuniao | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo |
| /g/administracao/atareuniao | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo |
| /g/administracao/atareuniao | Editar (só abrir) | bpse-completo, cmpc-completo |
| /g/administracao/atareuniao | Exportar: Gerar PDF | bpse-completo, cmpc-completo |
| /g/administracao/carta-oferta-template | Abrir tela | bpse-completo |
| /g/administracao/carta-oferta-template › Ferramentas | Abrir aba | bpse-completo |
| /g/administracao/carta-oferta-template › Histórico | Abrir aba | bpse-completo |
| /g/administracao/documento-assinatura | Abrir tela | bpse-completo |
| /g/administracao/documento-assinatura | Filtrar/atualizar | bpse-completo |
| /g/administracao/documento-assinatura | Exportar: Extrato XLSX | bpse-completo |
| /g/administracao/documento-assinatura | Exportar: Extrato PDF | bpse-completo |
| /g/administracao/documentoslegais/contrato | Abrir tela | bpse-completo |
| /g/administracao/documentoslegais/contrato | Filtrar/atualizar | bpse-completo |
| /g/administracao/documentoslegais/empresa | Abrir tela | bpse-completo |
| /g/administracao/documentoslegais/empresa | Filtrar/atualizar | bpse-completo |
| /g/administracao/documentoslegais/empresa | Cadastrar (Cadastrar) | bpse-completo |
| /g/administracao/documentoslegais/formacontrato | Abrir tela | bpse-completo |
| /g/administracao/documentoslegais/formacontrato | Filtrar/atualizar | bpse-completo |
| /g/administracao/documentoslegais/formacontrato | Cadastrar (Cadastrar) | bpse-completo |
| /g/administracao/documentoslegais/formacontrato | Localizar o cadastrado na listagem | bpse-completo |
| /g/administracao/documentoslegais/formacontrato | Ativar/inativar | bpse-completo |
| /g/administracao/documentoslegais/ssma | Abrir tela | bpse-completo |
| /g/administracao/documentoslegais/ssma | Filtrar/atualizar | bpse-completo |
| /g/administracao/documentoslegais/tipodocumento | Abrir tela | bpse-completo |
| /g/administracao/documentoslegais/tipodocumento | Filtrar/atualizar | bpse-completo |
| /g/administracao/documentoslegais/tipodocumento | Cadastrar (Cadastrar) | bpse-completo |
| /g/administracao/documentoslegais/tipodocumento | Localizar o cadastrado na listagem | bpse-completo |
| /g/administracao/documentoslegais/tipodocumento | Ativar/inativar | bpse-completo |
| /g/administracao/documentoslegais/tiposervico | Abrir tela | bpse-completo |
| /g/administracao/documentoslegais/tiposervico | Filtrar/atualizar | bpse-completo |
| /g/administracao/documentoslegais/tiposervico | Cadastrar (Cadastrar) | bpse-completo |
| /g/administracao/documentoslegais/tiposervico | Localizar o cadastrado na listagem | bpse-completo |
| /g/administracao/documentoslegais/tiposervico | Ativar/inativar | bpse-completo |
| /g/administracao/fornecedor | Abrir tela | bpse-completo |
| /g/administracao/fornecedor | Filtrar/atualizar | bpse-completo |
| /g/administracao/fornecedor | Editar (só abrir) | bpse-completo |
| /g/administracao/gestor-aprovacao-config | Abrir tela | bpse-completo, cmpc-completo |
| /g/administracao/gestor-aprovacao-config | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/administracao/pesquisaclima | Abrir tela | bpse-completo |
| /g/administracao/planejamentodiario | Abrir tela | bpse-completo, bpse-restrito |
| /g/administracao/planejamentodiario | Filtrar/atualizar | bpse-completo, bpse-restrito |
| /g/admissao/admissao | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/admissao/documentos/carta-oferta | Abrir tela | bpse-completo |
| /g/admissao/import | Abrir tela | bpse-completo |
| /g/alterar-senha | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/apontamento/cih | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/apontamento/cih | Aprovação Gestor (só abrir) | bpse-completo, cmpc-completo |
| /g/apontamento/cih | Visualizar (só abrir) | cmpc-completo |
| /g/apontamento/intermitente | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/apontamento/intermitente | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/areas | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/areas | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/areas | Cadastrar (Cadastrar Área) | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/areas | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/areas | Ativar/inativar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/areas | Editar e salvar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/aso-periodicidade | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/aso-periodicidade | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacao | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliacao | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliacao | Cadastrar (Cadastrar) | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliacao | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliacao | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliacao | Exportar: Exportar Excel | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliacao | Editar e salvar | cmpc-completo |
| /g/cadastro/avaliacoes/avaliacaotipo | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacaotipo | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacaotipo | Cadastrar (Cadastrar Tipo de Avaliações) | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacaotipo | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacaotipo | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliacaotopico | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacaotopico | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/avaliacaotopico | Editar (só abrir) | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliadortipo | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliadortipo | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliadortipo | Cadastrar (Cadastrar Tipo de Avaliadores) | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliadortipo | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliadortipo | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/avaliar | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo |
| /g/cadastro/avaliacoes/avaliar | Exportar: Exportar PDF | bpse-completo |
| /g/cadastro/avaliacoes/performance/avaliacao | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliacao | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliacao | Exportar: Exportar Excel | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliacao | Cadastrar (Cadastrar) | cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliacao | Localizar o cadastrado na listagem | cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliacao | Ativar/inativar | cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Cadastrar (Cadastrar Tipo de Avaliações) | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Ativar/inativar | bpse-completo |
| /g/cadastro/avaliacoes/performance/avaliacaotopico | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliacaotopico | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Cadastrar (Cadastrar Tipo de Avaliadores) | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliar | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo |
| /g/cadastro/avaliacoes/performance/avaliar | Exportar: Exportar PDF | bpse-completo |
| /g/cadastro/beneficios | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/beneficios | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/beneficios | Cadastrar (Cadastrar Benefício) | bpse-completo, cmpc-completo |
| /g/cadastro/beneficios | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/beneficios | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/centrocusto | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/centrocusto | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/centrocusto | Cadastrar (Cadastrar) | bpse-completo, cmpc-completo |
| /g/cadastro/centrocusto | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/centrocusto | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/cadastro/centrocusto | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/departamento | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/departamento | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/departamento | Cadastrar (Departamento) | bpse-completo, cmpc-completo |
| /g/cadastro/departamento | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/departamento | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/documentos-preadmissao | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/documentos-preadmissao | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/documentos-preadmissao | Cadastrar (Cadastrar) | bpse-completo, cmpc-completo |
| /g/cadastro/dossietipos | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/dossietipos | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/dossietipos | Cadastrar (Cadastrar) | bpse-completo, cmpc-completo |
| /g/cadastro/dossietipos | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/dossietipos | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/cadastro/dossietipos | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/empresa-exame | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/empresa-exame | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/cadastro/empresa-temporaria | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/empresa-temporaria | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/empresatreinamento | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/empresatreinamento | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/empresatreinamento | Cadastrar (Empresa Treinamento) | bpse-completo, cmpc-completo |
| /g/cadastro/empresatreinamento | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/empresatreinamento | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/cadastro/empresatreinamento | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/instrutor | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/instrutor | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/instrutor | Cadastrar (Instrutor) | bpse-completo, cmpc-completo |
| /g/cadastro/instrutor | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/instrutor | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/padroestreinamento | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/padroestreinamento | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/padroestreinamento | Cadastrar (Cadastrar) | bpse-completo, cmpc-completo |
| /g/cadastro/padroestreinamento | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/padroestreinamento | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/projetos | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/projetos | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/projetos | Cadastrar (Cadastrar Projeto) | bpse-completo, cmpc-completo |
| /g/cadastro/projetos | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/projetos | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/provas | Abrir tela | bpse-completo |
| /g/cadastro/provas | Filtrar/atualizar | bpse-completo |
| /g/cadastro/tipocih | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/tipocih | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/tipocih | Cadastrar (Cadastrar Tipo CIH) | bpse-completo, cmpc-completo |
| /g/cadastro/tipocih | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/tipocih | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/cadastro/tipocih | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentoindustria | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentoindustria | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentoindustria | Cadastrar (Treinamento Indústria) | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentoindustria | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentoindustria | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentoindustria | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentosgi | Abrir tela | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentosgi | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentosgi | Cadastrar (Treinamento) | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentosgi | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/cadastro/treinamentosgi | Editar e salvar | bpse-completo, cmpc-completo |
| /g/cadastro/vagas | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cadastro/vagas | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cadastro/vagas | Cadastrar (Cadastrar Cargo) | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cadastro/vagas | Localizar o cadastrado na listagem | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cadastro/vagas | Ativar/inativar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cadastro/vagas | Editar e salvar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cadastro/vagas-abertas | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cadastro/vagas-abertas | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/cadastro/vagas-abertas | Editar (só abrir) | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/certificado | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/certificado | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/chat | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/classificacao-plano-conta | Abrir tela | bpse-completo |
| /g/classificacao-plano-conta | Filtrar/atualizar | bpse-completo |
| /g/clouds/cadastro | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo |
| /g/clouds/cadastro | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo |
| /g/clouds/configuracoes | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo |
| /g/clouds/configuracoes | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo |
| /g/clouds/configuracoes | Cadastrar (Cadastrar) | bpse-completo, bpse-restrito, cmpc-completo |
| /g/clouds/configuracoes | Editar (só abrir) | bpse-completo, bpse-restrito |
| /g/clouds/configuracoes | Localizar o cadastrado na listagem | cmpc-completo |
| /g/clouds/configuracoes | Editar e salvar | cmpc-completo |
| /g/configuracoes/whatsapp | Abrir tela | bpse-completo, cmpc-completo |
| /g/configuracoes/whatsapp › Dados de contato | Abrir aba | bpse-completo, cmpc-completo |
| /g/configuracoes/whatsapp › Módulos | Abrir aba | bpse-completo, cmpc-completo |
| /g/configuracoes/whatsapp › Templates | Abrir aba | bpse-completo, cmpc-completo |
| /g/configuracoes/whatsapp › Usuários | Abrir aba | bpse-completo, cmpc-completo |
| /g/controle-exames | Abrir tela | bpse-completo, cmpc-completo |
| /g/controle-ponto/ajustar-jornadas | Abrir tela | bpse-completo |
| /g/controle-ponto/configuracoes | Abrir tela | bpse-completo |
| /g/controle-ponto/configuracoes › Controle de ponto | Abrir aba | bpse-completo |
| /g/controle-ponto/configuracoes › Perimetros | Abrir aba | bpse-completo |
| /g/controle-ponto/configuracoes › Perimetros | Editar (só abrir) | bpse-completo |
| /g/controle-ponto/escalas | Abrir tela | bpse-completo |
| /g/controle-ponto/escalas | Editar (só abrir) | bpse-completo |
| /g/controle-ponto/feriados | Abrir tela | bpse-completo |
| /g/controle-ponto/feriados | Filtrar/atualizar | bpse-completo |
| /g/controle-ponto/feriados | Alterar (só abrir) | bpse-completo |
| /g/controle-ponto/folha-manual | Abrir tela | bpse-completo |
| /g/controle-ponto/folha-manual | Filtrar/atualizar | bpse-completo |
| /g/controle-ponto/folha-ponto | Abrir tela | bpse-completo, bpse-restrito |
| /g/controle-ponto/folha-ponto | Detalhes (só abrir) | bpse-completo |
| /g/controle-ponto/folha-ponto/relatorio-sintetico | Abrir tela | bpse-completo, bpse-restrito |
| /g/controle-ponto/ocorrencias_jornadas | Abrir tela | bpse-completo, bpse-restrito |
| /g/controle-ponto/ocorrencias_jornadas | Filtrar/atualizar | bpse-completo, bpse-restrito |
| /g/controle-ponto/ocorrencias_jornadas | Cadastrar (Cadastrar) | bpse-completo |
| /g/controle-ponto/ocorrencias_jornadas | Localizar o cadastrado na listagem | bpse-completo |
| /g/controle-ponto/ocorrencias_jornadas | Alterar e salvar | bpse-completo |
| /g/controle-ponto/ocorrencias_jornadas | Excluir | bpse-completo |
| /g/controle-ponto/ponto-eletronico | Abrir tela | bpse-completo, bpse-restrito |
| /g/curriculos/curriculos-selecionados | Abrir tela | bpse-completo |
| /g/curriculos/curriculos-selecionados | Filtrar/atualizar | bpse-completo |
| /g/curriculos/curriculos-selecionados | Visualizar (só abrir) | bpse-completo |
| /g/curriculos/recrutamentos | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/curriculos/recrutamentos | Editar (só abrir) | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/curriculos/recrutamentos | Exportar: file-pdf | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/curriculos/recrutamentos | Exportar: Exportar Excel | bpse-completo, bpse-restrito |
| /g/dashboard | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/entrevista-gestor | Abrir tela | bpse-completo, bpse-restrito |
| /g/entrevistas/entrevista-gestor | Filtrar/atualizar | bpse-completo, bpse-restrito |
| /g/entrevistas/entrevista-rh | Abrir tela | bpse-completo, bpse-restrito |
| /g/entrevistas/entrevista-rh | Filtrar/atualizar | bpse-completo, bpse-restrito |
| /g/entrevistas/parecer_rh | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer_rh | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer_rh | Editar (só abrir) | bpse-completo, bpse-restrito, cmpc-completo |
| /g/entrevistas/parecer_rh | Visualizar (só abrir) | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer_rh | Exportar: Exportar Excel 0 | bpse-completo, bpse-restrito |
| /g/entrevistas/parecer-entrevista-tecnica | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer-entrevista-tecnica | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer-entrevista-tecnica | Editar (só abrir) | bpse-completo, bpse-restrito |
| /g/entrevistas/parecer-entrevista-tecnica | Visualizar (só abrir) | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer-entrevista-tecnica | Exportar: Gerar PDF | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer-entrevista-tecnica | Exportar: Exportar Excel 0 | bpse-completo, bpse-restrito |
| /g/entrevistas/parecer-rota | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer-rota | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer-rota | Exportar: Exportar Excel 0 | bpse-completo, bpse-restrito, cmpc-completo |
| /g/entrevistas/parecer-teste-pratico | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer-teste-pratico | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/entrevistas/parecer-teste-pratico | Exportar: Exportar Excel 0 | bpse-completo, bpse-restrito |
| /g/entrevistas/resultado-integrado | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo |
| /g/entrevistas/resultado-integrado | Editar (só abrir) | bpse-completo, bpse-restrito, cmpc-completo |
| /g/entrevistas/resultado-integrado | Visualizar (só abrir) | bpse-completo, bpse-restrito, cmpc-completo |
| /g/entrevistas/resultado-integrado | Exportar: Imprimir | bpse-completo, bpse-restrito, cmpc-completo |
| /g/entrevistas/resultado-integrado | Exportar: Exportar Excel 0 | bpse-completo, bpse-restrito |
| /g/fluxo-caixa | Abrir tela | bpse-completo |
| /g/fluxo-caixa | Filtrar/atualizar | bpse-completo |
| /g/formas-pagamento | Abrir tela | bpse-completo |
| /g/formas-pagamento | Filtrar/atualizar | bpse-completo |
| /g/formas-pagamento | Cadastrar (Cadastrar) | bpse-completo |
| /g/formas-pagamento | Localizar o cadastrado na listagem | bpse-completo |
| /g/formas-pagamento | Alterar e salvar | bpse-completo |
| /g/formas-pagamento | Excluir | bpse-completo |
| /g/historico | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/ocorrencia | Abrir tela | bpse-completo, bpse-restrito |
| /g/ocorrencia | Filtrar/atualizar | bpse-completo, bpse-restrito |
| /g/papeis | Abrir tela | bpse-completo, cmpc-completo |
| /g/papeis | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/papeis | Cadastrar (Novo grupo) | bpse-completo, cmpc-completo |
| /g/papeis | Localizar o cadastrado na listagem | bpse-completo, cmpc-completo |
| /g/papeis | Ativar/inativar | bpse-completo, cmpc-completo |
| /g/papeis | Editar e salvar | bpse-completo, cmpc-completo |
| /g/planejamento/mobilizacao | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/planejamento/movimentacao | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/planejamento/movimentacao | Aprovação Gestor (só abrir) | bpse-completo |
| /g/planejamento/movimentacao | Visualizar (só abrir) | bpse-completo, cmpc-completo |
| /g/planejamento/movimentacao | Exportar: Aviso Prévio (PDF) | bpse-completo, cmpc-completo |
| /g/planejamento/movimentacao | Exportar: Exportar Excel | bpse-completo, cmpc-completo |
| /g/planejamento/requisicao-vaga | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/planejamento/requisicao-vaga | Aprovação RH (só abrir) | bpse-completo, bpse-restrito, cmpc-completo |
| /g/planejamento/requisicao-vaga | Visualizar (só abrir) | bpse-completo, bpse-restrito, cmpc-completo |
| /g/planejamento/requisicao-vaga | Exportar: Exportar Excel | bpse-completo, bpse-restrito, cmpc-completo |
| /g/planejamento/requisicao-vaga/configurar-campos | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/planejamento/requisicao-vaga/configurar-campos | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/planejamento/requisicao-vaga/configurar-campos | Cadastrar (Novo campo) | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/plano-conta | Abrir tela | bpse-completo |
| /g/plano-conta | Filtrar/atualizar | bpse-completo |
| /g/portaria | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/portaria | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/portaria | Exportar: EXPORTAR EXCEL 0 | bpse-completo |
| /g/posadmissao | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/posadmissao | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/preadmissao | Abrir tela | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/preadmissao | Filtrar/atualizar | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/preadmissao | Visualizar documentos (só abrir) | cmpc-completo, cmpc-restrito |
| /g/relatorios/aniversariantes | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/aniversariantes | Exportar: Exportar PDF | bpse-completo, cmpc-completo |
| /g/relatorios/aniversariantes | Exportar: Exportar Excel | bpse-completo, cmpc-completo |
| /g/relatorios/avaliacao-de-experiencia | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/centrodecusto | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/centrodecusto | Exportar: Exportar PDF | bpse-completo |
| /g/relatorios/centrodecusto | Exportar: Exportar Excel | bpse-completo, cmpc-completo |
| /g/relatorios/controleusuarios | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/efetivo | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/efetivo | Exportar: Exportar Excel | bpse-completo |
| /g/relatorios/ferias | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/ferias | Exportar: Exportar Excel | cmpc-completo |
| /g/relatorios/medidasadministrativas | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/vencimento-ferias | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/vencimento-ferias | Exportar: Exportar Excel | bpse-completo |
| /g/relatorios/vencimento-treinamento | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/vencimento-treinamento | Exportar: Exportar Excel | cmpc-completo |
| /g/relatorios/vencimentoasos | Abrir tela | bpse-completo, cmpc-completo |
| /g/relatorios/vencimentoasos | Exportar: Exportar Excel | bpse-completo, cmpc-completo |
| /g/treinamento | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/treinamento | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/treinamento | Exportar: Exportar Excel | bpse-completo, bpse-restrito |
| /g/treinamento/import | Abrir tela | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/treinamento/import › Importação | Abrir aba | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/treinamento/import › Importação | Exportar: Baixar modelo Excel | bpse-completo, cmpc-completo, cmpc-restrito |
| /g/treinamento/import › Importação | Exportar: Baixando… | bpse-completo, cmpc-completo |
| /g/treinamento/import › Importados | Abrir aba | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/treinamento/import › Importados | Filtrar/atualizar | bpse-completo, bpse-restrito, cmpc-completo, cmpc-restrito |
| /g/usuarios | Abrir tela | bpse-completo, cmpc-completo |
| /g/usuarios | Filtrar/atualizar | bpse-completo, cmpc-completo |
| /g/usuarios | Editar (só abrir) | bpse-completo, cmpc-completo |
| /g/weekly-report | Abrir tela | bpse-completo |
