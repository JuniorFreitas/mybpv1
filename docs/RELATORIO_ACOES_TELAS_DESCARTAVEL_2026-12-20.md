# Relatório das ações por tela — banco descartável (20/12/2026)

Dados inventados, criados na hora, com um administrador dividido em quatro partes. Nesse banco o robô executa também aprovações, envios, exclusões e demissões. Nas telas de usuários, papéis e clientes, só altera o que ele mesmo criou.

## Resumo

| Perfil | Telas | Erro do sistema | Recusado pelo sistema (validação ou aviso) | Bloqueado por permissão | O robô não conseguiu concluir | Não executado de propósito | OK |
|---|---|---|---|---|---|---|---|
| administrador-1 | 26 | 1 | 16 | 2 | 20 | 1 | 148 |
| administrador-2 | 26 | 0 | 8 | 2 | 24 | 2 | 136 |
| administrador-3 | 34 | 1 | 8 | 3 | 18 | 4 | 161 |
| administrador-4 | 25 | 0 | 9 | 2 | 26 | 0 | 125 |

## Erro do sistema (2)

| Tela | Ação | Detalhe | Perfis | Foto |
|---|---|---|---|---|
| /g/bp-chamados/widget-token | Abrir tela | status 503 | administrador-1 |  |
| /g/controle-ponto/configuracoes › Perimetros | Cadastrar (Adicionar perímetro) | erro de JavaScript: L is not defined | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-19-1.jpg) |

## Recusado pelo sistema (validação ou aviso) (41)

| Tela | Ação | Detalhe | Perfis | Foto |
|---|---|---|---|---|
| /g/administracao/atareuniao | Cadastrar (Cadastrar Ata de Reunião) | 400 em POST /g/administracao/atareuniao: Erro ao Salvar Ata de Reunião / O campo assuntos é obrigatório. / O campo tipos é obrigatório. / O campo acoes é obrigatório. / O campo participantes é obrigatório. | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-1-1.jpg) |
| /g/administracao/clientes | Cadastrar (Cadastrar) | a tela não enviou: × Verificar os erros × Limitado apenas a 1 arquivo(s) Ocorreu um erro × Limitado apenas a 1 arquivo(s) Ocorreu um erro × Limitado apenas a 1 arquivo(s) Ocorreu um erro × Limitado apenas a 1 arquivo(s) Ocorreu um erro | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-1-1.jpg) |
| /g/administracao/documentoslegais/contrato | Cadastrar (Cadastrar) | a tela não enviou: × Existem campos obrigatórios não preenchidos × Limitado apenas a 1 arquivo(s) Ocorreu um erro × Limitado apenas a 1 arquivo(s) Ocorreu um erro × Limitado apenas a 1 arquivo(s) Ocorreu um erro | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-1-1.jpg) |
| /g/administracao/documentoslegais/empresa | Cadastrar (Cadastrar) | a tela não enviou: × Existem campos obrigatórios não preenchidos | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-1-1.jpg) |
| /g/administracao/documentoslegais/formacontrato | Editar | 405 em GET /g/administracao/documentoslegais/formacontrato/{id}: The GET method is not supported for route g/administracao/documentoslegais/formacontrato/1. Supported methods: PUT, PATCH. | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-2-1.jpg) |
| /g/administracao/documentoslegais/ssma | Cadastrar (Cadastrar) | a tela não enviou: × Existem campos obrigatórios não preenchidos | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-2-1.jpg) |
| /g/administracao/documentoslegais/tipodocumento | Editar | 405 em GET /g/administracao/documentoslegais/tipodocumento/{id}: The GET method is not supported for route g/administracao/documentoslegais/tipodocumento/1. Supported methods: PUT, PATCH. | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-2-1.jpg) |
| /g/administracao/documentoslegais/tiposervico | Editar | 405 em GET /g/administracao/documentoslegais/tiposervico/{id}: The GET method is not supported for route g/administracao/documentoslegais/tiposervico/1. Supported methods: PUT, PATCH. | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-2-1.jpg) |
| /g/administracao/fornecedor | Cadastrar (Cadastrar) | a tela não enviou: × Verificar os erros | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-3-1.jpg) |
| /g/administracao/pesquisaclima | Filtrar por campo 1 | 404 em GET /g/administracao/pesquisaclima/chart/: The route g/administracao/pesquisaclima/chart could not be found. | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-4-1.jpg) |
| /g/administracao/planejamentodiario | Cadastrar (Cadastrar Planejamento Diário) | 400 em POST /g/administracao/planejamentodiario: Erro ao Salvar Planejamento Diário / O campo tarefas é obrigatório. / O campo data é obrigatório. | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-3-1.jpg) |
| /g/admissao/admissao | Cadastrar (Admissão avulsa) | a tela não enviou: × Atenção! Verifique os campos | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-4-1.jpg) |
| /g/admissao/documentos/carta-oferta | Cadastrar (Nova carta) | a tela não enviou: × Selecione o candidato e a vaga aberta. | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-5-1.jpg) |
| /g/cadastro/avaliacoes/avaliacaotipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliacaotipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliacaotipo/1. Supported methods: PUT, PATCH. | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-6-1.jpg) |
| /g/cadastro/avaliacoes/avaliadores | Abrir tela | × Ocorreu um erro avaliacao_id: O campo avaliacao id é obrigatório. | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-5-1.jpg) |
| /g/cadastro/avaliacoes/avaliadortipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliadortipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliadortipo/2. Supported methods: PUT, PATCH. | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-9-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliacaotipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliacaotipo/2. Supported methods: PUT, PATCH. | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-10-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliadores | Abrir tela | × Ocorreu um erro avaliacao_id: O campo avaliacao id é obrigatório. | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-6-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Editar | 405 em GET /g/cadastro/avaliacoes/avaliadortipo/{id}: The GET method is not supported for route g/cadastro/avaliacoes/avaliadortipo/1. Supported methods: PUT, PATCH. | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-7-1.jpg) |
| /g/cadastro/beneficios | Cadastrar (Cadastrar Benefício) | a tela não enviou: × Verificar os erros | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-7-1.jpg) |
| /g/cadastro/empresa-exame | Cadastrar (Cadastrar) | 400 em POST /g/cadastro/empresa-exame: Erro ao cadastrar Empresa / O campo dados.email não contém um endereço de email válido. | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-9-1.jpg) |
| /g/cadastro/empresa-temporaria | Cadastrar (Cadastrar) | 400 em POST /g/cadastro/empresa-temporaria: Erro ao cadastrar Empresa Temporaria / O campo dados.email não contém um endereço de email válido. | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-9-1.jpg) |
| /g/cadastro/provas | Cadastrar (Cadastrar) | 400 em POST /g/cadastro/provas: ERRO: É necessário inserir Questões | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-10-1.jpg) |
| /g/cadastro/vagas-abertas | Cadastrar (Cadastrar Vaga Aberta) | a tela não enviou: × O Campo Cidade não pode ficar vazio Erro × O Campo Cidade não pode ficar vazio Erro | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-11-1.jpg) |
| /g/cliente-logo | Abrir tela | × Ocorreu um erro No query results for model [App\Models\LogoCliente] 1 | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-12-1.jpg) |
| /g/configuracoes/notificacoes | Cadastrar (Cadastrar) | 422 em POST /g/configuracoes/notificacoes/grupos: O valor selecionado para o campo tipo codigo é inválido. / O valor selecionado para o campo tipo codigo é inválido. | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-13-2.jpg) |
| /g/controle-exames | Abrir tela | × Ocorreu um erro No query results for model [App\Models\Formulario]. | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-14-1.jpg) |
| /g/controle-ponto/escalas | Cadastrar (Adicionar escala) | 400 em POST /g/controle-ponto/escalas: Não foi possível concluir a operação. Se o problema continuar, informe ao suporte o código MFNZTAME. | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-14-1.jpg) |
| /g/controle-ponto/feriados | Cadastrar (Cadastrar) | 400 em POST /g/controle-ponto/feriados: Erro ao cadastrar feriado / O campo data é obrigatório. | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-20-1.jpg) |
| /g/entrevistas/parecer_rh | Entrevistar e confirmar | a tela não enviou: validação sem mensagem | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-18-7.jpg) |
| /g/fluxo-caixa | Cadastrar (Novo lançamento) | a tela não enviou: validação sem mensagem | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-23-1.jpg) |
| /g/ocorrencia | Cadastrar (Nova Ocorrência) | a tela não enviou: × Verificar os erros | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-19-1.jpg) |
| /g/papeis | Editar | 404 em GET /g/papeis/{id}/editar: No query results for model [App\Models\Papel]. | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-21-1.jpg) |
| /g/planejamento/movimentacao › Férias | Cadastrar (Solicitar) | 400 em POST /g/planejamento/movimentacao/ferias-prevista: Erro ao Solicitar Férias / O campo periodo aquisitivo id deve conter um número inteiro. | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-2.jpg) |
| /g/planejamento/movimentacao › Intermitente p/ Fixo | Cadastrar (Solicitar) | a tela não enviou: × Campo NOVO CARGO não pode ficar vazio | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-7.jpg) |
| /g/planejamento/movimentacao › Mudança de Cargo | Cadastrar (Solicitar) | a tela não enviou: × Nenhuma mudança foi solicitada | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-5.jpg) |
| /g/plano-conta | Cadastrar (Cadastrar) | 400 em POST /g/plano-conta: Erro ao cadastrar plano de conta / O campo categoria plano id deve conter um número superior ou igual a 1. | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-20-1.jpg) |
| /g/posadmissao | Demitir e confirmar | a tela não enviou: × Verifique os erros | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-22-5.jpg) |
| /g/testemunhal | Cadastrar (Cadastrar) | 404 em GET /g/storage/anexo/rvAcmA8UIJkcp4s6GyVHNypxINzZDXQ3D95GIZTc_p.png: × Limitado apenas a 1 arquivo(s) Ocorreu um erro | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-24-1.jpg) |
| /g/testemunhal | Editar | 404 em GET /g/storage/anexo/rvAcmA8UIJkcp4s6GyVHNypxINzZDXQ3D95GIZTc_p.png:  | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-24-2.jpg) |
| /g/testemunhal | Excluir | 404 GET /g/storage/anexo/rvAcmA8UIJkcp4s6GyVHNypxINzZDXQ3D95GIZTc_p.png  | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-24-3.jpg) |

