<?php

/*
| Permissão exigida por ações que não têm `can:` na rota nem checagem no controller.
| Basta uma das permissões da lista (as mesmas que liberam a tela que chama a ação).
| Lido por App\Http\Middleware\ExigirPermissaoDaAcao.
*/

return [
    // Requisição de vaga: a lista de campos serve a tela de vagas e a de configuração
    'App\\Http\\Controllers\\RequisicaoVagaCustomCampoController@index' => ['planejamento_requisicao_vaga', 'cadastro_customizacoes_requisicao_vaga'],

    // Admissão: busca por CPF
    'App\\Http\\Controllers\\AdmissaoController@buscaCPF' => ['admissao_processo'],

    // Admissão: exportação
    'App\\Http\\Controllers\\AdmissaoController@export' => ['admissao_processo', 'admissao_pos_admissao'],

    // Anexos de instrutor
    'App\\Http\\Controllers\\InstrutorController@uploadAnexos' => ['cadastro_instrutor'],

    // Anexos de ocorrência
    'App\\Http\\Controllers\\OcorrenciaController@uploadAnexos' => ['ocorrencia'],

    // CIH
    'App\\Http\\Controllers\\CihController@atualizar' => ['admissao_cih'],
    'App\\Http\\Controllers\\CihController@export' => ['admissao_cih'],
    'App\\Http\\Controllers\\CihController@relatorioPdf' => ['admissao_cih'],

    // CIH: anexos
    'App\\Http\\Controllers\\CihController@uploadAnexos' => ['admissao_cih', 'admissao_historico'],

    // Carteiras de treinamento
    'App\\Http\\Controllers\\TreinamentoController@atualizar' => ['treinamento_carteira-etiquetas'],
    'App\\Http\\Controllers\\TreinamentoController@enviarCarteiraEmail' => ['treinamento_carteira-etiquetas'],
    'App\\Http\\Controllers\\TreinamentoController@export' => ['treinamento_carteira-etiquetas'],
    'App\\Http\\Controllers\\TreinamentoController@treinamentoProximoVencimento' => ['treinamento_carteira-etiquetas'],
    'App\\Http\\Controllers\\TreinamentoController@uploadAnexos' => ['treinamento_carteira-etiquetas'],

    // Carteiras de treinamento (PDF)
    'App\\Http\\Controllers\\TreinamentoController@carteiraPdf' => ['treinamento_carteira-etiquetas', 'treinamento_certificado'],

    // Certificado
    'App\\Http\\Controllers\\CertificadoController@certificadoPdf' => ['treinamento_certificado'],

    // Cloud
    'App\\Http\\Controllers\\CloudMultipartUploadController@abortar' => ['cloud'],
    'App\\Http\\Controllers\\CloudMultipartUploadController@assinarParte' => ['cloud'],
    'App\\Http\\Controllers\\CloudMultipartUploadController@completar' => ['cloud'],
    'App\\Http\\Controllers\\CloudMultipartUploadController@iniciar' => ['cloud'],
    'App\\Http\\Controllers\\CloudMultipartUploadController@receberParte' => ['cloud'],
    'App\\Http\\Controllers\\ItensCloudController@enviarAprovacao' => ['cloud'],
    'App\\Http\\Controllers\\ItensCloudController@enviarRevisao' => ['cloud'],
    'App\\Http\\Controllers\\ItensCloudController@moverVarios' => ['cloud'],

    // Controle de exames
    'App\\Http\\Controllers\\ControleExameController@atualizar' => ['admissao_controle_exames', 'acesso_clinica'],
    'App\\Http\\Controllers\\ControleExameController@carregaResposta' => ['admissao_controle_exames', 'acesso_clinica'],
    'App\\Http\\Controllers\\ControleExameController@getResultado' => ['admissao_controle_exames', 'acesso_clinica'],
    'App\\Http\\Controllers\\ControleExameController@index' => ['admissao_controle_exames', 'acesso_clinica'],
    'App\\Http\\Controllers\\ControleExameController@salvaResultado' => ['admissao_controle_exames', 'acesso_clinica'],
    'App\\Http\\Controllers\\ControleExameController@salvaUpdate' => ['admissao_controle_exames', 'acesso_clinica'],
    'App\\Http\\Controllers\\ControleExameController@updateResultado' => ['admissao_controle_exames', 'acesso_clinica'],
    'App\\Http\\Controllers\\ControleExameController@uploadAnexos' => ['admissao_controle_exames', 'acesso_clinica'],

    // Currículos selecionados
    'App\\Http\\Controllers\\CurriculosSelecionadosController@atualizar' => ['curriculos_selecionados'],
    'App\\Http\\Controllers\\CurriculosSelecionadosController@getCurriculo' => ['curriculos_selecionados'],
    'App\\Http\\Controllers\\CurriculosSelecionadosController@index' => ['curriculos_selecionados'],
    'App\\Http\\Controllers\\CurriculosSelecionadosController@modificaStatus' => ['curriculos_selecionados'],

    // Ficha do cliente
    'App\\Http\\Controllers\\ClientesController@getFichaPdf' => ['administracao_clientes'],

    // Fluxo de caixa
    'App\\Http\\Controllers\\FluxoCaixaController@buscaNomePlanoConta' => ['financeiro_fluxo-caixa'],

    // Histórico: afastamento
    'App\\Http\\Controllers\\AfastamentoController@anexoDelete' => ['admissao_historico_aba_afastamento'],
    'App\\Http\\Controllers\\AfastamentoController@anexoShow' => ['admissao_historico_aba_afastamento'],
    'App\\Http\\Controllers\\AfastamentoController@download' => ['admissao_historico_aba_afastamento'],
    'App\\Http\\Controllers\\AfastamentoController@uploadAnexos' => ['admissao_historico_aba_afastamento'],
    'App\\Http\\Controllers\\AfastamentoFeedbackController@afastamentoPDF' => ['admissao_historico_aba_afastamento'],
    'App\\Http\\Controllers\\AfastamentoFeedbackController@store' => ['admissao_historico_aba_afastamento'],

    // Histórico: avaliação anual
    'App\\Http\\Controllers\\AvaliacaoAnualFeedbackController@avaliacaoAnualPDF' => ['admissao_historico_aba_avaliacao_anual'],
    'App\\Http\\Controllers\\AvaliacaoAnualFeedbackController@show' => ['admissao_historico_aba_avaliacao_anual'],
    'App\\Http\\Controllers\\AvaliacaoAnualFeedbackController@store' => ['admissao_historico_aba_avaliacao_anual'],

    // Histórico: férias
    'App\\Http\\Controllers\\FeriasFeedbackController@feriasPDF' => ['admissao_historico_aba_ferias'],
    'App\\Http\\Controllers\\FeriasFeedbackController@show' => ['admissao_historico_aba_ferias'],
    'App\\Http\\Controllers\\FeriasFeedbackController@store' => ['admissao_historico_aba_ferias'],

    // Histórico: promoção
    'App\\Http\\Controllers\\PromocaoFeedbackController@atualizar' => ['admissao_historico_aba_promocao'],
    'App\\Http\\Controllers\\PromocaoFeedbackController@store' => ['admissao_historico_aba_promocao'],

    // Intermitente
    'App\\Http\\Controllers\\IntermitenteController@atualizar' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@editProrrogacao' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@export' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@anexoDelete' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@anexoShow' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@ativaDesativa' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@download' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@editarTipo' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@encerrarConvocacao' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@storeProrrogacao' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@storeTipo' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@treinamentosColaborador' => ['admissao_intermitente'],
    'App\\Http\\Controllers\\IntermitenteController@uploadAnexos' => ['admissao_intermitente'],

    // Movimentação: admissoes-prevista
    'App\\Http\\Controllers\\AdmissoesPrevistaController@index' => ['planejamento_movimentacao_exibir_aba_admissao'],
    'App\\Http\\Controllers\\AdmissoesPrevistaController@store' => ['planejamento_movimentacao_exibir_aba_admissao'],

    // Movimentação: anexos
    'App\\Http\\Controllers\\PlanejamentoMovimentacaoController@uploadAnexos' => ['planejamento_movimentacao_exibir_aba_admissao', 'planejamento_movimentacao_exibir_aba_demissao', 'planejamento_movimentacao_exibir_aba_ferias', 'planejamento_movimentacao_exibir_aba_lideranca_de_pessoal_valor_extra', 'planejamento_movimentacao_exibir_aba_mudanca_cargo', 'planejamento_movimentacao_exibir_aba_mudanca_de_intermitente_para_fixo', 'planejamento_movimentacao_exibir_aba_transferencia'],

    // Movimentação: demissao-prevista
    'App\\Http\\Controllers\\DemissaoPrevistaController@index' => ['planejamento_movimentacao_exibir_aba_demissao'],
    'App\\Http\\Controllers\\DemissaoPrevistaController@store' => ['planejamento_movimentacao_exibir_aba_demissao'],

    // Movimentação: ferias-prevista
    'App\\Http\\Controllers\\FeriasPrevistaController@index' => ['planejamento_movimentacao_exibir_aba_ferias'],
    'App\\Http\\Controllers\\FeriasPrevistaController@store' => ['planejamento_movimentacao_exibir_aba_ferias'],

    // Movimentação: intermitente-fixo-prevista
    'App\\Http\\Controllers\\IntermitenteFixoPrevistaController@index' => ['planejamento_movimentacao_exibir_aba_mudanca_de_intermitente_para_fixo'],
    'App\\Http\\Controllers\\IntermitenteFixoPrevistaController@store' => ['planejamento_movimentacao_exibir_aba_mudanca_de_intermitente_para_fixo'],

    // Movimentação: mudanca-cargo
    'App\\Http\\Controllers\\MudancaCargoController@index' => ['planejamento_movimentacao_exibir_aba_mudanca_cargo'],
    'App\\Http\\Controllers\\MudancaCargoController@store' => ['planejamento_movimentacao_exibir_aba_mudanca_cargo'],

    // Movimentação: transferencia-prevista
    'App\\Http\\Controllers\\TransferenciaPrevistaController@index' => ['planejamento_movimentacao_exibir_aba_transferencia'],
    'App\\Http\\Controllers\\TransferenciaPrevistaController@store' => ['planejamento_movimentacao_exibir_aba_transferencia'],

    // Movimentação: valor-extra-prevista
    'App\\Http\\Controllers\\ValorExtraPrevistaController@index' => ['planejamento_movimentacao_exibir_aba_lideranca_de_pessoal_valor_extra'],
    'App\\Http\\Controllers\\ValorExtraPrevistaController@store' => ['planejamento_movimentacao_exibir_aba_lideranca_de_pessoal_valor_extra'],

    // Portaria
    'App\\Http\\Controllers\\PortariaController@atualizar' => ['treinamento_portaria'],
    'App\\Http\\Controllers\\PortariaController@export' => ['treinamento_portaria'],

    // Provas
    'App\\Http\\Controllers\\SimuladoController@ativaDesativa' => ['cadastro_provas'],
    'App\\Http\\Controllers\\SimuladoController@atualizar' => ['cadastro_provas'],
    'App\\Http\\Controllers\\SimuladoController@edit' => ['cadastro_provas'],
    'App\\Http\\Controllers\\SimuladoController@index' => ['cadastro_provas'],
    'App\\Http\\Controllers\\SimuladoController@store' => ['cadastro_provas'],
    'App\\Http\\Controllers\\SimuladoController@update' => ['cadastro_provas'],

    // Pré-admissão
    'App\\Http\\Controllers\\PreAdmissaoController@atualizar' => ['admissao_pre_admissao'],
    'App\\Http\\Controllers\\PreAdmissaoController@edit' => ['admissao_pre_admissao'],
    'App\\Http\\Controllers\\PreAdmissaoController@enviarEmail' => ['admissao_pre_admissao'],
    'App\\Http\\Controllers\\PreAdmissaoController@finalizarEncaminhar' => ['admissao_pre_admissao'],
    'App\\Http\\Controllers\\PreAdmissaoController@index' => ['admissao_pre_admissao'],
    'App\\Http\\Controllers\\PreAdmissaoController@show' => ['admissao_pre_admissao'],
    'App\\Http\\Controllers\\PreAdmissaoController@showFinalizar' => ['admissao_pre_admissao'],

    // Tipos de CIH
    'App\\Http\\Controllers\\CihController@ativaDesativa' => ['cadastro_tipos_cih'],
    'App\\Http\\Controllers\\CihController@tipoCihAtualizar' => ['cadastro_tipos_cih'],
    'App\\Http\\Controllers\\CihController@tipoCihEdit' => ['cadastro_tipos_cih'],
    'App\\Http\\Controllers\\CihController@tipoCihIndex' => ['cadastro_tipos_cih'],
    'App\\Http\\Controllers\\CihController@tipoCihStore' => ['cadastro_tipos_cih'],
    'App\\Http\\Controllers\\CihController@tipoCihUpdate' => ['cadastro_tipos_cih'],
];