## O robô não conseguiu concluir (88)

| Tela | Ação | Detalhe | Perfis | Foto |
|---|---|---|---|---|
| /g/administracao/aprovacao-extra-config | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-0-1.jpg) |
| /g/administracao/gestor-aprovacao-config | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-3-1.jpg) |
| /g/admissao/admissao | Exportar: Exportar Excel 0 | botão desabilitado: não há registro para exportar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-4-2.jpg) |
| /g/apontamento/cih | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-4-1.jpg) |
| /g/apontamento/cih | Exportar: Exportar PDF | clicou e nada foi baixado nem enviado | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-4-2.jpg) |
| /g/apontamento/cih | Exportar: Exportar Excel 0 | clicou e nada foi baixado nem enviado | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-4-3.jpg) |
| /g/apontamento/intermitente | Roteiro da tela | passou de 20 minutos | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-6-1.jpg) |
| /g/apontamento/intermitente | Cadastrar (Convocar) | não encontrei o botão de salvar (formulário em etapas ou desabilitado) | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-6-2.jpg) |
| /g/cadastro/avaliacoes/avaliacao | Cadastrar (Cadastrar) | formulário sem campos preenchíveis | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-8-1.jpg) |
| /g/cadastro/avaliacoes/avaliacaotopico | Cadastrar (Cadastrar) | não encontrei o botão de salvar (formulário em etapas ou desabilitado) | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-5-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacao | Cadastrar (Cadastrar) | não encontrei o botão de salvar (formulário em etapas ou desabilitado) | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-6-1.jpg) |
| /g/cadastro/avaliacoes/performance/avaliacaotopico | Cadastrar (Cadastrar) | não encontrei o botão de salvar (formulário em etapas ou desabilitado) | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-8-1.jpg) |
| /g/cadastro/documentos-preadmissao | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-12-1.jpg) |
| /g/certificado | Exportar: Certificados 0 | botão desabilitado: não há registro para exportar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-12-1.jpg) |
| /g/clouds/cadastro | Cadastrar (Novo Cloud) | o botão não abriu janela nem outra página | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-18-1.jpg) |
| /g/clouds/configuracoes | Excluir | sem resposta do servidor | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-13-1.jpg) |
| /g/configuracoes/notificacoes | Filtrar por Tipo | não foi possível clicar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-13-1.jpg) |
| /g/controle-exames | Filtrar por Exibir | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-14-2.jpg) |
| /g/controle-ponto/ponto-eletronico | Cadastrar (Registrar ponto) | formulário sem campos preenchíveis | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-16-1.jpg) |
| /g/curriculos/recrutamentos | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-17-1.jpg) |
| /g/entrevistas/entrevista-gestor | Filtrar por Estado | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-16-1.jpg) |
| /g/entrevistas/entrevista-gestor | Filtrar por Classificação individual | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-16-2.jpg) |
| /g/entrevistas/entrevista-gestor | Filtrar por Nota individual | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-16-3.jpg) |
| /g/entrevistas/entrevista-gestor | Filtrar por Nota RH | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-16-4.jpg) |
| /g/entrevistas/entrevista-gestor | Filtrar por Classificação RH | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-16-5.jpg) |
| /g/entrevistas/entrevista-gestor | Filtrar por Exibir | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-16-6.jpg) |
| /g/entrevistas/entrevista-rh | Filtrar por Estado | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-18-1.jpg) |
| /g/entrevistas/entrevista-rh | Filtrar por Classificação individual | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-18-2.jpg) |
| /g/entrevistas/entrevista-rh | Filtrar por Nota individual | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-18-3.jpg) |
| /g/entrevistas/entrevista-rh | Filtrar por Nota RH | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-18-4.jpg) |
| /g/entrevistas/entrevista-rh | Filtrar por Classificação RH | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-18-5.jpg) |
| /g/entrevistas/entrevista-rh | Filtrar por Exibir | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-18-6.jpg) |
| /g/entrevistas/entrevista-rh | Exportar: Exportar Excel 0 | botão desabilitado: não há registro para exportar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-18-7.jpg) |
| /g/entrevistas/parecer_rh | Filtrar por Estado | não foi possível clicar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-18-1.jpg) |
| /g/entrevistas/parecer_rh | Filtrar por Nota RH | não foi possível clicar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-18-2.jpg) |
| /g/entrevistas/parecer_rh | Filtrar por Final RH | não foi possível clicar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-18-3.jpg) |
| /g/entrevistas/parecer_rh | Filtrar por Rota | não foi possível clicar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-18-4.jpg) |
| /g/entrevistas/parecer_rh | Filtrar por Técnica | não foi possível clicar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-18-5.jpg) |
| /g/entrevistas/parecer_rh | Filtrar por Teste | não foi possível clicar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-18-6.jpg) |
| /g/entrevistas/parecer_rh | Exportar: Exportar Excel 0 | botão desabilitado: não há registro para exportar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-18-8.jpg) |
| /g/entrevistas/parecer-entrevista-tecnica | Filtrar por Estado | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-17-1.jpg) |
| /g/entrevistas/parecer-entrevista-tecnica | Filtrar por Rota | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-17-2.jpg) |
| /g/entrevistas/parecer-entrevista-tecnica | Filtrar por Exibir | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-17-3.jpg) |
| /g/entrevistas/parecer-entrevista-tecnica | Exportar: Exportar Excel 0 | botão desabilitado: não há registro para exportar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-17-4.jpg) |
| /g/entrevistas/parecer-rota | Filtrar por Estado | não foi possível clicar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-22-1.jpg) |
| /g/entrevistas/parecer-rota | Filtrar por Rota | não foi possível clicar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-22-2.jpg) |
| /g/entrevistas/parecer-rota | Filtrar por Exibir | não foi possível clicar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-22-3.jpg) |
| /g/entrevistas/parecer-rota | Exportar: Exportar Excel 0 | botão desabilitado: não há registro para exportar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-22-4.jpg) |
| /g/entrevistas/parecer-teste-pratico | Filtrar por Estado | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-19-1.jpg) |
| /g/entrevistas/parecer-teste-pratico | Filtrar por Rota | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-19-2.jpg) |
| /g/entrevistas/parecer-teste-pratico | Filtrar por Exibir | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-19-3.jpg) |
| /g/entrevistas/parecer-teste-pratico | Exportar: Exportar Excel 0 | botão desabilitado: não há registro para exportar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-19-4.jpg) |
| /g/entrevistas/resultado-integrado | Filtrar por Nota individual | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-18-1.jpg) |
| /g/entrevistas/resultado-integrado | Filtrar por Nota RH | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-18-2.jpg) |
| /g/entrevistas/resultado-integrado | Filtrar por Exibir | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-18-3.jpg) |
| /g/entrevistas/resultado-integrado | Exportar: Exportar Excel 0 | botão desabilitado: não há registro para exportar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-18-4.jpg) |
| /g/historico | Filtrar por Tipo admissão | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-20-1.jpg) |
| /g/historico | Filtrar por Ordenar por | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-20-2.jpg) |
| /g/historico | Filtrar por Por página | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-20-3.jpg) |
| /g/planejamento/movimentacao › Demissão | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-1.jpg) |
| /g/planejamento/movimentacao › Férias | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-3.jpg) |
| /g/planejamento/movimentacao › Intermitente p/ Fixo | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-8.jpg) |
| /g/planejamento/movimentacao › Mudança de Cargo | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-6.jpg) |
| /g/planejamento/movimentacao › Transferência | Cadastrar (Solicitar) | botão de salvar desabilitado ou coberto | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-9.jpg) |
| /g/planejamento/movimentacao › Transferência | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-10.jpg) |
| /g/planejamento/movimentacao › Valor Extra | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-20-4.jpg) |
| /g/planejamento/requisicao-vaga | Cadastrar (Solicitar) | botão de salvar desabilitado ou coberto | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-27-1.jpg) |
| /g/planejamento/requisicao-vaga | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-27-2.jpg) |
| /g/planejamento/requisicao-vaga/configurar-campos | Localizar o cadastrado na listagem | não apareceu ao buscar pelo nome de teste | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-21-1.jpg) |
| /g/portaria | Exportar: Imprimir 0 | botão desabilitado: não há registro para exportar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-28-1.jpg) |
| /g/portaria | Exportar: EXPORTAR EXCEL 0 | botão desabilitado: não há registro para exportar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-28-2.jpg) |
| /g/posadmissao | Filtrar por Por demitidos | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-22-1.jpg) |
| /g/posadmissao | Filtrar por Centro de custo | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-22-2.jpg) |
| /g/posadmissao | Filtrar por Entrevista desligamento | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-22-3.jpg) |
| /g/posadmissao | Filtrar por Exibir | não foi possível clicar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-22-4.jpg) |
| /g/posadmissao | Exportar: Exportar Excel 0 | botão continua desabilitado com registros na tela | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-22-6.jpg) |
| /g/relatorios/avaliacao-de-experiencia | Filtrar por Função | não foi possível clicar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-29-1.jpg) |
| /g/relatorios/ferias | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-23-1.jpg) |
| /g/relatorios/medidasadministrativas | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-23-1.jpg) |
| /g/relatorios/vencimento-ferias | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-24-1.jpg) |
| /g/relatorios/vencimento-treinamento | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-31-1.jpg) |
| /g/relatorios/vencimentoasos › Gráficos | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-24-2.jpg) |
| /g/relatorios/vencimentoasos › Lista | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-4 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-4-24-1.jpg) |
| /g/treinamento | Filtrar por Padrão | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-25-1.jpg) |
| /g/treinamento | Filtrar por Foto 3x4 | não foi possível clicar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-25-2.jpg) |
| /g/treinamento | Exportar: Exportar Excel | botão desabilitado: não há registro para exportar | administrador-2 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-2-25-3.jpg) |
| /g/usuarios | Cadastrar (Criar novo usuário) | botão de salvar desabilitado ou coberto | administrador-3 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-3-33-1.jpg) |
| /g/weekly-report | Cadastrar (Criar novo quadro) | o botão não abriu janela nem outra página | administrador-1 | [ver](../output/playwright/acoes-descartavel/evidencias/administrador-1-25-1.jpg) |

## Não executado de propósito (7)

| Tela | Ação | Detalhe | Perfis | Foto |
|---|---|---|---|---|
| /g/administracao/clientes | Ativo | agiria sobre registro já existente | administrador-2 |  |
| /g/administracao/clientes | Excluir | só há registro que já existia; nada foi excluído | administrador-2 |  |
| /g/admissao/import | Importar arquivo | importação exige planilha preenchida com dados válidos | administrador-1 |  |
| /g/habilidades | Cadastrar (Cadastrar) | salvar mudaria o acesso do próprio usuário de teste | administrador-3 |  |
| /g/habilidades | Excluir | só há registro que já existia; nada foi excluído | administrador-3 |  |
| /g/usuarios | Ativo | agiria sobre registro já existente | administrador-3 |  |
| /g/usuarios | Excluir | só há registro que já existia; nada foi excluído | administrador-3 |  |

## Bloqueios que merecem conferência (9)

Negados apesar de o perfil ter a permissão da tela, ou negados depois de a tela abrir.

| Tela | Ação | Detalhe | Perfis |
|---|---|---|---|
| /g/acesso-clinica | Abrir tela | abriu, mas negou a chamada POST /g/acesso-clinica/atualizar | administrador-1 |
| /g/administracao/documento-assinatura | Abrir tela | 403 mesmo tendo a permissão | administrador-1 |
| /g/administracao/documento-assinatura/config | Abrir tela | 403 mesmo tendo a permissão | administrador-2 |
| /g/administracao/documento-assinatura/solicitantes | Abrir tela | 403 mesmo tendo a permissão | administrador-3 |
| /g/cadastro/carteirastreinamento | Abrir tela | 403 mesmo tendo a permissão | administrador-2 |
| /g/cadastro/carteirastreinamento/empresas | Abrir tela | 403 mesmo tendo a permissão | administrador-3 |
| /g/cadastro/etiquetasbloqueio | Abrir tela | 403 mesmo tendo a permissão | administrador-4 |
| /g/relatorios/nps | Abrir tela | 403 mesmo tendo a permissão | administrador-3 |
| /g/relatorios/nps/ciclos | Abrir tela | 403 mesmo tendo a permissão | administrador-4 |

## Telas bloqueadas por falta de permissão — esperado (0)

Nenhum.

## Botões que o perfil restrito não recebe (0)

O completo executou a ação e o restrito, na mesma tela, não teve o botão. Pode também ser falta de registro na listagem.

Nenhum.

## Tudo que passou

| Tela | Ação | Perfis |
|---|---|---|
| /g/administracao/aniversariantes | Abrir tela | administrador-3 |
| /g/administracao/aniversariantes | Filtrar/atualizar | administrador-3 |
| /g/administracao/aniversariantes | Filtrar por Aniversariantes do dia | administrador-3 |
| /g/administracao/aprovacao-extra-config | Abrir tela | administrador-4 |
| /g/administracao/aprovacao-extra-config | Filtrar/atualizar | administrador-4 |
| /g/administracao/aprovacao-extra-config | Cadastrar (Cadastrar) | administrador-4 |
| /g/administracao/atareuniao | Abrir tela | administrador-1 |
| /g/administracao/atareuniao | Filtrar/atualizar | administrador-1 |
| /g/administracao/carta-oferta-template | Abrir tela | administrador-2 |
| /g/administracao/carta-oferta-template › Ferramentas | Abrir aba | administrador-2 |
| /g/administracao/carta-oferta-template › Histórico | Abrir aba | administrador-2 |
| /g/administracao/clientes | Abrir tela | administrador-2 |
| /g/administracao/clientes | Filtrar/atualizar | administrador-2 |
| /g/administracao/clientes | Filtrar por Tipo | administrador-2 |
| /g/administracao/clientes | Filtrar por Status | administrador-2 |
| /g/administracao/clientes | Exportar: file-pdf | administrador-2 |
| /g/administracao/clientes | Editar (só abrir) | administrador-2 |
| /g/administracao/documentoslegais/contrato | Abrir tela | administrador-4 |
| /g/administracao/documentoslegais/contrato | Filtrar/atualizar | administrador-4 |
| /g/administracao/documentoslegais/contrato | Filtrar por Status | administrador-4 |
| /g/administracao/documentoslegais/empresa | Abrir tela | administrador-3 |
| /g/administracao/documentoslegais/empresa | Filtrar/atualizar | administrador-3 |
| /g/administracao/documentoslegais/empresa | Filtrar por Status | administrador-3 |
| /g/administracao/documentoslegais/formacontrato | Abrir tela | administrador-4 |
| /g/administracao/documentoslegais/formacontrato | Filtrar/atualizar | administrador-4 |
| /g/administracao/documentoslegais/formacontrato | Cadastrar (Cadastrar) | administrador-4 |
| /g/administracao/documentoslegais/formacontrato | Localizar o cadastrado na listagem | administrador-4 |
| /g/administracao/documentoslegais/formacontrato | Ativar/inativar | administrador-4 |
| /g/administracao/documentoslegais/ssma | Abrir tela | administrador-1 |
| /g/administracao/documentoslegais/ssma | Filtrar/atualizar | administrador-1 |
| /g/administracao/documentoslegais/ssma | Filtrar por Status | administrador-1 |
| /g/administracao/documentoslegais/tipodocumento | Abrir tela | administrador-2 |
| /g/administracao/documentoslegais/tipodocumento | Filtrar/atualizar | administrador-2 |
| /g/administracao/documentoslegais/tipodocumento | Cadastrar (Cadastrar) | administrador-2 |
| /g/administracao/documentoslegais/tipodocumento | Localizar o cadastrado na listagem | administrador-2 |
| /g/administracao/documentoslegais/tipodocumento | Ativar/inativar | administrador-2 |
| /g/administracao/documentoslegais/tiposervico | Abrir tela | administrador-3 |
| /g/administracao/documentoslegais/tiposervico | Filtrar/atualizar | administrador-3 |
| /g/administracao/documentoslegais/tiposervico | Cadastrar (Cadastrar) | administrador-3 |
| /g/administracao/documentoslegais/tiposervico | Localizar o cadastrado na listagem | administrador-3 |
| /g/administracao/documentoslegais/tiposervico | Ativar/inativar | administrador-3 |
| /g/administracao/fornecedor | Abrir tela | administrador-4 |
| /g/administracao/fornecedor | Filtrar/atualizar | administrador-4 |
| /g/administracao/fornecedor | Filtrar por Tipo | administrador-4 |
| /g/administracao/fornecedor | Filtrar por Status | administrador-4 |
| /g/administracao/gestor-aprovacao-config | Abrir tela | administrador-3 |
| /g/administracao/gestor-aprovacao-config | Filtrar/atualizar | administrador-3 |
| /g/administracao/gestor-aprovacao-config | Cadastrar (Cadastrar) | administrador-3 |
| /g/administracao/pesquisaclima | Abrir tela | administrador-4 |
| /g/administracao/planejamentodiario | Abrir tela | administrador-2 |
| /g/administracao/planejamentodiario | Filtrar/atualizar | administrador-2 |
| /g/admissao/admissao | Abrir tela | administrador-3 |
| /g/admissao/admissao | Ver em tabela | administrador-3 |
| /g/admissao/admissao | Ver em lista | administrador-3 |
| /g/admissao/admissao | Filtrar por Centro de custo | administrador-3 |
| /g/admissao/admissao | Filtrar por Estado | administrador-3 |
| /g/admissao/admissao | Filtrar por Status admissão | administrador-3 |
| /g/admissao/admissao | Filtrar por Tipo admissão | administrador-3 |
| /g/admissao/admissao | Filtrar por Por demitido | administrador-3 |
| /g/admissao/admissao | Filtrar por Exibir | administrador-3 |
| /g/admissao/documentos/carta-oferta | Abrir tela | administrador-3 |
| /g/admissao/documentos/carta-oferta | Filtrar por Status | administrador-3 |
| /g/admissao/documentos/carta-oferta | Filtrar por Ordenar por | administrador-3 |
| /g/admissao/documentos/carta-oferta | Filtrar por Exibir | administrador-3 |
| /g/admissao/import | Abrir tela | administrador-1 |
| /g/alterar-senha | Abrir tela | administrador-1 |
| /g/apontamento/cih | Abrir tela | administrador-2 |
| /g/apontamento/cih | Ver em tabela | administrador-2 |
| /g/apontamento/cih | Ver em lista | administrador-2 |
| /g/apontamento/cih | Filtrar por Status | administrador-2 |
| /g/apontamento/cih | Filtrar por Gestor | administrador-2 |
| /g/apontamento/cih | Cadastrar (Cadastrar) | administrador-2 |
| /g/apontamento/cih | Aprovação Gestor e confirmar | administrador-2 |
| /g/apontamento/cih | Visualizar | administrador-2 |
| /g/apontamento/intermitente | Abrir tela | administrador-3 |
| /g/apontamento/intermitente | Filtrar/atualizar | administrador-3 |
| /g/apontamento/intermitente | Filtrar por Tipos | administrador-3 |
| /g/apontamento/intermitente | Filtrar por Áreas | administrador-3 |
| /g/apontamento/intermitente | Filtrar por Centros de Custo | administrador-3 |
| /g/apontamento/intermitente | Filtrar por Status | administrador-3 |
| /g/cadastro/areas | Abrir tela | administrador-3 |
| /g/cadastro/areas | Filtrar/atualizar | administrador-3 |
| /g/cadastro/areas | Ver em tabela | administrador-3 |
| /g/cadastro/areas | Ver em lista | administrador-3 |
| /g/cadastro/areas | Filtrar por Status | administrador-3 |
| /g/cadastro/areas | Cadastrar (Cadastrar Área) | administrador-3 |
| /g/cadastro/areas | Localizar o cadastrado na listagem | administrador-3 |
| /g/cadastro/areas | Ativar/inativar | administrador-3 |
| /g/cadastro/areas | Editar e salvar | administrador-3 |
| /g/cadastro/aso-periodicidade | Abrir tela | administrador-4 |
| /g/cadastro/aso-periodicidade | Filtrar/atualizar | administrador-4 |
| /g/cadastro/avaliacoes/avaliacao | Abrir tela | administrador-3 |
| /g/cadastro/avaliacoes/avaliacao | Filtrar/atualizar | administrador-3 |
| /g/cadastro/avaliacoes/avaliacao | Filtrar por Ano Avaliação | administrador-3 |
| /g/cadastro/avaliacoes/avaliacao | Filtrar por Tipo Avaliação | administrador-3 |
| /g/cadastro/avaliacoes/avaliacao | Filtrar por Status | administrador-3 |
| /g/cadastro/avaliacoes/avaliacao | Filtrar por Andamento | administrador-3 |
| /g/cadastro/avaliacoes/avaliacao | Exportar: Exportar Excel | administrador-3 |
| /g/cadastro/avaliacoes/avaliacaotipo | Abrir tela | administrador-4 |
| /g/cadastro/avaliacoes/avaliacaotipo | Filtrar/atualizar | administrador-4 |
| /g/cadastro/avaliacoes/avaliacaotipo | Cadastrar (Cadastrar Tipo de Avaliações) | administrador-4 |
| /g/cadastro/avaliacoes/avaliacaotipo | Localizar o cadastrado na listagem | administrador-4 |
| /g/cadastro/avaliacoes/avaliacaotipo | Ativar/inativar | administrador-4 |
| /g/cadastro/avaliacoes/avaliacaotopico | Abrir tela | administrador-1 |
| /g/cadastro/avaliacoes/avaliacaotopico | Filtrar/atualizar | administrador-1 |
| /g/cadastro/avaliacoes/avaliadortipo | Abrir tela | administrador-3 |
| /g/cadastro/avaliacoes/avaliadortipo | Filtrar/atualizar | administrador-3 |
| /g/cadastro/avaliacoes/avaliadortipo | Cadastrar (Cadastrar Tipo de Avaliadores) | administrador-3 |
| /g/cadastro/avaliacoes/avaliadortipo | Localizar o cadastrado na listagem | administrador-3 |
| /g/cadastro/avaliacoes/avaliadortipo | Ativar/inativar | administrador-3 |
| /g/cadastro/avaliacoes/avaliar | Abrir tela | administrador-4 |
| /g/cadastro/avaliacoes/avaliar | Filtrar por Fluxo da avaliação | administrador-4 |
| /g/cadastro/avaliacoes/avaliar | Filtrar por Avaliador | administrador-4 |
| /g/cadastro/avaliacoes/avaliar | Filtrar por Colaborador | administrador-4 |
| /g/cadastro/avaliacoes/avaliar | Filtrar por Como | administrador-4 |
| /g/cadastro/avaliacoes/performance/avaliacao | Abrir tela | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliacao | Filtrar/atualizar | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliacao | Filtrar por Ano Avaliação | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliacao | Filtrar por Tipo Avaliação | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliacao | Filtrar por Status | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliacao | Filtrar por Andamento | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliacao | Exportar: Exportar Excel | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Abrir tela | administrador-3 |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Filtrar/atualizar | administrador-3 |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Cadastrar (Cadastrar Tipo de Avaliações) | administrador-3 |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Localizar o cadastrado na listagem | administrador-3 |
| /g/cadastro/avaliacoes/performance/avaliacaotipo | Ativar/inativar | administrador-3 |
| /g/cadastro/avaliacoes/performance/avaliacaotopico | Abrir tela | administrador-4 |
| /g/cadastro/avaliacoes/performance/avaliacaotopico | Filtrar/atualizar | administrador-4 |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Abrir tela | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Filtrar/atualizar | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Cadastrar (Cadastrar Tipo de Avaliadores) | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Localizar o cadastrado na listagem | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliadortipo | Ativar/inativar | administrador-2 |
| /g/cadastro/avaliacoes/performance/avaliar | Abrir tela | administrador-3 |
| /g/cadastro/avaliacoes/performance/avaliar | Filtrar por Fluxo da avaliação | administrador-3 |
| /g/cadastro/avaliacoes/performance/avaliar | Filtrar por Avaliador | administrador-3 |
| /g/cadastro/avaliacoes/performance/avaliar | Filtrar por Colaborador | administrador-3 |
| /g/cadastro/avaliacoes/performance/avaliar | Filtrar por Como | administrador-3 |
| /g/cadastro/beneficios | Abrir tela | administrador-1 |
| /g/cadastro/beneficios | Filtrar/atualizar | administrador-1 |
| /g/cadastro/beneficios | Ver em tabela | administrador-1 |
| /g/cadastro/beneficios | Ver em lista | administrador-1 |
| /g/cadastro/centrocusto | Abrir tela | administrador-1 |
| /g/cadastro/centrocusto | Filtrar/atualizar | administrador-1 |
| /g/cadastro/centrocusto | Paginar: próxima | administrador-1 |
| /g/cadastro/centrocusto | Paginar: anterior | administrador-1 |
| /g/cadastro/centrocusto | Ver em tabela | administrador-1 |
| /g/cadastro/centrocusto | Ver em lista | administrador-1 |
| /g/cadastro/centrocusto | Filtrar por Status | administrador-1 |
| /g/cadastro/centrocusto | Cadastrar (Cadastrar) | administrador-1 |
| /g/cadastro/centrocusto | Localizar o cadastrado na listagem | administrador-1 |
| /g/cadastro/centrocusto | Ativar/inativar | administrador-1 |
| /g/cadastro/centrocusto | Editar e salvar | administrador-1 |
| /g/cadastro/departamento | Abrir tela | administrador-2 |
| /g/cadastro/departamento | Filtrar/atualizar | administrador-2 |
| /g/cadastro/departamento | Paginar: próxima | administrador-2 |
| /g/cadastro/departamento | Paginar: anterior | administrador-2 |
| /g/cadastro/departamento | Ver em tabela | administrador-2 |
| /g/cadastro/departamento | Ver em lista | administrador-2 |
| /g/cadastro/departamento | Filtrar por Status | administrador-2 |
| /g/cadastro/departamento | Cadastrar (Departamento) | administrador-2 |
| /g/cadastro/departamento | Localizar o cadastrado na listagem | administrador-2 |
| /g/cadastro/departamento | Editar e salvar | administrador-2 |
| /g/cadastro/documentos-preadmissao | Abrir tela | administrador-3 |
| /g/cadastro/documentos-preadmissao | Filtrar/atualizar | administrador-3 |
| /g/cadastro/documentos-preadmissao | Ver em tabela | administrador-3 |
| /g/cadastro/documentos-preadmissao | Ver em lista | administrador-3 |
| /g/cadastro/documentos-preadmissao | Filtrar por Status | administrador-3 |
| /g/cadastro/documentos-preadmissao | Filtrar por Categoria | administrador-3 |
| /g/cadastro/documentos-preadmissao | Cadastrar (Cadastrar) | administrador-3 |
| /g/cadastro/dossietipos | Abrir tela | administrador-4 |
| /g/cadastro/dossietipos | Filtrar/atualizar | administrador-4 |
| /g/cadastro/dossietipos | Ver em tabela | administrador-4 |
| /g/cadastro/dossietipos | Ver em lista | administrador-4 |
| /g/cadastro/dossietipos | Filtrar por Status | administrador-4 |
| /g/cadastro/dossietipos | Filtrar por Escopo | administrador-4 |
| /g/cadastro/dossietipos | Cadastrar (Cadastrar) | administrador-4 |
| /g/cadastro/dossietipos | Localizar o cadastrado na listagem | administrador-4 |
| /g/cadastro/dossietipos | Ativar/inativar | administrador-4 |
| /g/cadastro/dossietipos | Editar e salvar | administrador-4 |
| /g/cadastro/empresa-exame | Abrir tela | administrador-1 |
| /g/cadastro/empresa-exame | Filtrar/atualizar | administrador-1 |
| /g/cadastro/empresa-exame | Ver em tabela | administrador-1 |
| /g/cadastro/empresa-exame | Ver em lista | administrador-1 |
| /g/cadastro/empresa-exame | Filtrar por Status | administrador-1 |
| /g/cadastro/empresa-temporaria | Abrir tela | administrador-2 |
| /g/cadastro/empresa-temporaria | Filtrar/atualizar | administrador-2 |
| /g/cadastro/empresa-temporaria | Ver em tabela | administrador-2 |
| /g/cadastro/empresa-temporaria | Ver em lista | administrador-2 |
| /g/cadastro/empresatreinamento | Abrir tela | administrador-3 |
| /g/cadastro/empresatreinamento | Filtrar/atualizar | administrador-3 |
| /g/cadastro/empresatreinamento | Ver em tabela | administrador-3 |
| /g/cadastro/empresatreinamento | Ver em lista | administrador-3 |
| /g/cadastro/empresatreinamento | Cadastrar (Empresa Treinamento) | administrador-3 |
| /g/cadastro/empresatreinamento | Localizar o cadastrado na listagem | administrador-3 |
| /g/cadastro/empresatreinamento | Ativar/inativar | administrador-3 |
| /g/cadastro/empresatreinamento | Editar e salvar | administrador-3 |
| /g/cadastro/instrutor | Abrir tela | administrador-2 |
| /g/cadastro/instrutor | Filtrar/atualizar | administrador-2 |
| /g/cadastro/instrutor | Ver em tabela | administrador-2 |
| /g/cadastro/instrutor | Ver em lista | administrador-2 |
| /g/cadastro/instrutor | Cadastrar (Instrutor) | administrador-2 |
| /g/cadastro/instrutor | Localizar o cadastrado na listagem | administrador-2 |
| /g/cadastro/instrutor | Editar e salvar | administrador-2 |
| /g/cadastro/padroestreinamento | Abrir tela | administrador-3 |
| /g/cadastro/padroestreinamento | Filtrar/atualizar | administrador-3 |
| /g/cadastro/padroestreinamento | Ver em tabela | administrador-3 |
| /g/cadastro/padroestreinamento | Ver em lista | administrador-3 |
| /g/cadastro/padroestreinamento | Filtrar por Status | administrador-3 |
| /g/cadastro/padroestreinamento | Cadastrar (Cadastrar) | administrador-3 |
| /g/cadastro/padroestreinamento | Localizar o cadastrado na listagem | administrador-3 |
| /g/cadastro/padroestreinamento | Editar e salvar | administrador-3 |
| /g/cadastro/projetos | Abrir tela | administrador-3 |
| /g/cadastro/projetos | Filtrar/atualizar | administrador-3 |
| /g/cadastro/projetos | Filtrar por Disponibilidade | administrador-3 |
| /g/cadastro/projetos | Filtrar por Vagas abertas | administrador-3 |
| /g/cadastro/projetos | Cadastrar (Cadastrar Projeto) | administrador-3 |
| /g/cadastro/projetos | Localizar o cadastrado na listagem | administrador-3 |
| /g/cadastro/projetos | Editar e salvar | administrador-3 |
| /g/cadastro/provas | Abrir tela | administrador-4 |
| /g/cadastro/provas | Filtrar/atualizar | administrador-4 |
| /g/cadastro/provas | Ver em tabela | administrador-4 |
| /g/cadastro/provas | Ver em lista | administrador-4 |
| /g/cadastro/tipocih | Abrir tela | administrador-1 |
| /g/cadastro/tipocih | Filtrar/atualizar | administrador-1 |
| /g/cadastro/tipocih | Cadastrar (Cadastrar Tipo CIH) | administrador-1 |
| /g/cadastro/tipocih | Localizar o cadastrado na listagem | administrador-1 |
| /g/cadastro/tipocih | Ativar/inativar | administrador-1 |
| /g/cadastro/tipocih | Editar e salvar | administrador-1 |
| /g/cadastro/treinamentoindustria | Abrir tela | administrador-2 |
| /g/cadastro/treinamentoindustria | Filtrar/atualizar | administrador-2 |
| /g/cadastro/treinamentoindustria | Ver em tabela | administrador-2 |
| /g/cadastro/treinamentoindustria | Ver em lista | administrador-2 |
| /g/cadastro/treinamentoindustria | Filtrar por Status | administrador-2 |
| /g/cadastro/treinamentoindustria | Cadastrar (Treinamento Indústria) | administrador-2 |
| /g/cadastro/treinamentoindustria | Localizar o cadastrado na listagem | administrador-2 |
| /g/cadastro/treinamentoindustria | Ativar/inativar | administrador-2 |
| /g/cadastro/treinamentoindustria | Editar e salvar | administrador-2 |
| /g/cadastro/treinamentosgi | Abrir tela | administrador-3 |
| /g/cadastro/treinamentosgi | Filtrar/atualizar | administrador-3 |
| /g/cadastro/treinamentosgi | Ver em tabela | administrador-3 |
| /g/cadastro/treinamentosgi | Ver em lista | administrador-3 |
| /g/cadastro/treinamentosgi | Cadastrar (Treinamento) | administrador-3 |
| /g/cadastro/treinamentosgi | Localizar o cadastrado na listagem | administrador-3 |
| /g/cadastro/treinamentosgi | Editar e salvar | administrador-3 |
| /g/cadastro/vagas | Abrir tela | administrador-4 |
| /g/cadastro/vagas | Filtrar/atualizar | administrador-4 |
| /g/cadastro/vagas | Ver em tabela | administrador-4 |
| /g/cadastro/vagas | Ver em lista | administrador-4 |
| /g/cadastro/vagas | Filtrar por Status | administrador-4 |
| /g/cadastro/vagas | Cadastrar (Cadastrar Cargo) | administrador-4 |
| /g/cadastro/vagas | Localizar o cadastrado na listagem | administrador-4 |
| /g/cadastro/vagas | Ativar/inativar | administrador-4 |
| /g/cadastro/vagas | Editar e salvar | administrador-4 |
| /g/cadastro/vagas-abertas | Abrir tela | administrador-1 |
| /g/cadastro/vagas-abertas | Filtrar/atualizar | administrador-1 |
| /g/cadastro/vagas-abertas | Ver em tabela | administrador-1 |
| /g/cadastro/vagas-abertas | Ver em lista | administrador-1 |
| /g/cadastro/vagas-abertas | Filtrar por Ativo no site | administrador-1 |
| /g/cadastro/vagas-abertas | Filtrar por Ativo no sistema | administrador-1 |
| /g/cadastro/vagas-abertas | Filtrar por Cargo | administrador-1 |
| /g/cadastro/vagas-abertas | Filtrar por Provas vinculadas | administrador-1 |
| /g/cadastro/vagas-abertas | Filtrar por Projeto | administrador-1 |
| /g/certificado | Abrir tela | administrador-2 |
| /g/certificado | Filtrar/atualizar | administrador-2 |
| /g/certificado | Filtrar por Áreas | administrador-2 |
| /g/certificado | Filtrar por Estado | administrador-2 |
| /g/certificado | Filtrar por Tem Instrutor NR33 | administrador-2 |
| /g/certificado | Filtrar por Tem Instrutor NR35 | administrador-2 |
| /g/certificado | Filtrar por NR33 | administrador-2 |
| /g/certificado | Filtrar por NR35 | administrador-2 |
| /g/chat | Abrir tela | administrador-3 |
| /g/classificacao-plano-conta | Abrir tela | administrador-4 |
| /g/classificacao-plano-conta | Filtrar/atualizar | administrador-4 |
| /g/clouds/cadastro | Abrir tela | administrador-3 |
| /g/clouds/cadastro | Filtrar/atualizar | administrador-3 |
| /g/clouds/configuracoes | Abrir tela | administrador-4 |
| /g/clouds/configuracoes | Filtrar/atualizar | administrador-4 |
| /g/clouds/configuracoes | Cadastrar (Cadastrar) | administrador-4 |
| /g/clouds/configuracoes | Localizar o cadastrado na listagem | administrador-4 |
| /g/clouds/configuracoes | Editar e salvar | administrador-4 |
| /g/configuracoes/notificacoes | Abrir tela | administrador-1 |
| /g/configuracoes/notificacoes | Filtrar/atualizar | administrador-1 |
| /g/configuracoes/notificacoes | Ver em tabela | administrador-1 |
| /g/configuracoes/notificacoes | Ver em lista | administrador-1 |
| /g/configuracoes/notificacoes | Filtrar por Status | administrador-1 |
| /g/configuracoes/whatsapp | Abrir tela | administrador-2 |
| /g/configuracoes/whatsapp › Dados de contato | Abrir aba | administrador-2 |
| /g/configuracoes/whatsapp › Módulos | Abrir aba | administrador-2 |
| /g/configuracoes/whatsapp › Templates | Abrir aba | administrador-2 |
| /g/configuracoes/whatsapp › Usuários | Abrir aba | administrador-2 |
| /g/configuracoes/whatsapp › Usuários | Filtrar por Telefone WhatsApp | administrador-2 |
| /g/configuracoes/whatsapp › Usuários | Filtrar por Recebe movimentação | administrador-2 |
| /g/controle-exames | Filtrar por Status | administrador-4 |
| /g/controle-ponto/ajustar-jornadas | Abrir tela | administrador-2 |
| /g/controle-ponto/configuracoes | Abrir tela | administrador-3 |
| /g/controle-ponto/configuracoes › Controle de ponto | Abrir aba | administrador-3 |
| /g/controle-ponto/configuracoes › Perimetros | Abrir aba | administrador-3 |
| /g/controle-ponto/escalas | Abrir tela | administrador-1 |
| /g/controle-ponto/feriados | Abrir tela | administrador-3 |
| /g/controle-ponto/feriados | Filtrar/atualizar | administrador-3 |
| /g/controle-ponto/folha-manual | Abrir tela | administrador-4 |
| /g/controle-ponto/folha-manual | Filtrar/atualizar | administrador-4 |
| /g/controle-ponto/folha-manual | Paginar: próxima | administrador-4 |
| /g/controle-ponto/folha-manual | Paginar: anterior | administrador-4 |
| /g/controle-ponto/folha-manual | Filtrar por Por Centro de Custo | administrador-4 |
| /g/controle-ponto/folha-manual | Filtrar por Por Cargo | administrador-4 |
| /g/controle-ponto/folha-manual | Filtrar por Status | administrador-4 |
| /g/controle-ponto/folha-manual | Filtrar por Exibir | administrador-4 |
| /g/controle-ponto/folha-ponto | Abrir tela | administrador-1 |
| /g/controle-ponto/folha-ponto/relatorio-sintetico | Abrir tela | administrador-2 |
| /g/controle-ponto/folha-ponto/relatorio-sintetico | Filtrar por Mês | administrador-2 |
| /g/controle-ponto/folha-ponto/relatorio-sintetico | Filtrar por Ano | administrador-2 |
| /g/controle-ponto/folha-ponto/relatorio-sintetico | Exportar: GERAR RELATÓRIO | administrador-2 |
| /g/controle-ponto/ocorrencias_jornadas | Abrir tela | administrador-4 |
| /g/controle-ponto/ocorrencias_jornadas | Filtrar/atualizar | administrador-4 |
| /g/controle-ponto/ponto-eletronico | Abrir tela | administrador-1 |
| /g/curriculos/curriculos-selecionados | Abrir tela | administrador-3 |
| /g/curriculos/recrutamentos | Abrir tela | administrador-4 |
| /g/curriculos/recrutamentos | Ver em tabela | administrador-4 |
| /g/curriculos/recrutamentos | Ver em lista | administrador-4 |
| /g/curriculos/recrutamentos | Filtrar por Estado | administrador-4 |
| /g/curriculos/recrutamentos | Filtrar por Lido | administrador-4 |
| /g/curriculos/recrutamentos | Filtrar por PCD | administrador-4 |
| /g/curriculos/recrutamentos | Filtrar por Exibir | administrador-4 |
| /g/dashboard | Abrir tela | administrador-1 |
| /g/entrevistas/entrevista-gestor | Abrir tela | administrador-2 |
| /g/entrevistas/entrevista-gestor | Filtrar/atualizar | administrador-2 |
| /g/entrevistas/entrevista-gestor | Ver em tabela | administrador-2 |
| /g/entrevistas/entrevista-gestor | Ver em lista | administrador-2 |
| /g/entrevistas/entrevista-rh | Abrir tela | administrador-4 |
| /g/entrevistas/entrevista-rh | Filtrar/atualizar | administrador-4 |
| /g/entrevistas/entrevista-rh | Ver em tabela | administrador-4 |
| /g/entrevistas/entrevista-rh | Ver em lista | administrador-4 |
| /g/entrevistas/parecer_rh | Abrir tela | administrador-1 |
| /g/entrevistas/parecer_rh | Filtrar/atualizar | administrador-1 |
| /g/entrevistas/parecer_rh | Ver em tabela | administrador-1 |
| /g/entrevistas/parecer_rh | Ver em lista | administrador-1 |
| /g/entrevistas/parecer-entrevista-tecnica | Abrir tela | administrador-2 |
| /g/entrevistas/parecer-entrevista-tecnica | Filtrar/atualizar | administrador-2 |
| /g/entrevistas/parecer-entrevista-tecnica | Ver em tabela | administrador-2 |
| /g/entrevistas/parecer-entrevista-tecnica | Ver em lista | administrador-2 |
| /g/entrevistas/parecer-rota | Abrir tela | administrador-3 |
| /g/entrevistas/parecer-rota | Filtrar/atualizar | administrador-3 |
| /g/entrevistas/parecer-rota | Ver em tabela | administrador-3 |
| /g/entrevistas/parecer-rota | Ver em lista | administrador-3 |
| /g/entrevistas/parecer-teste-pratico | Abrir tela | administrador-4 |
| /g/entrevistas/parecer-teste-pratico | Filtrar/atualizar | administrador-4 |
| /g/entrevistas/parecer-teste-pratico | Ver em tabela | administrador-4 |
| /g/entrevistas/parecer-teste-pratico | Ver em lista | administrador-4 |
| /g/entrevistas/resultado-integrado | Abrir tela | administrador-2 |
| /g/entrevistas/resultado-integrado | Ver em tabela | administrador-2 |
| /g/entrevistas/resultado-integrado | Ver em lista | administrador-2 |
| /g/entrevistas/resultado-integrado | Filtrar por Estado | administrador-2 |
| /g/entrevistas/resultado-integrado | Filtrar por Classificação individual | administrador-2 |
| /g/entrevistas/resultado-integrado | Filtrar por Classificação RH | administrador-2 |
| /g/fluxo-caixa | Abrir tela | administrador-3 |
| /g/fluxo-caixa | Filtrar/atualizar | administrador-3 |
| /g/formas-pagamento | Abrir tela | administrador-1 |
| /g/formas-pagamento | Filtrar/atualizar | administrador-1 |
| /g/formas-pagamento | Cadastrar (Cadastrar) | administrador-1 |
| /g/formas-pagamento | Localizar o cadastrado na listagem | administrador-1 |
| /g/formas-pagamento | Alterar e salvar | administrador-1 |
| /g/formas-pagamento | Excluir | administrador-1 |
| /g/galeria | Abrir tela | administrador-3 |
| /g/galeria | Filtrar/atualizar | administrador-3 |
| /g/habilidades | Abrir tela | administrador-3 |
| /g/habilidades | Filtrar/atualizar | administrador-3 |
| /g/habilidades | Paginar: próxima | administrador-3 |
| /g/habilidades | Paginar: anterior | administrador-3 |
| /g/habilidades | Editar (só abrir) | administrador-3 |
| /g/historico | Abrir tela | administrador-4 |
| /g/historico | Paginar: próxima | administrador-4 |
| /g/historico | Paginar: anterior | administrador-4 |
| /g/historico | Ver em tabela | administrador-4 |
| /g/historico | Ver em lista | administrador-4 |
| /g/historico | Filtrar por Status | administrador-4 |
| /g/historico | Filtrar por Centro de custo | administrador-4 |
| /g/historico | Filtrar por Cargo | administrador-4 |
| /g/ocorrencia | Abrir tela | administrador-2 |
| /g/ocorrencia | Filtrar/atualizar | administrador-2 |
| /g/ocorrencia | Filtrar por Setor | administrador-2 |
| /g/ocorrencia | Filtrar por Tag | administrador-2 |
| /g/ocorrencia | Filtrar por Tipo | administrador-2 |
| /g/ocorrencia | Filtrar por Status | administrador-2 |
| /g/papeis | Abrir tela | administrador-4 |
| /g/papeis | Filtrar/atualizar | administrador-4 |
| /g/papeis | Paginar: próxima | administrador-4 |
| /g/papeis | Paginar: anterior | administrador-4 |
| /g/papeis | Cadastrar (Novo grupo) | administrador-4 |
| /g/papeis | Localizar o cadastrado na listagem | administrador-4 |
| /g/papeis | Ativar/inativar | administrador-4 |
| /g/planejamento/mobilizacao | Abrir tela | administrador-3 |
| /g/planejamento/mobilizacao | Filtrar por Projeto | administrador-3 |
| /g/planejamento/movimentacao | Abrir tela | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Abrir aba | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Ver em tabela | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Ver em lista | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Filtrar por Status | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Filtrar por Tipo contrato | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Filtrar por Centro de custo | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Filtrar por Ordenar por | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Filtrar por Por página | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Cadastrar (Solicitar) | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Localizar o cadastrado na listagem | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Aprovação Gestor e confirmar | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Visualizar | administrador-1 |
| /g/planejamento/movimentacao › Admissão | Exportar: Exportar Excel | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Abrir aba | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Ver em tabela | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Ver em lista | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Filtrar por Status | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Filtrar por Centro de custo | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Filtrar por Ordenar por | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Filtrar por Por página | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Cadastrar (Solicitar) | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Aprovação Gestor e confirmar | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Visualizar | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Exportar: Aviso Prévio (PDF) | administrador-1 |
| /g/planejamento/movimentacao › Demissão | Exportar: Exportar Excel | administrador-1 |
| /g/planejamento/movimentacao › Férias | Abrir aba | administrador-1 |
| /g/planejamento/movimentacao › Férias | Ver em tabela | administrador-1 |
| /g/planejamento/movimentacao › Férias | Ver em lista | administrador-1 |
| /g/planejamento/movimentacao › Férias | Filtrar por Período aquisitivo | administrador-1 |
| /g/planejamento/movimentacao › Férias | Filtrar por Status | administrador-1 |
| /g/planejamento/movimentacao › Férias | Filtrar por Centro de custo | administrador-1 |
| /g/planejamento/movimentacao › Férias | Filtrar por Ordenar por | administrador-1 |
| /g/planejamento/movimentacao › Férias | Filtrar por Por página | administrador-1 |
| /g/planejamento/movimentacao › Intermitente p/ Fixo | Abrir aba | administrador-1 |
| /g/planejamento/movimentacao › Intermitente p/ Fixo | Ver em tabela | administrador-1 |
| /g/planejamento/movimentacao › Intermitente p/ Fixo | Ver em lista | administrador-1 |
| /g/planejamento/movimentacao › Intermitente p/ Fixo | Filtrar por Status | administrador-1 |
| /g/planejamento/movimentacao › Intermitente p/ Fixo | Filtrar por Centro de custo | administrador-1 |
| /g/planejamento/movimentacao › Intermitente p/ Fixo | Filtrar por Ordenar por | administrador-1 |
| /g/planejamento/movimentacao › Intermitente p/ Fixo | Filtrar por Por página | administrador-1 |
| /g/planejamento/movimentacao › Mudança de Cargo | Abrir aba | administrador-1 |
| /g/planejamento/movimentacao › Mudança de Cargo | Ver em tabela | administrador-1 |
| /g/planejamento/movimentacao › Mudança de Cargo | Ver em lista | administrador-1 |
| /g/planejamento/movimentacao › Mudança de Cargo | Filtrar por Status | administrador-1 |
| /g/planejamento/movimentacao › Mudança de Cargo | Filtrar por Centro de custo | administrador-1 |
| /g/planejamento/movimentacao › Mudança de Cargo | Filtrar por Ordenar por | administrador-1 |
| /g/planejamento/movimentacao › Mudança de Cargo | Filtrar por Por página | administrador-1 |
| /g/planejamento/movimentacao › Transferência | Abrir aba | administrador-1 |
| /g/planejamento/movimentacao › Transferência | Ver em tabela | administrador-1 |
| /g/planejamento/movimentacao › Transferência | Ver em lista | administrador-1 |
| /g/planejamento/movimentacao › Transferência | Filtrar por Status | administrador-1 |
| /g/planejamento/movimentacao › Transferência | Filtrar por Centro de custo | administrador-1 |
| /g/planejamento/movimentacao › Transferência | Filtrar por Ordenar por | administrador-1 |
| /g/planejamento/movimentacao › Transferência | Filtrar por Por página | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Abrir aba | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Ver em tabela | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Ver em lista | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Filtrar por Status | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Filtrar por Centro de custo | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Filtrar por Ordenar por | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Filtrar por Por página | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Cadastrar (Solicitar) | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Aprovação Gestor e confirmar | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Visualizar | administrador-1 |
| /g/planejamento/movimentacao › Valor Extra | Exportar: Exportar Excel | administrador-1 |
| /g/planejamento/requisicao-vaga | Abrir tela | administrador-3 |
| /g/planejamento/requisicao-vaga | Ver em tabela | administrador-3 |
| /g/planejamento/requisicao-vaga | Ver em lista | administrador-3 |
| /g/planejamento/requisicao-vaga | Filtrar por Status | administrador-3 |
| /g/planejamento/requisicao-vaga | Filtrar por Ordenar por | administrador-3 |
| /g/planejamento/requisicao-vaga/configurar-campos | Abrir tela | administrador-1 |
| /g/planejamento/requisicao-vaga/configurar-campos | Filtrar/atualizar | administrador-1 |
| /g/planejamento/requisicao-vaga/configurar-campos | Cadastrar (Novo campo) | administrador-1 |
| /g/plano-conta | Abrir tela | administrador-2 |
| /g/plano-conta | Filtrar/atualizar | administrador-2 |
| /g/portaria | Abrir tela | administrador-3 |
| /g/portaria | Filtrar/atualizar | administrador-3 |
| /g/portaria | Filtrar por Estado | administrador-3 |
| /g/portaria | Filtrar por PCD | administrador-3 |
| /g/portaria | Filtrar por Exibir | administrador-3 |
| /g/posadmissao | Abrir tela | administrador-4 |
| /g/posadmissao | Filtrar/atualizar | administrador-4 |
| /g/posadmissao | Paginar: próxima | administrador-4 |
| /g/posadmissao | Paginar: anterior | administrador-4 |
| /g/posadmissao | Ver em tabela | administrador-4 |
| /g/posadmissao | Ver em lista | administrador-4 |
| /g/preadmissao | Abrir tela | administrador-1 |
| /g/preadmissao | Filtrar/atualizar | administrador-1 |
| /g/preadmissao | Ver em tabela | administrador-1 |
| /g/preadmissao | Ver em lista | administrador-1 |
| /g/preadmissao | Filtrar por Estado | administrador-1 |
| /g/preadmissao | Filtrar por Situação do colaborador | administrador-1 |
| /g/preadmissao | Filtrar por Documentos | administrador-1 |
| /g/preadmissao | Filtrar por Exibir | administrador-1 |
| /g/relatorios/aniversariantes | Abrir tela | administrador-2 |
| /g/relatorios/aniversariantes | Filtrar por Aniversariantes do mês | administrador-2 |
| /g/relatorios/aniversariantes | Exportar: Exportar PDF | administrador-2 |
| /g/relatorios/aniversariantes | Exportar: Exportar Excel | administrador-2 |
| /g/relatorios/avaliacao-de-experiencia | Abrir tela | administrador-3 |
| /g/relatorios/avaliacao-de-experiencia | Filtrar por Status | administrador-3 |
| /g/relatorios/avaliacao-de-experiencia | Filtrar por Centro de custo | administrador-3 |
| /g/relatorios/avaliacao-de-experiencia | Filtrar por Gestor | administrador-3 |
| /g/relatorios/avaliacao-de-experiencia | Filtrar por Avaliações | administrador-3 |
| /g/relatorios/avaliacao-de-experiencia | Filtrar por Cargo | administrador-3 |
| /g/relatorios/avaliacao-de-experiencia | Exportar: Exportar Excel | administrador-3 |
| /g/relatorios/centrodecusto | Abrir tela | administrador-2 |
| /g/relatorios/centrodecusto › Gráficos | Abrir aba | administrador-2 |
| /g/relatorios/centrodecusto › Gráficos | Filtrar por Centros de custo | administrador-2 |
| /g/relatorios/centrodecusto › Gráficos | Exportar: Exportar PDF | administrador-2 |
| /g/relatorios/centrodecusto › Gráficos | Exportar: Exportar Excel | administrador-2 |
| /g/relatorios/centrodecusto › Lista | Abrir aba | administrador-2 |
| /g/relatorios/centrodecusto › Lista | Filtrar por Centros de custo | administrador-2 |
| /g/relatorios/centrodecusto › Lista | Exportar: Exportar PDF | administrador-2 |
| /g/relatorios/centrodecusto › Lista | Exportar: Exportar Excel | administrador-2 |
| /g/relatorios/controleusuarios | Abrir tela | administrador-3 |
| /g/relatorios/controleusuarios | Filtrar por Tipo de busca | administrador-3 |
| /g/relatorios/efetivo | Abrir tela | administrador-4 |
| /g/relatorios/efetivo › Gráficos | Abrir aba | administrador-4 |
| /g/relatorios/efetivo › Gráficos | Filtrar por Centro de custo | administrador-4 |
| /g/relatorios/efetivo › Gráficos | Filtrar por Tipo de admissão | administrador-4 |
| /g/relatorios/efetivo › Gráficos | Exportar: Exportar Excel | administrador-4 |
| /g/relatorios/efetivo › Lista | Abrir aba | administrador-4 |
| /g/relatorios/efetivo › Lista | Filtrar por Centro de custo | administrador-4 |
| /g/relatorios/efetivo › Lista | Filtrar por Tipo de admissão | administrador-4 |
| /g/relatorios/efetivo › Lista | Exportar: Exportar Excel | administrador-4 |
| /g/relatorios/ferias | Abrir tela | administrador-1 |
| /g/relatorios/ferias | Filtrar por Filtrar por | administrador-1 |
| /g/relatorios/ferias | Filtrar por Por status | administrador-1 |
| /g/relatorios/ferias | Filtrar por Centros de custo | administrador-1 |
| /g/relatorios/medidasadministrativas | Abrir tela | administrador-2 |
| /g/relatorios/medidasadministrativas | Filtrar por Status | administrador-2 |
| /g/relatorios/medidasadministrativas | Filtrar por Tipo | administrador-2 |
| /g/relatorios/medidasadministrativas | Filtrar por Causa | administrador-2 |
| /g/relatorios/medidasadministrativas | Filtrar por Centros de custo | administrador-2 |
| /g/relatorios/vencimento-ferias | Abrir tela | administrador-2 |
| /g/relatorios/vencimento-ferias | Filtrar por Cargo | administrador-2 |
| /g/relatorios/vencimento-ferias | Filtrar por Situação | administrador-2 |
| /g/relatorios/vencimento-ferias | Filtrar por Período | administrador-2 |
| /g/relatorios/vencimento-ferias | Filtrar por Centro de custo | administrador-2 |
| /g/relatorios/vencimento-treinamento | Abrir tela | administrador-3 |
| /g/relatorios/vencimento-treinamento | Filtrar por Centro de custo | administrador-3 |
| /g/relatorios/vencimento-treinamento | Filtrar por Padrão | administrador-3 |
| /g/relatorios/vencimentoasos | Abrir tela | administrador-4 |
| /g/relatorios/vencimentoasos › Gráficos | Abrir aba | administrador-4 |
| /g/relatorios/vencimentoasos › Gráficos | Filtrar por Centro de custo | administrador-4 |
| /g/relatorios/vencimentoasos › Gráficos | Filtrar por Tipo de exame | administrador-4 |
| /g/relatorios/vencimentoasos › Gráficos | Filtrar por Vencido | administrador-4 |
| /g/relatorios/vencimentoasos › Lista | Abrir aba | administrador-4 |
| /g/relatorios/vencimentoasos › Lista | Filtrar por Centro de custo | administrador-4 |
| /g/relatorios/vencimentoasos › Lista | Filtrar por Tipo de exame | administrador-4 |
| /g/relatorios/vencimentoasos › Lista | Filtrar por Vencido | administrador-4 |
| /g/testemunhal | Abrir tela | administrador-1 |
| /g/testemunhal | Filtrar/atualizar | administrador-1 |
| /g/testemunhal | Filtrar por campo 1 | administrador-1 |
| /g/treinamento | Abrir tela | administrador-2 |
| /g/treinamento | Filtrar por Treinados | administrador-2 |
| /g/treinamento | Filtrar por Centro de custo | administrador-2 |
| /g/treinamento | Filtrar por Situação | administrador-2 |
| /g/treinamento | Filtrar por Treinamentos específicos | administrador-2 |
| /g/treinamento/import | Abrir tela | administrador-3 |
| /g/treinamento/import › Importação | Abrir aba | administrador-3 |
| /g/treinamento/import › Importação | Exportar: Baixar modelo Excel | administrador-3 |
| /g/treinamento/import › Importação | Exportar: Baixando… | administrador-3 |
| /g/treinamento/import › Importados | Abrir aba | administrador-3 |
| /g/treinamento/import › Importados | Filtrar/atualizar | administrador-3 |
| /g/usuarios | Abrir tela | administrador-3 |
| /g/usuarios | Filtrar/atualizar | administrador-3 |
| /g/usuarios | Paginar: próxima | administrador-3 |
| /g/usuarios | Paginar: anterior | administrador-3 |
| /g/usuarios | Filtrar por Grupo: | administrador-3 |
| /g/usuarios | Filtrar por Tipo: | administrador-3 |
| /g/usuarios | Filtrar por Status: | administrador-3 |
| /g/usuarios | Editar (só abrir) | administrador-3 |
| /g/weekly-report | Abrir tela | administrador-1 |
