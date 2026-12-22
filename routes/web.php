<?php

use App\Http\Controllers\AdmissaoController;
use App\Http\Controllers\AdmissoesPrevistaController;
use App\Http\Controllers\AfastamentoController;
use App\Http\Controllers\AfastamentoFeedbackController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AjudaController;
use App\Http\Controllers\AjusteJornadaController;
use App\Http\Controllers\AlterarSenhaController;
use App\Http\Controllers\AniversarianteMensagemController;
use App\Http\Controllers\AniversariantesController;
use App\Http\Controllers\AprovacaoExtraConfigController;
use App\Http\Controllers\AreaEtiquetasController;
use App\Http\Controllers\AssinaturaPublicaController;
use App\Http\Controllers\AssistenteManualController;
use App\Http\Controllers\AtaReuniaoController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\AutoCompletesController;
use App\Http\Controllers\AvaliacaoAnualFeedbackController;
use App\Http\Controllers\AvaliacaoController;
use App\Http\Controllers\AvaliacaoPublicaController;
use App\Http\Controllers\AvaliacaoTipoController;
use App\Http\Controllers\AvaliacaoTopicoController;
use App\Http\Controllers\AvaliadorController;
use App\Http\Controllers\AvaliadorTipoController;
use App\Http\Controllers\BeneficioController;
use App\Http\Controllers\BpChamadosController;
use App\Http\Controllers\BpChamadosWidgetTokenController;
use App\Http\Controllers\CartaOfertaController;
use App\Http\Controllers\CartaOfertaGerencialController;
use App\Http\Controllers\CartaOfertaTemplateController;
use App\Http\Controllers\CarteiraAssinaturaController;
use App\Http\Controllers\CarteiraTreinamentoController;
use App\Http\Controllers\CategoriaPlanoContaController;
use App\Http\Controllers\CentroCustoController;
use App\Http\Controllers\CertificadoController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChecklistsTarefaController;
use App\Http\Controllers\ChecklistsTarefaItemController;
use App\Http\Controllers\CihController;
use App\Http\Controllers\ClienteLogoSiteController;
use App\Http\Controllers\ClientesController;
use App\Http\Controllers\Clinica\ControleExamesController;
use App\Http\Controllers\CloudConfiguracaoController;
use App\Http\Controllers\CloudController;
use App\Http\Controllers\CloudMultipartUploadController;
use App\Http\Controllers\ControleExameController;
use App\Http\Controllers\ControleUsuariosController;
use App\Http\Controllers\CurriculosSelecionadosController;
use App\Http\Controllers\DemissaoPrevistaController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\DocumentoAssinaturaController;
use App\Http\Controllers\DocumentoPreadmissaoController;
use App\Http\Controllers\DocumentosLegaisContratoController;
use App\Http\Controllers\DocumentosLegaisEmpresaController;
use App\Http\Controllers\DocumentosLegaisSsmaController;
use App\Http\Controllers\DocumentosPreAdmissaoController;
use App\Http\Controllers\DossieController;
use App\Http\Controllers\DossieTipoController;
use App\Http\Controllers\EmpresaConfigController;
use App\Http\Controllers\EmpresaEscalaController;
use App\Http\Controllers\EmpresaExameController;
use App\Http\Controllers\EmpresaExameTipoPeriodicidadeController;
use App\Http\Controllers\EmpresaTemporariaController;
use App\Http\Controllers\EmpresaTreinamentoController;
use App\Http\Controllers\EntrevistaGestorController;
use App\Http\Controllers\EntrevistaRhClienteController;
use App\Http\Controllers\EtapasController;
use App\Http\Controllers\EtiquetaBloqueioController;
use App\Http\Controllers\FeedbackHistoricoController;
use App\Http\Controllers\FeriadoController;
use App\Http\Controllers\FeriasFeedbackController;
use App\Http\Controllers\FeriasPrevistaController;
use App\Http\Controllers\FilialController;
use App\Http\Controllers\FluxoCaixaController;
use App\Http\Controllers\FolhaDePontoController;
use App\Http\Controllers\FolhaManualController;
use App\Http\Controllers\FormaContratoDocumentoLegalController;
use App\Http\Controllers\FormaPagamentoController;
use App\Http\Controllers\FormularioController;
use App\Http\Controllers\FornecedorController;
use App\Http\Controllers\GaleriaController;
use App\Http\Controllers\GestorAprovacaoConfigController;
use App\Http\Controllers\HabilidadesController;
use App\Http\Controllers\HistoricoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstrutorController;
use App\Http\Controllers\IntermitenteController;
use App\Http\Controllers\IntermitenteFixoPrevistaController;
use App\Http\Controllers\ItensCloudController;
use App\Http\Controllers\ListaTarefaController;
use App\Http\Controllers\LogsHistoricoController;
use App\Http\Controllers\MedidasAdministrativasController;
use App\Http\Controllers\MensagemChatController;
use App\Http\Controllers\MetasFeedbackController;
use App\Http\Controllers\MobilizacaoController;
use App\Http\Controllers\MovimentacaoController;
use App\Http\Controllers\MudancaCargoController;
use App\Http\Controllers\NotificacaoConfigController;
use App\Http\Controllers\NotificacoesController;
use App\Http\Controllers\NpsController;
use App\Http\Controllers\OcorrenciaController;
use App\Http\Controllers\OcorrenciaJornadaController;
use App\Http\Controllers\PadraoTreinamentoController;
use App\Http\Controllers\PapeisController;
use App\Http\Controllers\ParecerEntrevistaTecnicaController;
use App\Http\Controllers\ParecerRhController;
use App\Http\Controllers\ParecerRotaController;
use App\Http\Controllers\ParecerTestePraticoController;
use App\Http\Controllers\PcmsoController;
use App\Http\Controllers\PerimetroController;
use App\Http\Controllers\PesquisaClimaController;
use App\Http\Controllers\PlanejamentoDiarioController;
use App\Http\Controllers\PlanejamentoMovimentacaoController;
use App\Http\Controllers\PlanoContaController;
use App\Http\Controllers\PontoEletronicoController;
use App\Http\Controllers\PortalVagasBffController;
use App\Http\Controllers\PortariaController;
use App\Http\Controllers\PosAdmissaoController;
use App\Http\Controllers\PreAdmissaoController;
use App\Http\Controllers\ProjetoController;
use App\Http\Controllers\PromocaoFeedbackController;
use App\Http\Controllers\PublicoController;
use App\Http\Controllers\QuadroController;
use App\Http\Controllers\QuadroMembroController;
use App\Http\Controllers\RecrutamentoController;
use App\Http\Controllers\Relatorios\AvaliacaoNoventaDiasController;
use App\Http\Controllers\Relatorios\CentroDeCustoController;
use App\Http\Controllers\Relatorios\EfetivoController;
use App\Http\Controllers\Relatorios\FeriasController;
use App\Http\Controllers\Relatorios\VencimentoAsosController;
use App\Http\Controllers\RequisicaoVagaController;
use App\Http\Controllers\RequisicaoVagaCustomCampoController;
use App\Http\Controllers\ResultadoIntegradoController;
use App\Http\Controllers\ServicoDocumentoLegalController;
use App\Http\Controllers\SimuladoCandidatoController;
use App\Http\Controllers\SimuladoController;
use App\Http\Controllers\StorageS3Controller;
use App\Http\Controllers\TarefasComentarioController;
use App\Http\Controllers\TarefasController;
use App\Http\Controllers\TestemunhalController;
use App\Http\Controllers\TipoDocumentoLegalController;
use App\Http\Controllers\TransferenciaPrevistaController;
use App\Http\Controllers\Treinamento\ImportacaoTreinamentoController;
use App\Http\Controllers\TreinamentoController;
use App\Http\Controllers\TreinamentoEventoController;
use App\Http\Controllers\TreinamentoIndustriaController;
use App\Http\Controllers\TreinamentoSgiController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VagaController;
use App\Http\Controllers\VagasAbertasController;
use App\Http\Controllers\ValorExtraPrevistaController;
use App\Http\Controllers\VerificacaoAssinaturaController;
use App\Http\Controllers\WhatsappConfigController;
use App\Models\Municipio;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'Service is running',
        'timestamp' => now()->toIso8601String(),
    ]);
})->name('health');

/**
 * Login local-only para smoke multi-tenant (Playwright / Cursor Browser).
 * Bloqueado fora de APP_ENV=local + APP_DEBUG=true.
 */
Route::get('/__local/smoke-login/{userId}', function (int $userId) {
    abort_unless(app()->environment('local') && (bool) config('app.debug'), 404);

    $user = User::withoutGlobalScopes()->find($userId);
    abort_if(! $user || ! $user->ativo, 404);

    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    auth()->loginUsingId($user->id);
    request()->session()->regenerate();

    // Evita modal de termos bloquear smoke HTTP.
    if (! $user->termos) {
        $user->forceFill(['termos' => true])->saveQuietly();
    }

    return redirect('/g/dashboard');
})->whereNumber('userId')->name('local.smoke-login');

Route::get('/verificacao-assinatura', [VerificacaoAssinaturaController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('verificacao-assinatura');

Route::view('/erro/muitas-tentativas', 'errors.429')->name('erro.429');

Route::get('/recupera-senha/{token}', [UserController::class, 'recuperaSenha'])
    ->middleware('throttle:recupera-senha')
    ->name('recuperaSenhanew');
Route::post('/envia-recupera-senha', [UserController::class, 'recuperaSenhaPost'])
    ->middleware('throttle:recupera-senha')
    ->name('recuperaSenhaPost');

// Route::get('testezap', function () {
//
// //    $zap = new \App\Services\Dynamus\ZapDynamusService();
// //    $zap->sendMessage('5598985071828', 'Teste de mensagem');
// //
// //    dd();
//    $zap = new \App\Classes\ZapNotificacao();
//    $response = $zap->enviar([
//        'telefone' => '5598999023762',
//        'mensagem' => "👏🏽👏🏽Parabéns, *JJ*. Você foi *selecionado(a)*! Para a vaga *AJUDANTE DE PRODUCAO - Barcarena/PA* fique atento as próximas etapas do processo!\n\n
// 📆 Data da entrevista: 26/12/2024 às 00:00
// 📍Local da entrevista: MONTISOL
//
// Sucesso e esperamos vê-lo em breve.
//
// *☺️ Um forte abraço da equipe MONTISOL CONSTRUÇÃO E MANUTENÇÃO LTDA*
//
// _Esta mensagem foi enviada automaticamente pela plataforma *MyBP*, por favor não responda.",
//        'enviado_id' => 1,
//        'anexo' => [
//            'arquivo' => 'https://www.google.com.br/images/branding/googlelogo/1x/googlelogo_color_272x92dp.png',
//            'tipo' => \App\Classes\ZapNotificacao::TIPO_IMAGEM
//        ]
//    ]);
// //    dd($response);
// });

Route::get('download-checklist/{empresa}', [CartaOfertaController::class, 'downloadChecklist'])
    ->name('download-checklist');

Route::redirect('/', 'g/login');

// Rotas para avaliação de experiência (requer autenticação, mas não está no menu)
Route::middleware(['auth'])->group(function () {
    Route::get('avaliacao-de-experiencia/{token}', [AvaliacaoPublicaController::class, 'mostrarFormulario'])
        ->name('avaliacao.publica.formulario');
    Route::post('avaliacao-de-experiencia/{token}', [AvaliacaoPublicaController::class, 'salvarAvaliacao'])
        ->name('avaliacao.publica.salvar');
    Route::get('avaliacao-de-experiencia/{token}/erro', [AvaliacaoPublicaController::class, 'exibirErro'])
        ->name('avaliacao.publica.erro');

    // JWT do widget BP Chamados (fora de /api/* para não colidir com {empresa_slug})
    Route::get('g/bp-chamados/widget-token', BpChamadosWidgetTokenController::class)
        ->name('bp-chamados.widget-token');
});

Route::group(['prefix' => 'publico', 'as' => 'publico.'], function () {
    Route::get('controle-exames/ficha-encaminhamento/{exame}/{token}', [ControleExameController::class, 'getFichaPdf'])->name('encaminhamento_exame_fichapdf');
    Route::post('cnpjbusca', [PublicoController::class, 'cnpjbusca'])
        ->middleware('throttle:30,1')
        ->name('cnpjbusca');
    Route::get('lista-vagas', [PublicoController::class, 'listaVagas'])->name('lista-vagas');
    Route::get('lista-areas', [PublicoController::class, 'listaAreasEtiquetas'])->name('lista-areas');
    Route::get('lista-areas/{cliente}', [PublicoController::class, 'listaAreasEtiquetasCliente'])->name('lista-areas-cliente');
    Route::post('centro-custos', [PublicoController::class, 'listaCentroCusto'])->name('lista-centro');
    Route::get('centro-custos-cnpj', [PublicoController::class, 'listaCentroCustoPorCnpj'])->name('lista-centro');

    // BFF portal de vagas (sem X-API-TOKEN no browser; empresa amarrada na rota)
    Route::middleware('throttle:api-integracao-spa')->prefix('portal-vagas/{empresa_id}')->whereNumber('empresa_id')->group(function () {
        Route::post('vaga-aberta/{vaga_aberta_id}', [PortalVagasBffController::class, 'atualizarVaga'])
            ->whereNumber('vaga_aberta_id');
        Route::post('busca-curriculo', [PortalVagasBffController::class, 'buscaCurriculo']);
        Route::post('busca-cpf', [PortalVagasBffController::class, 'buscaCpf']);
        Route::post('cadastra-curriculo', [PortalVagasBffController::class, 'cadastraCurriculo']);
    });

    // Cloud: rotas públicas removidas (arquivos sensíveis → URLs assinadas em /g/cloud/*)
});

Route::group(['prefix' => 'g'], function () {
    // Authentication Routes...
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
    Route::get('login/mfa', [LoginController::class, 'showMfaForm'])->name('login.mfa.show');
    Route::post('login/mfa', [LoginController::class, 'verificarMfa'])->name('login.mfa.verify');
    Route::post('login/mfa/reenviar', [LoginController::class, 'reenviarMfa'])->name('login.mfa.resend');
    Route::get('sair', [LoginController::class, 'logout'])->name('logout');
    // Password Reset Routes...
    Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');

    Route::post('/enviaSolicitacaoSenha', [UserController::class, 'solicitaRecuperaSenha'])
        ->middleware('throttle:recupera-senha')
        ->name('solicitaRecuperaSenha');

    // Password Change Routes (fora do middleware check.password.reset para evitar loop)
    Route::get('alterar-senha', [AlterarSenhaController::class, 'index'])->name('alterar-senha.index')->middleware('auth');
    Route::put('alterar-senha', [AlterarSenhaController::class, 'update'])->name('alterar-senha.update')->middleware('auth');
});

Route::get('carteira/{curriculo}', [TreinamentoController::class, 'carteiraIndividual'])->name('treinamento.carteira');

Route::group(['middleware' => ['auth', 'habilidades', 'check.password.reset', 'permissao.acao', 'filtros.seguros'], 'as' => 'g.', 'prefix' => 'g'], function () {

    // ROTAS DE FORMULARIO
    Route::group(['as' => 'fomulario.', 'prefix' => 'formulario'], function () {
        Route::get('/carregaResposta', [FormularioController::class, 'carregaResposta'])->name('carregaResposta');
        Route::get('/{formulario}', [FormularioController::class, 'carrega'])->name('carrega');
        Route::get('buscaFormulario/{tipo}', [FormularioController::class, 'buscaFormulario'])->name('buscaFormulario');
        //        Route::get('carregaResposta/{resposta}', [\App\Http\Controllers\FormularioController::class, 'carregaResposta'])->name('carregaResposta');

    });

    Route::get('dashboard', [HomeController::class, 'dashboard'])->name('dashboard');
    Route::post('downloads', [HomeController::class, 'downloads'])->name('downloads');
    Route::get('downloads/exportacao/{arquivo}', [HomeController::class, 'downloadArquivo'])
        ->middleware('signed')
        ->where('arquivo', '[^/]+')
        ->name('downloadArquivo');
    Route::put('concordarTermos', [HomeController::class, 'concordarTermos'])->name('concordarTermos');
    Route::get('nps/deve-exibir', [NpsController::class, 'deveExibir'])->name('nps.deve-exibir');
    Route::get('usuario/telefone/deve-atualizar', [UserController::class, 'telefoneDeveAtualizar'])->name('usuario.telefone.deve-atualizar');
    Route::put('usuario/telefone', [UserController::class, 'atualizarTelefoneUsuario'])->name('usuario.telefone.atualizar');
    Route::get('usuario/whatsapp-preferencias', [UserController::class, 'showWhatsappPreferencias'])->name('usuario.whatsapp-preferencias.show');
    Route::put('usuario/whatsapp-preferencias', [UserController::class, 'updateWhatsappPreferencias'])->name('usuario.whatsapp-preferencias.update');
    Route::post('nps', [NpsController::class, 'store'])->name('nps.store');
    Route::get('relatorios/nps', [NpsController::class, 'gerenciamento'])->name('relatorios.nps.index');
    Route::post('relatorios/nps/export', [NpsController::class, 'export'])->name('relatorios.nps.export');
    Route::get('relatorios/nps/ciclos', [NpsController::class, 'ciclos'])->name('relatorios.nps.ciclos');
    Route::post('relatorios/nps/ciclos', [NpsController::class, 'storeCiclo'])->name('relatorios.nps.ciclos.store');
    Route::post('busca-data-admissao', [FeriasPrevistaController::class, 'buscaDataAdmissao'])->name('buscaDataAdmissao');
    Route::get('busca-projetos/{projeto_id}', [ProjetoController::class, 'buscaProjeto'])->name('buscaProjeto');
    Route::get('busca-projetos', [ProjetoController::class, 'buscaTodosProjeto'])->name('buscaTodosProjeto');
    Route::get('periodos-aquisitivos', [FeriasPrevistaController::class, 'buscaPeriodosAquisitivos'])->name('buscaPeriodosAquisitivos');
    Route::get('get-pcmso', [ResultadoIntegradoController::class, 'getPcmos'])->name('getPcmos');
    Route::get('get-empresa-exames', [ResultadoIntegradoController::class, 'getEmpresaExames'])->name('getEmpresaExames');
    Route::get('get-filiais', [CentroCustoController::class, 'getFiliais'])->name('getFiliais');
    Route::post('get-filiais', [CentroCustoController::class, 'getFiliaisCentroDeCusto'])->name('getFiliaisCentroDeCusto');

    // AutoCompletes
    Route::group(['as' => 'autocompletes.', 'prefix' => 'autocomplete'], function () {
        // Auto completes
        Route::get('todas-vagas-ativas', [AutoCompletesController::class, 'vagasAtivas'])->name('vagas-ativas');
        Route::get('todas-vagas-abertas-ativas', [AutoCompletesController::class, 'vagasAbertasAtivas'])->name('vagas-abertas-ativas');
        Route::get('cargos_ativos', [AutoCompletesController::class, 'cargosAtivos'])->name('cargos-ativos');
        Route::get('todos-clientes-ativos', [AutoCompletesController::class, 'clientesAtivos'])->name('clientes-ativos');
        Route::get('todos-usuarios-ativos', [AutoCompletesController::class, 'usuariosAtivos'])->name('usuarios-ativos');
        Route::get('todos-gestores-ativos', [AutoCompletesController::class, 'gestoresAtivos'])->name('gestores-ativos');
        Route::get('todos-gestores', [AutoCompletesController::class, 'todosGestores'])->name('todos-gestores');

        Route::get('todos-municipios', [AutoCompletesController::class, 'municipiosAll'])->name('municipiosAll');
        Route::get('municipios-vagas-abertas', [AutoCompletesController::class, 'municipiosComVagasAbertas'])->name('municipiosVagasAbertas');
        Route::get('todos-estados', function () {
            return response()->json(Municipio::todosEstados(), 200);
        });
        Route::get('colaboradorCih', [AutoCompletesController::class, 'colaboradorCih'])->name('colaboradorCih');
        Route::get('colaboradorIntermitente', [AutoCompletesController::class, 'colaboradorIntermitente'])->name('colaboradorIntermitente');
        Route::get('colaboradores', [AutoCompletesController::class, 'colaboradores'])->name('colaboradores');
        Route::get('colaboradores-ferias', [AutoCompletesController::class, 'colaboradoresFerias'])->name('colaboradoresFerias');
        Route::get('cargosEmpresa', [AutoCompletesController::class, 'cargosEmpresa'])->name('cargosEmpresa');
        Route::get('cbos-ativos', [AutoCompletesController::class, 'cbosAtivos'])->name('cbosAtivos');
        Route::get('vencimentos-ativos', [AutoCompletesController::class, 'vencimentosAtivos'])->name('vencimentosAtivos');
        Route::get('buscaUsuariosAtivos', [AutoCompletesController::class, 'buscaUsuariosAtivos'])->name('buscaUsuariosAtivos');
        //        Route::get('colaboradorIntermitente/{cliente_id}', [\App\Http\Controllers\AutoCompletesController::class, 'colaboradorIntermitenteCliente'])->name('colaboradorIntermitenteCliente');

        Route::get('funcionarios', [AutoCompletesController::class, 'funcionarios'])->name('funcionarios');
        Route::get('documentos-contratos', [AutoCompletesController::class, 'documentosLegaisContrato'])->name('documentosLegaisContrato');

        Route::post('buscaAvaliadoresAtivos', [AutoCompletesController::class, 'usuariosAtivosAvaliador'])->name('usuarios-ativos-avaliador');

        //        Route::post('/treinamento/buscaCPF', 'TreinamentoEventoController@buscaCPF')->name('treinamento_sgi.buscaCPF');
    });

    Route::group(['as' => 'storage.', 'prefix' => 'storage'], function () {
        Route::post('uploadAnexos', [StorageS3Controller::class, 'uploadAnexos'])->name('s3.upload-anexos');
        Route::get('anexo/{arquivo}', [StorageS3Controller::class, 'anexoShow'])->name('s3.anexo-show');
        Route::get('anexoDownload/{arquivo}', [StorageS3Controller::class, 'download'])->name('s3.anexo-download');
        Route::delete('anexo/{arquivo}', [StorageS3Controller::class, 'anexoDelete'])->name('s3.anexo-delete');
    });

    // Administração
    Route::group(['as' => 'administracao.', 'prefix' => 'administracao'], function () {
        // Anexos
        Route::post('clientes/uploadAnexos', [ClientesController::class, 'uploadAnexos'])->name('clientes.upload-anexos')->middleware('can:administracao_clientes');
        Route::get('clientes/anexo/{arquivo}', [ClientesController::class, 'anexoShow'])->name('clientes.anexo-show')->middleware('can:administracao_clientes');
        Route::get('clientes/anexoDownload/{arquivo}', [ClientesController::class, 'logoDownload'])->name('clientes.anexo-download')->middleware('can:administracao_clientes');
        Route::delete('clientes/anexo/{arquivo}', [ClientesController::class, 'anexoDelete'])->name('clientes.anexo-delete')->middleware('can:administracao_clientes');

        // Anexos Logo
        Route::post('clientes/uploadLogo', [ClientesController::class, 'uploadLogo'])->name('clientes.upload-logo')->middleware('can:administracao_clientes');
        Route::get('clientes/logo/{arquivo}', [ClientesController::class, 'logoShow'])->name('clientes.logo-show')->middleware('can:administracao_clientes');
        Route::get('clientes/logoDownload/{arquivo}', [ClientesController::class, 'download'])->name('clientes.logo-download')->middleware('can:administracao_clientes');
        Route::delete('clientes/logo/{arquivo}', [ClientesController::class, 'logoDelete'])->name('clientes.logo-delete')->middleware('can:administracao_clientes');

        // Anexos Mascote
        Route::post('clientes/uploadMascote', [ClientesController::class, 'uploadMascote'])->name('clientes.upload-mascote')->middleware('can:administracao_clientes');
        Route::get('clientes/mascote/{arquivo}', [ClientesController::class, 'mascoteShow'])->name('clientes.mascote-show')->middleware('can:administracao_clientes');
        Route::get('clientes/mascoteDownload/{arquivo}', [ClientesController::class, 'mascoteDownload'])->name('clientes.mascote-download')->middleware('can:administracao_clientes');
        Route::delete('clientes/mascote/{arquivo}', [ClientesController::class, 'mascoteDelete'])->name('clientes.mascote-delete')->middleware('can:administracao_clientes');

        //            Route::get('clientes/export', [\App\Http\Controllers\ClientesController::class,'export'])->name('clientes.excel')->middleware('can:administracao_clientes');
        Route::get('clientes/buscar-cnpj', [ClientesController::class, 'buscaCNPJ'])->name('clientes.verifica-cnpj')->middleware('can:administracao_clientes');
        Route::get('clientes/buscar-cpf', [ClientesController::class, 'buscaCPF'])->name('clientes.verifica-cpf')->middleware('can:administracao_clientes');

        // Clientes
        Route::group(['as' => 'clientes.'], function () {
            // Anexos
            Route::post('clientes/uploadAnexos', [ClientesController::class, 'uploadAnexos'])->name('upload-anexos')->middleware('can:administracao_clientes');
            Route::get('clientes/anexo/{arquivo}', [ClientesController::class, 'anexoShow'])->name('anexo-show')->middleware('can:administracao_clientes');
            Route::get('clientes/anexoDownload/{arquivo}', [ClientesController::class, 'download'])->name('anexo-download')->middleware('can:administracao_clientes');
            Route::delete('clientes/anexo/{arquivo}', [ClientesController::class, 'anexoDelete'])->name('anexo-delete')->middleware('can:administracao_clientes');

            //            Route::get('clientes/export', [\App\Http\Controllers\ClientesController::class,'export'])->name('excel')->middleware('can:administracao_clientes');
            Route::get('clientes/buscar-cnpj', [ClientesController::class, 'buscaCNPJ'])->name('verifica-cnpj')->middleware('can:administracao_clientes');
            Route::get('clientes/buscar-cpf', [ClientesController::class, 'buscaCPF'])->name('verifica-cpf')->middleware('can:administracao_clientes');

            Route::get('clientes/{cliente}/pdf', [ClientesController::class, 'getFichaPdf'])->name('getFichapdf');
            Route::put('clientes/{cliente}/ativa-desativa', [ClientesController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:administracao_clientes');
            Route::post('clientes/atualizar', [ClientesController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_clientes');
            Route::resource('clientes', ClientesController::class)->middleware('can:administracao_clientes')->except(['create', 'show']);

            Route::group(['as' => 'filial.', 'prefix' => 'clientes'], function () {
                Route::post('filial', [FilialController::class, 'store'])->name('store');
                Route::put('filial/{filial}/ativa-desativa', [FilialController::class, 'ativaDesativa'])->name('ativaDesativa');
                Route::get('filial/{filial}/editar', [FilialController::class, 'edit'])->name('edit');
                Route::put('filial/{filial}', [FilialController::class, 'update'])->name('update');
                Route::post('filial/atualizar', [FilialController::class, 'atualizar'])->name('atualizar');
            });
        });

        Route::group(['as' => 'documentoslegais.', 'prefix' => 'documentoslegais'], function () {

            Route::group(['as' => 'contrato.'], function () {
                Route::post('contrato/uploadLogo', [DocumentosLegaisContratoController::class, 'uploadLogo'])->name('upload-logo')->middleware('can:administracao_documentos_legais');
                Route::post('contrato/uploadAnexos', [DocumentosLegaisContratoController::class, 'uploadAnexos'])->name('upload-anexos')->middleware('can:administracao_documentos_legais');
                Route::get('contrato/anexo/{arquivo}', [DocumentosLegaisContratoController::class, 'anexoShow'])->name('anexo-show')->middleware('can:administracao_documentos_legais');
                Route::delete('contrato/anexo/{arquivo}', [DocumentosLegaisContratoController::class, 'anexoDelete'])->name('anexo-delete')->middleware('can:administracao_documentos_legais');
                Route::get('contrato/buscar-cnpj', [DocumentosLegaisContratoController::class, 'buscaCNPJ'])->name('verifica-cnpj')->middleware('can:administracao_documentos_legais');
                Route::get('contrato/buscar-cpf', [DocumentosLegaisContratoController::class, 'buscaCPF'])->name('verifica-cpf')->middleware('can:administracao_documentos_legais');

                Route::get('contrato/{contrato}/pdf', [DocumentosLegaisContratoController::class, 'getContratoPdf'])->name('getContratoPdf');
                Route::post('contrato/enviar-para-assinatura', [DocumentosLegaisContratoController::class, 'enviarParaAssinatura'])->name('enviarParaAssinatura')->middleware('assinatura.digital.habilitada');
                Route::put('contrato/{contrato}/ativa-desativa', [DocumentosLegaisContratoController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:administracao_documentos_legais');
                Route::post('contrato/atualizar', [DocumentosLegaisContratoController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_documentos_legais');
                Route::resource('contrato', DocumentosLegaisContratoController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:administracao_documentos_legais');
            });

            Route::group(['as' => 'empresa.'], function () {
                Route::post('empresa/uploadAnexos', [DocumentosLegaisEmpresaController::class, 'uploadAnexos'])->name('upload-anexos')->middleware('can:administracao_documentos_legais');
                Route::get('empresa/anexo/{arquivo}', [DocumentosLegaisEmpresaController::class, 'anexoShow'])->name('anexo-show')->middleware('can:administracao_documentos_legais');
                Route::get('empresa/anexoDownload/{arquivo}', [DocumentosLegaisEmpresaController::class, 'download'])->name('anexo-download')->middleware('can:administracao_documentos_legais');
                Route::delete('empresa/anexo/{arquivo}', [DocumentosLegaisEmpresaController::class, 'anexoDelete'])->name('anexo-delete')->middleware('can:administracao_documentos_legais');

                Route::get('empresa/{documento}/pdf', [DocumentosLegaisEmpresaController::class, 'getDocumentoEmpresaPdf'])->name('getDocumentoEmpresaPdf');
                Route::put('empresa/{empresa}/ativa-desativa', [DocumentosLegaisEmpresaController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:administracao_documentos_legais');
                Route::post('empresa/atualizar', [DocumentosLegaisEmpresaController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_documentos_legais');
                Route::resource('empresa', DocumentosLegaisEmpresaController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:administracao_documentos_legais');
            });

            Route::group(['as' => 'ssma.'], function () {
                Route::post('ssma/uploadAnexos', [DocumentosLegaisSsmaController::class, 'uploadAnexos'])->name('upload-anexos')->middleware('can:administracao_documentos_legais');
                Route::get('ssma/anexo/{arquivo}', [DocumentosLegaisSsmaController::class, 'anexoShow'])->name('anexo-show')->middleware('can:administracao_documentos_legais');
                Route::get('ssma/anexoDownload/{arquivo}', [DocumentosLegaisSsmaController::class, 'download'])->name('anexo-download')->middleware('can:administracao_documentos_legais');
                Route::delete('ssma/anexo/{arquivo}', [DocumentosLegaisSsmaController::class, 'anexoDelete'])->name('anexo-delete')->middleware('can:administracao_documentos_legais');

                Route::get('ssma/{documento}/pdf', [DocumentosLegaisSsmaController::class, 'getDocumentoSsmaPdf'])->name('getDocumentoSsmaPdf');
                Route::put('ssma/{ssma}/ativa-desativa', [DocumentosLegaisSsmaController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:administracao_documentos_legais');
                Route::post('ssma/atualizar', [DocumentosLegaisSsmaController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_documentos_legais');
                Route::resource('ssma', DocumentosLegaisSsmaController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:administracao_documentos_legais');
            });

            Route::group(['as' => 'tipodocumento.'], function () {
                Route::put('tipodocumento/{tipodocumento}/ativa-desativa', [TipoDocumentoLegalController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:administracao_documentos_legais');
                Route::post('tipodocumento/atualizar', [TipoDocumentoLegalController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_documentos_legais');
                Route::resource('tipodocumento', TipoDocumentoLegalController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:administracao_documentos_legais');
            });

            Route::group(['as' => 'tiposervico.'], function () {
                Route::put('tiposervico/{tiposervico}/ativa-desativa', [ServicoDocumentoLegalController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:administracao_documentos_legais');
                Route::post('tiposervico/atualizar', [ServicoDocumentoLegalController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_documentos_legais');
                Route::resource('tiposervico', ServicoDocumentoLegalController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:administracao_documentos_legais');
            });

            Route::group(['as' => 'formacontrato.'], function () {
                Route::put('formacontrato/{formacontrato}/ativa-desativa', [FormaContratoDocumentoLegalController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:administracao_documentos_legais');
                Route::post('formacontrato/atualizar', [FormaContratoDocumentoLegalController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_documentos_legais');
                Route::resource('formacontrato', FormaContratoDocumentoLegalController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:administracao_documentos_legais');
            });
        });

        Route::group(['as' => 'carta-oferta-template.', 'prefix' => 'carta-oferta-template'], function () {
            Route::get('/', [CartaOfertaTemplateController::class, 'index'])
                ->name('index')->middleware('can:administracao_carta_oferta_template');
            Route::get('dados', [CartaOfertaTemplateController::class, 'dados'])
                ->name('dados')->middleware('can:administracao_carta_oferta_template');
            Route::get('historico', [CartaOfertaTemplateController::class, 'historico'])
                ->name('historico')->middleware('can:administracao_carta_oferta_template');
            Route::get('versao/{id}', [CartaOfertaTemplateController::class, 'versao'])
                ->name('versao')->middleware('can:administracao_carta_oferta_template');
            Route::get('padrao', [CartaOfertaTemplateController::class, 'padrao'])
                ->name('padrao')->middleware('can:administracao_carta_oferta_template');
            Route::post('salvar', [CartaOfertaTemplateController::class, 'salvar'])
                ->name('salvar')->middleware('can:administracao_carta_oferta_template');
            Route::post('preview', [CartaOfertaTemplateController::class, 'preview'])
                ->name('preview')->middleware('can:administracao_carta_oferta_template');
        });

        Route::group(['as' => 'aniversariante-mensagem.', 'prefix' => 'aniversariante-mensagem'], function () {
            Route::get('dados', [AniversarianteMensagemController::class, 'dados'])
                ->name('dados')->middleware('can:administracao_aniversariantes');
            Route::post('salvar', [AniversarianteMensagemController::class, 'salvar'])
                ->name('salvar')->middleware('can:administracao_aniversariantes');
            Route::post('preview', [AniversarianteMensagemController::class, 'preview'])
                ->name('preview')->middleware('can:administracao_aniversariantes');
        });

        // Documentos para assinatura digital (gerenciamento)
        Route::group(['as' => 'documento-assinatura.', 'prefix' => 'documento-assinatura', 'middleware' => ['assinatura.digital.habilitada']], function () {
            Route::get('/', [DocumentoAssinaturaController::class, 'indexView'])->name('index')->middleware('can:administracao_documentos_legais');
            Route::post('atualizar', [DocumentoAssinaturaController::class, 'index'])->name('atualizar');
            Route::get('config', [DocumentoAssinaturaController::class, 'config'])->name('config')->middleware('can:administracao_documentos_legais');
            Route::post('config', [DocumentoAssinaturaController::class, 'salvarConfig'])->name('config-salvar')->middleware('can:administracao_documentos_legais');
            Route::post('extrato/exportar', [DocumentoAssinaturaController::class, 'exportarExtrato'])->name('extrato-exportar')->middleware('can:administracao_documentos_legais');
            Route::post('criar-arquivo-existente', [DocumentoAssinaturaController::class, 'criarComArquivoExistente'])->name('criar-arquivo-existente')->middleware('can:administracao_documentos_legais');
            Route::get('solicitantes', [DocumentoAssinaturaController::class, 'solicitantes'])->name('solicitantes')->middleware('can:administracao_documentos_legais');
            // Anexos privados (URLs assinadas) — antes de {id}
            Route::get('anexo/{arquivo}', [DocumentoAssinaturaController::class, 'anexoShow'])
                ->name('anexo-show')
                ->middleware('signed:relative')
                ->where('arquivo', '.*');
            Route::get('anexoDownload/{arquivo}', [DocumentoAssinaturaController::class, 'anexoDownload'])
                ->name('anexo-download')
                ->middleware('signed:relative')
                ->where('arquivo', '.*');
            Route::get('{id}/evidencias', [DocumentoAssinaturaController::class, 'exportarEvidencias'])->name('evidencias')->middleware('can:administracao_documentos_legais');
            Route::get('{id}/download-assinado', [DocumentoAssinaturaController::class, 'downloadAssinado'])->name('download-assinado')->middleware('can:administracao_documentos_legais');
            Route::get('{id}', [DocumentoAssinaturaController::class, 'show'])->name('show');
            Route::post('{id}/cancelar', [DocumentoAssinaturaController::class, 'cancelar'])->name('cancelar');
            Route::post('{id}/reenviar-email', [DocumentoAssinaturaController::class, 'reenviarEmail'])->name('reenviar-email');
        });

        // Fornecedores
        Route::group(['as' => 'fornecedor.'], function () {
            // Anexos Fornecedor
            Route::post('fornecedor/uploadAnexos', [FornecedorController::class, 'uploadAnexos'])->name('upload-anexos')->middleware('can:administracao_fornecedores');
            Route::get('fornecedor/anexo/{arquivo}', [FornecedorController::class, 'anexoShow'])->name('anexo-show')->middleware('can:administracao_fornecedores');
            Route::get('fornecedor/anexoDownload/{arquivo}', [FornecedorController::class, 'download'])->name('anexo-download')->middleware('can:administracao_fornecedores');
            Route::delete('fornecedor/anexo/{arquivo}', [FornecedorController::class, 'anexoDelete'])->name('anexo-delete')->middleware('can:administracao_fornecedores');

            // Anexos Fornecedor
            Route::post('fornecedor/servico/uploadAnexos', [FornecedorController::class, 'uploadServicoAnexos'])->name('upload-anexos-servico')->middleware('can:administracao_fornecedores');
            Route::get('fornecedor/servico/anexo/{arquivo}', [FornecedorController::class, 'anexoServicoShow'])->name('anexo-servico-show')->middleware('can:administracao_fornecedores');
            Route::get('fornecedor/servico/anexoDownload/{arquivo}', [FornecedorController::class, 'downloadServico'])->name('anexo-servico-download')->middleware('can:administracao_fornecedores');
            Route::delete('fornecedor/servico/anexo/{arquivo}', [FornecedorController::class, 'anexoServicoDelete'])->name('anexo-servico-delete')->middleware('can:administracao_fornecedores');
            // Anexos Serviços

            // Comuns Fornecedores
            Route::get('fornecedor/buscar-cnpj', [FornecedorController::class, 'buscaCNPJ'])->name('verifica-cnpj')->middleware('can:administracao_fornecedores');
            Route::get('fornecedor/buscar-cpf', [FornecedorController::class, 'buscaCPF'])->name('verifica-cpf')->middleware('can:administracao_fornecedores');
            Route::put('fornecedor/{fornecedor}/ativa-desativa', [FornecedorController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:administracao_fornecedores');
            Route::post('fornecedor/atualizar', [FornecedorController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_fornecedores');
            Route::resource('fornecedor', FornecedorController::class)->middleware('can:administracao_fornecedores')->except(['create', 'show']);
        });

        // Ata de Reunião
        Route::group(['as' => 'atareuniao.'], function () {
            Route::post('atareuniao/atualizar', [AtaReuniaoController::class, 'atualizar'])->name('atualizarAtaReuniao')->middleware('can:administracao_atareuniao');
            Route::get('atareuniao/pdf/{item}', [AtaReuniaoController::class, 'pdf'])->name('pdfAtaReuniao')->middleware('can:administracao_atareuniao');
            Route::resource('atareuniao', AtaReuniaoController::class)->middleware('can:administracao_atareuniao')->except(['create', 'destroy', 'show']);
        });

        // Pesquisa de Clima
        Route::group(['as' => 'pesquisaclima.'], function () {
            Route::get('pesquisaclima/atualizar', [PesquisaClimaController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_pesquisaclima');
            Route::get('pesquisaclima', [PesquisaClimaController::class, 'indexAdm'])->name('indexAdm')->middleware('can:administracao_pesquisaclima');
            Route::get('pesquisaclima/chart/{cliente_id}', [PesquisaClimaController::class, 'chart'])->name('chart')->middleware('can:administracao_pesquisaclima');
        });

        // Planejamento Diario
        Route::group(['as' => 'planejamentodiario.'], function () {
            Route::post('planejamentodiario/atualizar', [PlanejamentoDiarioController::class, 'atualizar'])->name('atualizarPlanejamentoDiario')->middleware('can:administracao_planejamentodiario');
            Route::resource('planejamentodiario', PlanejamentoDiarioController::class)->middleware('can:administracao_planejamentodiario')->except(['create', 'destroy', 'show']);
        });

        // Aniversariantes
        Route::group(['as' => 'aniversariantes.'], function () {
            Route::post('aniversariantes/atualizar', [AniversariantesController::class, 'atualizar'])->name('atualizar')->middleware('can:administracao_aniversariantes');
            Route::post('aniversariantes/enviaEmail', [AniversariantesController::class, 'enviaEmail'])->name('enviaEmail')->middleware('can:administracao_aniversariantes');
            Route::resource('aniversariantes', AniversariantesController::class)
                ->except(['create', 'destroy', 'edit', 'show', 'store', 'update'])
                ->middleware('can:administracao_aniversariantes');
        });

        // Aprovação Extra Config
        Route::group(['as' => 'aprovacao-extra-config.', 'prefix' => 'aprovacao-extra-config'], function () {
            Route::get('/', [AprovacaoExtraConfigController::class, 'index'])->name('index')->middleware('can:cadastro_customizacoes_aprovacao_extra');
            Route::get('/listar', [AprovacaoExtraConfigController::class, 'listar'])->name('listar')->middleware('can:cadastro_customizacoes_aprovacao_extra');
            Route::get('/tipos-processo', [AprovacaoExtraConfigController::class, 'tiposProcesso'])->name('tipos-processo')->middleware('can:cadastro_customizacoes_aprovacao_extra');
            Route::get('/listar-usuarios', [AprovacaoExtraConfigController::class, 'listarUsuarios'])->name('listar-usuarios')->middleware('can:cadastro_customizacoes_aprovacao_extra');
            Route::get('/buscar-por-tipo', [AprovacaoExtraConfigController::class, 'buscarPorTipo'])->name('buscar-por-tipo')->middleware('can:cadastro_customizacoes_aprovacao_extra');
            Route::post('/', [AprovacaoExtraConfigController::class, 'store'])->name('store')->middleware('can:cadastro_customizacoes_aprovacao_extra');
            Route::put('/{id}', [AprovacaoExtraConfigController::class, 'update'])->name('update')->middleware('can:cadastro_customizacoes_aprovacao_extra');
            Route::delete('/{id}', [AprovacaoExtraConfigController::class, 'destroy'])->name('destroy')->middleware('can:cadastro_customizacoes_aprovacao_extra');
            Route::put('/{id}/ativa-desativa', [AprovacaoExtraConfigController::class, 'ativaDesativa'])->name('ativa-desativa')->middleware('can:cadastro_customizacoes_aprovacao_extra');
            Route::post('/pode-aprovar', [AprovacaoExtraConfigController::class, 'podeAprovar'])->name('pode-aprovar')->middleware('can:cadastro_customizacoes_aprovacao_extra');
        });

        Route::group(['as' => 'gestor-aprovacao-config.', 'prefix' => 'gestor-aprovacao-config'], function () {
            Route::get('/', [GestorAprovacaoConfigController::class, 'index'])->name('index')->middleware('can:cadastro_customizacoes_gestor_aprovacao');
            Route::get('/listar', [GestorAprovacaoConfigController::class, 'listar'])->name('listar')->middleware('can:cadastro_customizacoes_gestor_aprovacao');
            Route::get('/tipos-processo', [GestorAprovacaoConfigController::class, 'tiposProcesso'])->name('tipos-processo')->middleware('can:cadastro_customizacoes_gestor_aprovacao');
            Route::get('/listar-usuarios', [GestorAprovacaoConfigController::class, 'listarUsuarios'])->name('listar-usuarios')->middleware('can:cadastro_customizacoes_gestor_aprovacao');
            Route::get('/buscar-por-tipo', [GestorAprovacaoConfigController::class, 'buscarPorTipo'])->name('buscar-por-tipo')->middleware('can:cadastro_customizacoes_gestor_aprovacao');
            Route::post('/', [GestorAprovacaoConfigController::class, 'store'])->name('store')->middleware('can:cadastro_customizacoes_gestor_aprovacao');
            Route::put('/{id}', [GestorAprovacaoConfigController::class, 'update'])->name('update')->middleware('can:cadastro_customizacoes_gestor_aprovacao');
            Route::delete('/{id}', [GestorAprovacaoConfigController::class, 'destroy'])->name('destroy')->middleware('can:cadastro_customizacoes_gestor_aprovacao');
            Route::put('/{id}/ativa-desativa', [GestorAprovacaoConfigController::class, 'ativaDesativa'])->name('ativa-desativa')->middleware('can:cadastro_customizacoes_gestor_aprovacao');
        });
    });

    // Configurações › Notificações (grupos de destinatários)
    Route::group(['as' => 'configuracoes.notificacoes.', 'prefix' => 'configuracoes/notificacoes', 'middleware' => 'can:configuracao_notificacoes'], function () {
        Route::get('/', [NotificacaoConfigController::class, 'index'])->name('index');
        Route::get('/tipos', [NotificacaoConfigController::class, 'tipos'])->name('tipos');
        Route::get('/grupos', [NotificacaoConfigController::class, 'listarGrupos'])->name('grupos.index');
        Route::post('/grupos', [NotificacaoConfigController::class, 'store'])->name('grupos.store');
        Route::get('/grupos/{id}', [NotificacaoConfigController::class, 'show'])->name('grupos.show')->whereNumber('id');
        Route::put('/grupos/{id}', [NotificacaoConfigController::class, 'update'])->name('grupos.update')->whereNumber('id');
        Route::put('/grupos/{id}/ativa-desativa', [NotificacaoConfigController::class, 'ativaDesativa'])->name('grupos.ativa-desativa')->whereNumber('id');
        Route::delete('/grupos/{id}', [NotificacaoConfigController::class, 'destroy'])->name('grupos.destroy')->whereNumber('id');
        Route::get('/candidatos', [NotificacaoConfigController::class, 'candidatos'])->name('candidatos');
        Route::get('/centros-custo', [NotificacaoConfigController::class, 'centrosCusto'])->name('centros-custo');
    });

    // Configurações WhatsApp por empresa
    Route::group(['as' => 'configuracoes.whatsapp.', 'prefix' => 'configuracoes/whatsapp'], function () {
        Route::get('/', [WhatsappConfigController::class, 'index'])->name('index');
        Route::get('/status', [WhatsappConfigController::class, 'status'])->name('status');
        Route::get('/config', [WhatsappConfigController::class, 'showConfig'])->name('config.show');
        Route::put('/config', [WhatsappConfigController::class, 'updateConfig'])->name('config.update');
        Route::put('/modulos', [WhatsappConfigController::class, 'updateModulos'])->name('modulos.update');
        Route::get('/usuarios-notificacoes', [WhatsappConfigController::class, 'listarUsuariosNotificacoes'])->name('usuarios-notificacoes.index');
        Route::put('/usuarios-notificacoes/{userId}', [WhatsappConfigController::class, 'atualizarPreferenciaUsuario'])->name('usuarios-notificacoes.update');
        Route::get('/templates', [WhatsappConfigController::class, 'listTemplates'])->name('templates.index');
        Route::get('/templates/{tipo}', [WhatsappConfigController::class, 'showTemplate'])->name('templates.show');
        Route::put('/templates/{tipo}', [WhatsappConfigController::class, 'updateTemplate'])->name('templates.update');
        Route::delete('/templates/{tipo}', [WhatsappConfigController::class, 'destroyTemplate'])->name('templates.destroy');
        Route::post('/templates/{tipo}/preview', [WhatsappConfigController::class, 'previewTemplate'])->name('templates.preview');
        Route::post('/preview-fluxo', [WhatsappConfigController::class, 'previewFluxo'])->name('preview-fluxo');
        Route::get('/tipos', [WhatsappConfigController::class, 'tipos'])->name('tipos');
    });

    // Cadastro
    Route::group(['prefix' => 'cadastro'], function () {
        Route::group(['as' => 'instrutor.'], function () {
            Route::post('instrutor/atualizar', [InstrutorController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_instrutor');
            Route::post('instrutor/uploadAnexos', [InstrutorController::class, 'uploadAnexos'])->name('instrutor.upload-anexos');
            Route::get('instrutor/anexo/{arquivo}', [InstrutorController::class, 'anexoShow'])->name('instrutor.anexo-show');
            Route::get('instrutor/anexoDownload/{arquivo}', [InstrutorController::class, 'download'])->name('instrutor.anexo-download');
            Route::delete('instrutor/anexo/{arquivo}', [InstrutorController::class, 'anexoDelete'])->name('instrutor.anexo-delete');
            Route::resource('instrutor', InstrutorController::class)->middleware('can:cadastro_instrutor')->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'departamento.'], function () {
            Route::post('departamento/atualizar', [DepartamentoController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_departamento');
            Route::resource('departamento', DepartamentoController::class)->middleware('can:cadastro_departamento')->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'treinamentoindustria.'], function () {
            Route::post('treinamentoindustria/atualizar', [TreinamentoIndustriaController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_treinamento_industria');
            Route::put('treinamentoindustria/{treinamentoindustria}/ativa-desativa', [TreinamentoIndustriaController::class, 'ativaDesativa'])->name('treinamento_industria.ativaDesativa')->middleware('can:cadastro_treinamento_industria');
            Route::resource('treinamentoindustria', TreinamentoIndustriaController::class)->middleware('can:cadastro_treinamento_industria')->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'carteirastreinamento.', 'middleware' => 'can:cadastro_treinamento_industria'], function () {
            Route::get('carteirastreinamento/lista', [CarteiraTreinamentoController::class, 'listar'])->name('lista');
            Route::get('carteirastreinamento/empresas', [CarteiraTreinamentoController::class, 'empresas'])->name('empresas');
            Route::post('carteirastreinamento/atualizar', [CarteiraTreinamentoController::class, 'atualizar'])->name('atualizar');
            Route::post('carteirastreinamento/{id}/clonar', [CarteiraTreinamentoController::class, 'clonar'])->name('clonar')->whereNumber('id');
            Route::resource('carteirastreinamento', CarteiraTreinamentoController::class)->only(['index', 'store', 'update']);
        });

        Route::group(['as' => 'etiquetasbloqueio.', 'middleware' => 'can:cadastro_treinamento_industria'], function () {
            Route::get('etiquetasbloqueio/lista', [EtiquetaBloqueioController::class, 'listar'])->name('lista');
            Route::post('etiquetasbloqueio/atualizar', [EtiquetaBloqueioController::class, 'atualizar'])->name('atualizar');
            Route::post('etiquetasbloqueio/{id}/clonar', [EtiquetaBloqueioController::class, 'clonar'])->name('clonar')->whereNumber('id');
            Route::resource('etiquetasbloqueio', EtiquetaBloqueioController::class)->only(['index', 'store', 'update']);
        });

        Route::group(['as' => 'padroestreinamento.'], function () {
            Route::get('padroestreinamento/lista', [PadraoTreinamentoController::class, 'listar'])->name('lista');
            Route::get('padroestreinamento/habilitados-empresa', [PadraoTreinamentoController::class, 'habilitadosEmpresa'])->name('habilitados-empresa');
            Route::get('padroestreinamento/opcoes-formulario', [PadraoTreinamentoController::class, 'opcoesFormulario'])->name('opcoes-formulario')->middleware('can:cadastro_treinamento_industria');
            Route::post('padroestreinamento/atualizar', [PadraoTreinamentoController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_treinamento_industria');
            Route::resource('padroestreinamento', PadraoTreinamentoController::class)->only(['index', 'store', 'update'])->middleware('can:cadastro_treinamento_industria');
        });

        Route::group(['as' => 'treinamentosgi.'], function () {
            Route::post('treinamentosgi/atualizar', [TreinamentoSgiController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_treinamento_sgi');
            Route::resource('treinamentosgi', TreinamentoSgiController::class)->middleware('can:cadastro_treinamento_sgi')->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'empresatreinamento.'], function () {
            Route::post('empresatreinamento/atualizar', [EmpresaTreinamentoController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_empresa_treinamento');
            Route::put('empresatreinamento/{empresatreinamento}/ativa-desativa', [EmpresaTreinamentoController::class, 'ativaDesativa'])->name('empresa_treinamento.ativaDesativa')->middleware('can:cadastro_empresa_treinamento');
            Route::resource('empresatreinamento', EmpresaTreinamentoController::class)->middleware('can:cadastro_empresa_treinamento')->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'empresaexame.'], function () {
            Route::post('empresa-exame/atualizar', [EmpresaExameController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_empresa_exame');
            Route::put('empresa-exame/{id}/ativa-desativa', [EmpresaExameController::class, 'ativaDesativa'])->name('empresa_exame.ativaDesativa')->middleware('can:cadastro_empresa_exame');
            Route::resource('empresa-exame', EmpresaExameController::class)->middleware('can:cadastro_empresa_exame')->except(['create', 'show']);
        });

        Route::group(['as' => 'aso_periodicidade.'], function () {
            Route::get('aso-periodicidade', [EmpresaExameTipoPeriodicidadeController::class, 'index'])
                ->name('index')
                ->middleware('can:cadastro_empresa_exame');
            Route::get('aso-periodicidade/listar', [EmpresaExameTipoPeriodicidadeController::class, 'listar'])
                ->name('listar')
                ->middleware('can:cadastro_empresa_exame');
            Route::get('aso-periodicidade/historico', [EmpresaExameTipoPeriodicidadeController::class, 'historico'])
                ->name('historico')
                ->middleware('can:cadastro_empresa_exame');
            Route::post('aso-periodicidade', [EmpresaExameTipoPeriodicidadeController::class, 'salvar'])
                ->name('salvar')
                ->middleware('can:cadastro_empresa_exame');
        });

        // PCMSO
        Route::group(['as' => 'pcmsos.'], function () {
            Route::put('pcmso/{pcmso}/ativa-desativa', [PcmsoController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:cadastro_empresa_pcmso_update');
            Route::post('pcmso/atualizar', [PcmsoController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_empresa_pcmso');
            // UI embutida em EmpresaExame (Vue); sem tela index/create própria.
            Route::resource('pcmso', PcmsoController::class)
                ->except(['create', 'destroy', 'index', 'show'])
                ->middleware('can:cadastro_empresa_pcmso');
        });

        Route::group(['as' => 'assinaturacarteira.'], function () {
            Route::post('assinaturacarteira/uploadAnexos', [CarteiraAssinaturaController::class, 'uploadAnexos'])->name('assinaturacarteira.upload-anexos')->middleware('can:cadastro_carteira_assinatura');
            Route::get('assinaturacarteira/anexo/{arquivo}', [CarteiraAssinaturaController::class, 'anexoShow'])->name('assinaturacarteira.anexo-show')->middleware('can:cadastro_carteira_assinatura');
            Route::get('assinaturacarteira/anexoDownload/{arquivo}', [CarteiraAssinaturaController::class, 'download'])->name('assinaturacarteira.anexo-download')->middleware('can:cadastro_carteira_assinatura');
            Route::delete('assinaturacarteira/anexo/{arquivo}', [CarteiraAssinaturaController::class, 'anexoDelete'])->name('assinaturacarteira.anexo-delete')->middleware('can:cadastro_carteira_assinatura');
            Route::post('assinaturacarteira/atualizar', [CarteiraAssinaturaController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_carteira_assinatura');
            // UI embutida em TreinamentoIndustria (Vue); sem tela index/create própria.
            Route::resource('assinaturacarteira', CarteiraAssinaturaController::class)
                ->except(['create', 'destroy', 'index', 'show'])
                ->middleware('can:cadastro_carteira_assinatura');
        });

        Route::group(['as' => 'empresatemporaria.'], function () {
            Route::post('empresa-temporaria/atualizar', [EmpresaTemporariaController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_empresa_temporaria');
            Route::put('empresa-temporaria/{id}/ativa-desativa', [EmpresaTemporariaController::class, 'ativaDesativa'])->name('empresa_temporaria.ativaDesativa')->middleware('can:cadastro_empresa_temporaria');
            Route::resource('empresa-temporaria', EmpresaTemporariaController::class)->middleware('can:cadastro_empresa_temporaria')->except(['create', 'show']);
        });

        Route::group(['as' => 'provas.'], function () {
            Route::post('provas/atualizar', [SimuladoController::class, 'atualizar'])->name('provas.atualizar');
            Route::put('provas/{prova}/ativa-desativa', [SimuladoController::class, 'ativaDesativa'])->name('provas.ativaDesativa');
            Route::resource('provas', SimuladoController::class)->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'beneficios.'], function () {
            Route::put('beneficios/{beneficio}/ativa-desativa', [BeneficioController::class, 'ativaDesativa'])->name('beneficios.ativaDesativa')->middleware('can:cadastro_beneficio');
            Route::get('beneficios/{tipobeneficio}/editarTipo', [BeneficioController::class, 'editarTipo'])->name('beneficios.editarTipo')->middleware('can:cadastro_beneficio');
            Route::put('/beneficios/updateTipos/{tipobeneficio}', [BeneficioController::class, 'updateTipo'])->name('beneficios.updateTipo')->middleware('can:cadastro_beneficio');
            Route::post('beneficios/atualizar', [BeneficioController::class, 'atualizar'])->name('beneficios.atualizar')->middleware('can:cadastro_beneficio'); // manter essa rota antes do resource
            Route::post('beneficios/cadastro-tipo', [BeneficioController::class, 'cadastroTipo'])->name('beneficios.cadastroTipo')->middleware('can:cadastro_beneficio'); // manter essa rota antes do resource
            Route::resource('beneficios', BeneficioController::class)->middleware('can:cadastro_beneficio')->except(['create', 'destroy', 'show']);
        });

        // Vagas
        Route::group(['as' => 'vagas.'], function () {
            Route::put('vagas/{vaga}/ativa-desativa', [VagaController::class, 'ativaDesativa'])->name('vagas.ativaDesativa')->middleware('can:cadastro_vagas_update');
            Route::post('vagas/atualizar', [VagaController::class, 'atualizar'])->name('vagas.atualizar')->middleware('can:cadastro_vagas');
            Route::resource('vagas', VagaController::class)->middleware('can:cadastro_vagas')->except(['create', 'destroy', 'show']);

            Route::put('vagas-abertas/{vagas_aberta}/ativa-desativa', [VagasAbertasController::class, 'ativaDesativa'])->name('vagas_abertas.ativaDesativa')->middleware('can:cadastro_vagas_abertas_update');
            Route::put('vagas-abertas/{vagas_aberta}/ativa-desativa-sistema', [VagasAbertasController::class, 'ativaDesativaSistema'])->name('vagas_abertas.ativaDesativaSistema')->middleware('can:cadastro_vagas_abertas_update');
            Route::post('vagas-abertas/atualizar', [VagasAbertasController::class, 'atualizar'])->name('vagas_abertas.atualizar')->middleware('can:cadastro_vagas_abertas');
            Route::get('vagas-abertas/cargo/{vaga}/treinamentos', [VagasAbertasController::class, 'treinamentosDoCargo'])->name('vagas_abertas.treinamentos_cargo')->middleware('can:cadastro_vagas_abertas');
            Route::get('vagas-abertas/prova/{simulado}/{vaga_aberta}', [VagasAbertasController::class, 'vagaAbertaSimulado'])->name('vagas_abertas.vagaAbertaSimulado')->middleware('can:cadastro_vagas_abertas');
            Route::post('vagas-abertas/ai-descricao', [AiController::class, 'gerarDescricaoVagaAberta'])->name('vagas_abertas.aiDescricao')->middleware(['can:cadastro_vagas_abertas', 'throttle:ai-vaga-descricao']);
            Route::resource('vagas-abertas', VagasAbertasController::class)->middleware('can:cadastro_vagas_abertas')->except(['create', 'destroy', 'show']);
        });

        // Projeto
        Route::group(['as' => 'projetos.'], function () {
            Route::post('projetos/atualizar', [ProjetoController::class, 'atualizar'])->name('projetos.atualizar')->middleware('can:cadastro_projetos');
            Route::resource('projetos', ProjetoController::class)->middleware('can:cadastro_projetos')->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'areas.'], function () {
            Route::put('areas/{area}/ativa-desativa', [AreaEtiquetasController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:cadastro_areaetiqueta');
            Route::post('areas/atualizar', [AreaEtiquetasController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_areaetiqueta');
            Route::resource('areas', AreaEtiquetasController::class)
                ->except(['create', 'destroy', 'show'])
                ->middleware('can:cadastro_areaetiqueta');
        });

        Route::group(['as' => 'dossietipos.'], function () {
            Route::post('dossietipos/atualizar', [DossieTipoController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_dossie_tipos');
            Route::put('dossietipos/{dossietipo}/ativa-desativa', [DossieTipoController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:cadastro_dossie_tipos');
            Route::post('dossietipos/uploadAnexos', [DossieTipoController::class, 'uploadAnexos'])->name('upload-anexos')->middleware('can:cadastro_dossie_tipos');
            Route::get('dossietipos/anexo/{arquivo}', [DossieTipoController::class, 'anexoShow'])->name('anexo-show')->middleware('can:cadastro_dossie_tipos');
            Route::get('dossietipos/anexoDownload/{arquivo}', [DossieTipoController::class, 'anexoDownload'])->name('anexo-download')->middleware('can:cadastro_dossie_tipos');
            Route::delete('dossietipos/anexo/{arquivo}', [DossieTipoController::class, 'anexoDelete'])->name('anexo-delete')->middleware('can:cadastro_dossie_tipos');
            Route::resource('dossietipos', DossieTipoController::class)
                ->except(['create', 'destroy', 'show'])
                ->middleware('can:cadastro_dossie_tipos');
        });

        Route::group(['as' => 'documentospreadmissao.'], function () {
            Route::post('documentos-preadmissao/atualizar', [DocumentoPreadmissaoController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_documentos_preadmissao');
            Route::put('documentos-preadmissao/{documento}/ativa-desativa', [DocumentoPreadmissaoController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware([
                'can:cadastro_documentos_preadmissao',
                'can:cadastro_documentos_preadmissao_update',
            ]);
            Route::resource('documentos-preadmissao', DocumentoPreadmissaoController::class, [
                'parameters' => ['documentos-preadmissao' => 'documento'],
            ])->except(['destroy', 'show', 'create'])->middleware('can:cadastro_documentos_preadmissao');
        });

        Route::group(['as' => 'centrocusto.'], function () {
            Route::put('centrocusto/{centrocusto}/ativa-desativa', [CentroCustoController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:cadastro_centrocusto');
            Route::post('centrocusto/atualizar', [CentroCustoController::class, 'atualizar'])->name('atualizar')->middleware('can:cadastro_centrocusto');
            Route::resource('centrocusto', CentroCustoController::class)->middleware('can:cadastro_centrocusto')->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'tipocih.'], function () {
            Route::put('tipocih/{tipocih}/ativa-desativa', [CihController::class, 'ativaDesativa'])->name('ativaDesativa');
            Route::post('tipocih/atualizar', [CihController::class, 'tipoCihAtualizar'])->name('tipocih.tipoCihAtualizar');
            Route::get('tipocih/{tipocih}', [CihController::class, 'tipoCihEdit'])->name('tipoCihEdit');
            Route::put('tipocih/{tipocih}', [CihController::class, 'tipoCihUpdate'])->name('tipoCihUpdate');
            Route::post('tipocih', [CihController::class, 'tipoCihStore'])->name('tipoCihStore');
            Route::get('tipocih', [CihController::class, 'tipoCihIndex'])->name('tipoCihIndex');
        });

        Route::group(['prefix' => 'avaliacoes'], function () {
            Route::group(['as' => 'avaliadortipo.'], function () {
                Route::put('avaliadortipo/{avaliadortipo}/ativa-desativa', [AvaliadorTipoController::class, 'ativaDesativa'])->name('AvaliadorTipoAtivaDesativa')->middleware('can:cadastro_avaliador_tipo');
                Route::post('avaliadortipo/atualizar', [AvaliadorTipoController::class, 'atualizar'])->name('AvaliadorTipoAtualizar')->middleware('can:cadastro_avaliador_tipo');
                Route::resource('avaliadortipo', AvaliadorTipoController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:cadastro_avaliador_tipo');
            });

            Route::group(['as' => 'avaliacaotipo.'], function () {
                Route::put('avaliacaotipo/{avaliacaotipo}/ativa-desativa', [AvaliacaoTipoController::class, 'ativaDesativa'])->name('AvaliacaoTipoAtivaDesativa')->middleware('can:cadastro_avaliacao_tipo');
                Route::post('avaliacaotipo/atualizar', [AvaliacaoTipoController::class, 'atualizar'])->name('AvaliacaoTipoAtualizar')->middleware('can:cadastro_avaliacao_tipo');
                Route::resource('avaliacaotipo', AvaliacaoTipoController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:cadastro_avaliacao_tipo');
            });

            Route::group(['as' => 'avaliacaotopico.'], function () {
                Route::post('avaliacaotopico/atualizar', [AvaliacaoTopicoController::class, 'atualizar'])->name('avaliacaotopico.atualizar')->middleware('can:cadastro_avaliacao_topico');
                Route::put('avaliacaotopico/{avaliacaotopico}/ativa-desativa', [AvaliacaoTopicoController::class, 'ativaDesativa'])->name('avaliacaotopico.ativaDesativa')->middleware('can:cadastro_avaliacao_topico');
                Route::resource('avaliacaotopico', AvaliacaoTopicoController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:cadastro_avaliacao_topico');
            });

            Route::group(['as' => 'avaliacao.'], function () {
                Route::post('avaliacao/atualizar', [AvaliacaoController::class, 'atualizar'])->name('avaliacao.atualizar')->middleware('can:cadastro_avaliacao');
                Route::post('avaliacao/export', [AvaliacaoController::class, 'export'])->name('avaliacao.export')->middleware('can:cadastro_avaliacao'); // manter essa rota antes do resource
                Route::put('avaliacao/{avaliacao}/ativa-desativa', [AvaliacaoController::class, 'ativaDesativa'])->name('avaliacao.ativaDesativa')->middleware('can:cadastro_avaliacao');
                Route::post('avaliacao/{avaliacao}/reabrir', [AvaliacaoController::class, 'reabrir'])->name('avaliacao.reabrir')->middleware('can:cadastro_avaliacao_update');
                Route::get('avaliacao/{avaliacao}/prorrogacoes', [AvaliacaoController::class, 'historicoProrrogacoes'])->name('avaliacao.prorrogacoes')->middleware('can:cadastro_avaliacao');
                Route::resource('avaliacao', AvaliacaoController::class)
                    ->except(['create', 'destroy', 'show'])
                    ->middleware('can:cadastro_avaliacao');
            });

            // Configuracoes
            Route::group(['as' => 'avaliadores.'], function () {
                Route::post('avaliadores/atualizar', [AvaliadorController::class, 'atualizarFuncionarios'])->name('atualizarFuncionarios')->middleware('can:cadastro_avaliacao_vincular_avaliadores');
                Route::post('avaliadores/avaliador-associado', [AvaliadorController::class, 'AvaliadorAssociadoSingle'])->name('AvaliadorAssociadoSingle')->middleware('can:cadastro_avaliacao_vincular_avaliadores');
                Route::post('avaliadores/associar', [AvaliadorController::class, 'associar'])->name('associar')->middleware('can:cadastro_avaliacao_vincular_avaliadores');
                Route::resource('avaliadores', AvaliadorController::class, ['parameters' => ['avaliadores' => 'avaliador']])->middleware('can:cadastro_avaliacao_vincular_avaliadores')->except(['create', 'destroy', 'edit', 'store']);
            });

            Route::group(['as' => 'avaliar.'], function () {
                Route::get('avaliar/lista/listavaliacoes', [AvaliacaoController::class, 'getListaAvaliacoes'])->name('getListaAvaliacoes')->middleware('can:avaliacoes_listar');
                Route::post('avaliar/atualizar', [AvaliacaoController::class, 'atualizarAvaliar'])->name('avaliarAtualizar')->middleware('can:avaliacoes_listar');
                Route::get('avaliar/{avaliacaoFeedback}/edit', [AvaliacaoController::class, 'avaliarEdit'])->name('avaliarEdit')->middleware('can:avaliacoes_listar');
                Route::put('avaliar/{avaliacaoFeedback}', [AvaliacaoController::class, 'avaliarUpdate'])->name('avaliarUpdate')->middleware('can:avaliacoes_listar');
                Route::get('avaliar/{avaliacaoFeedback}/final', [AvaliacaoController::class, 'avaliarFinal'])->name('avaliarFinal')->middleware('can:avaliacoes_listar');
                Route::get('avaliar/impressao/{token}', [AvaliacaoController::class, 'imprimir'])->name('avaliarImprimir')->middleware('can:avaliacoes_listar');
                Route::put('avaliar/{avaliacaoFeedback}/final', [AvaliacaoController::class, 'salvaAvaliacao'])->name('salvarAvaliacao')->middleware('can:avaliacoes_listar');
                Route::post('avaliar/notificar-pendentes', [AvaliacaoController::class, 'notificarPendentes'])->name('avaliarNotificarPendentes')->middleware('can:avaliacoes_listar');
                Route::post('avaliar/{avaliacaoFeedback}/notificar-pendente', [AvaliacaoController::class, 'notificarPendente'])->name('avaliarNotificarPendente')->middleware('can:avaliacoes_listar');
                Route::get('avaliar', [AvaliacaoController::class, 'avaliarIndex'])->name('avaliarIndex')->middleware('can:avaliacoes_listar');
            });

            // Compatibilidade: URL antiga com typo "peformance"
            Route::any('peformance/{any?}', function (?string $any = null) {
                $target = '/g/cadastro/avaliacoes/performance'.($any ? '/'.$any : '');
                $qs = request()->getQueryString();

                return redirect($qs ? "{$target}?{$qs}" : $target, 308);
            })->where('any', '.*');

            Route::group(['as' => 'pj.', 'prefix' => 'performance'], function () {
                Route::group(['as' => 'avaliadortipo.'], function () {
                    Route::put('avaliadortipo/{avaliadortipo}/ativa-desativa', [AvaliadorTipoController::class, 'ativaDesativa'])->name('AvaliadorTipoAtivaDesativa')->middleware('can:cadastro_avaliador_tipo');
                    Route::post('avaliadortipo/atualizar', [AvaliadorTipoController::class, 'atualizar'])->name('AvaliadorTipoAtualizar')->middleware('can:cadastro_avaliador_tipo');
                    Route::get('avaliadortipo', [AvaliadorTipoController::class, 'indexPj'])->name('avaliadortipo.index')->middleware('can:cadastro_avaliador_tipo');
                    Route::resource('avaliadortipo', AvaliadorTipoController::class)
                        ->middleware('can:cadastro_avaliador_tipo')
                        ->except(['create', 'destroy', 'index', 'show']);
                });

                Route::group(['as' => 'avaliacaotipo.'], function () {
                    Route::put('avaliacaotipo/{avaliacaotipo}/ativa-desativa', [AvaliacaoTipoController::class, 'ativaDesativa'])->name('AvaliacaoTipoAtivaDesativa')->middleware('can:cadastro_avaliacao_tipo');
                    Route::post('avaliacaotipo/atualizar', [AvaliacaoTipoController::class, 'atualizar'])->name('AvaliacaoTipoAtualizar')->middleware('can:cadastro_avaliacao_tipo');
                    Route::get('avaliacaotipo', [AvaliacaoTipoController::class, 'indexPj'])->name('avaliacaotipo.index')->middleware('can:cadastro_avaliacao_tipo');
                    Route::resource('avaliacaotipo', AvaliacaoTipoController::class)
                        ->middleware('can:cadastro_avaliacao_tipo')
                        ->except(['create', 'destroy', 'index', 'show']);
                });

                Route::group(['as' => 'avaliacaotopico.'], function () {
                    Route::post('avaliacaotopico/atualizar', [AvaliacaoTopicoController::class, 'atualizar'])->name('avaliacaotopico.atualizar')->middleware('can:cadastro_avaliacao_topico');
                    Route::put('avaliacaotopico/{avaliacaotopico}/ativa-desativa', [AvaliacaoTopicoController::class, 'ativaDesativa'])->name('avaliacaotopico.ativaDesativa')->middleware('can:cadastro_avaliacao_topico');
                    Route::get('avaliacaotopico', [AvaliacaoTopicoController::class, 'indexPj'])->name('avaliacaotopico.index')->middleware('can:cadastro_avaliacao_topico');
                    Route::resource('avaliacaotopico', AvaliacaoTopicoController::class)
                        ->middleware('can:cadastro_avaliacao_topico')
                        ->except(['create', 'destroy', 'index', 'show']);
                });

                Route::group(['as' => 'avaliacao.'], function () {
                    Route::post('avaliacao/atualizar', [AvaliacaoController::class, 'atualizar'])->name('avaliacao.atualizar')->middleware('can:cadastro_avaliacao');
                    Route::put('avaliacao/{avaliacao}/ativa-desativa', [AvaliacaoController::class, 'ativaDesativa'])->name('avaliacao.ativaDesativa')->middleware('can:cadastro_avaliacao');
                    Route::post('avaliacao/{avaliacao}/reabrir', [AvaliacaoController::class, 'reabrir'])->name('avaliacao.reabrir')->middleware('can:cadastro_avaliacao_update');
                    Route::get('avaliacao/{avaliacao}/prorrogacoes', [AvaliacaoController::class, 'historicoProrrogacoes'])->name('avaliacao.prorrogacoes')->middleware('can:cadastro_avaliacao');
                    Route::get('avaliacao', [AvaliacaoController::class, 'indexPj'])->name('avaliacao.index')->middleware('can:cadastro_avaliacao');
                    Route::resource('avaliacao', AvaliacaoController::class)
                        ->middleware('can:cadastro_avaliacao')
                        ->except(['create', 'destroy', 'index', 'show']);
                });

                // Configuracoes
                Route::group(['as' => 'avaliadores.'], function () {
                    Route::post('avaliadores/atualizar', [AvaliadorController::class, 'atualizarFuncionarios'])->name('atualizarFuncionarios')->middleware('can:cadastro_avaliacao_vincular_avaliadores');
                    Route::post('avaliadores/avaliador-associado', [AvaliadorController::class, 'AvaliadorAssociadoSingle'])->name('AvaliadorAssociadoSingle')->middleware('can:cadastro_avaliacao_vincular_avaliadores');
                    Route::post('avaliadores/associar', [AvaliadorController::class, 'associar'])->name('associar')->middleware('can:cadastro_avaliacao_vincular_avaliadores');
                    Route::resource('avaliadores', AvaliadorController::class, ['parameters' => ['avaliadores' => 'avaliador']])->middleware('can:cadastro_avaliacao_vincular_avaliadores')->except(['create', 'destroy', 'edit', 'store']);
                });

                Route::group(['as' => 'avaliar.'], function () {
                    Route::get('avaliar/lista/listavaliacoes', [AvaliacaoController::class, 'getListaAvaliacoes'])->name('getListaAvaliacoes')->middleware('can:avaliacoes_listar');
                    Route::post('avaliar/atualizar', [AvaliacaoController::class, 'atualizarAvaliar'])->name('avaliarAtualizar')->middleware('can:avaliacoes_listar');
                    Route::get('avaliar/{avaliacaoFeedback}/edit', [AvaliacaoController::class, 'avaliarEdit'])->name('avaliarEdit')->middleware('can:avaliacoes_listar');
                    Route::put('avaliar/{avaliacaoFeedback}', [AvaliacaoController::class, 'avaliarUpdate'])->name('avaliarUpdate')->middleware('can:avaliacoes_listar');
                    Route::get('avaliar/{avaliacaoFeedback}/final', [AvaliacaoController::class, 'avaliarFinal'])->name('avaliarFinal')->middleware('can:avaliacoes_listar');
                    Route::get('avaliar/impressao/{token}', [AvaliacaoController::class, 'imprimir'])->name('avaliarImprimir')->middleware('can:avaliacoes_listar');
                    Route::put('avaliar/{avaliacaoFeedback}/final', [AvaliacaoController::class, 'salvaAvaliacao'])->name('salvarAvaliacao')->middleware('can:avaliacoes_listar');
                    Route::post('avaliar/notificar-pendentes', [AvaliacaoController::class, 'notificarPendentes'])->name('avaliarNotificarPendentes')->middleware('can:avaliacoes_listar');
                    Route::post('avaliar/{avaliacaoFeedback}/notificar-pendente', [AvaliacaoController::class, 'notificarPendente'])->name('avaliarNotificarPendente')->middleware('can:avaliacoes_listar');
                    Route::get('avaliar', [AvaliacaoController::class, 'avaliarIndex'])->name('avaliarIndex')->middleware('can:avaliacoes_listar');
                });
            });
        });
    });

    // Planejamento
    Route::group(['prefix' => 'planejamento'], function () {
        Route::group(['as' => 'requisicao_vagas.'], function () {
            Route::get('requisicao-vaga/configurar-campos', [RequisicaoVagaController::class, 'configurarCampos'])->name('configurar-campos')->middleware('can:cadastro_customizacoes_requisicao_vaga');
            // GET campos-custom: quem tem planejamento_requisicao_vaga pode ler (listagem/form); criar/editar/excluir exige cadastro_customizacoes
            Route::get('requisicao-vaga/campos-custom', [RequisicaoVagaCustomCampoController::class, 'index'])->name('campos-custom.index');
            Route::post('requisicao-vaga/campos-custom', [RequisicaoVagaCustomCampoController::class, 'store'])->name('campos-custom.store')->middleware('can:cadastro_customizacoes_requisicao_vaga');
            Route::put('requisicao-vaga/campos-custom/{id}', [RequisicaoVagaCustomCampoController::class, 'update'])->name('campos-custom.update')->middleware('can:cadastro_customizacoes_requisicao_vaga');
            Route::delete('requisicao-vaga/campos-custom/{id}', [RequisicaoVagaCustomCampoController::class, 'destroy'])->name('campos-custom.destroy')->middleware('can:cadastro_customizacoes_requisicao_vaga');
            Route::put('requisicao-vaga/{requisicaoVaga}/aprovar', [RequisicaoVagaController::class, 'aprovar'])->name('aprovar')->middleware('can:planejamento_requisicao_vaga');
            Route::put('requisicao-vaga/{requisicaoVaga}/aprovarextra', [RequisicaoVagaController::class, 'aprovarExtra'])->name('aprovarExtra')->middleware('can:planejamento_requisicao_vaga');
            Route::put('requisicao-vaga/{requisicaoVaga}/aprovarrh', [RequisicaoVagaController::class, 'aprovarRh'])->name('aprovarRh')->middleware('can:planejamento_requisicao_vaga');
            Route::post('requisicao-vaga/atualizar', [RequisicaoVagaController::class, 'atualizar'])->name('atualizar')->middleware('can:planejamento_requisicao_vaga');
            Route::post('requisicao-vaga/export', [RequisicaoVagaController::class, 'export'])->name('requisicao-vaga.excel')->middleware('can:planejamento_requisicao_vaga');
            Route::resource('requisicao-vaga', RequisicaoVagaController::class)->middleware('can:planejamento_requisicao_vaga')->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'movimentacao.', 'prefix' => 'movimentacao'], function () {

            Route::get('anexo/{arquivo}', [PlanejamentoMovimentacaoController::class, 'anexoShow'])->name('anexo-show');
            Route::get('anexoDownload/{arquivo}', [PlanejamentoMovimentacaoController::class, 'download'])->name('anexo-download');
            Route::delete('anexo/{arquivo}', [PlanejamentoMovimentacaoController::class, 'anexoDelete'])->name('anexo-delete');
            Route::post('uploadAnexos', [PlanejamentoMovimentacaoController::class, 'uploadAnexos'])->name('.upload-anexos');

            Route::group(['as' => 'solicitacao_demissao.'], function () {
                Route::post('demissao-prevista/atualizacao-status', [DemissaoPrevistaController::class, 'atualizacaoStatus'])->name('demissao-prevista.atualizacaoStatus');
                Route::get('demissao-prevista/{publicId}/pdf', [DemissaoPrevistaController::class, 'pdf'])->name('pdf');
                Route::post('demissao-prevista/enviar-para-assinatura', [DemissaoPrevistaController::class, 'enviarParaAssinatura'])->name('enviarParaAssinatura')->middleware('assinatura.digital.habilitada');
                Route::post('demissao-prevista/atualizar', [DemissaoPrevistaController::class, 'atualizar'])->name('atualizar')->middleware('can:planejamento_movimentacao_exibir_aba_demissao');
                Route::put('demissao-prevista/{demissaoPrevista}/aprovar', [DemissaoPrevistaController::class, 'aprovar'])->name('aprovar');
                Route::put('demissao-prevista/{demissaoPrevista}/aprovarextra', [DemissaoPrevistaController::class, 'aprovarExtra'])->name('aprovarExtra');
                Route::put('demissao-prevista/{demissaoPrevista}/aprovarrh', [DemissaoPrevistaController::class, 'aprovarRH'])->name('aprovarRH');
                Route::post('demissao-prevista/export', [DemissaoPrevistaController::class, 'export'])->name('demissao-prevista.excel')->middleware('can:planejamento_movimentacao_exibir_aba_demissao');
                Route::resource('demissao-prevista', DemissaoPrevistaController::class, ['parameters' => ['demissao-prevista' => 'demissao_prevista']])
                    ->except(['create', 'destroy', 'show']);
            });

            Route::group(['as' => 'solicitacao_ferias.'], function () {
                Route::put('ferias-prevista/{ferias}/aprovargestor', [FeriasPrevistaController::class, 'aprovarGestor'])->name('aprovarGestor');
                Route::put('ferias-prevista/{ferias}/aprovarextra', [FeriasPrevistaController::class, 'aprovarExtra'])->name('aprovarExtra');
                Route::post('ferias-prevista/export', [FeriasPrevistaController::class, 'export'])->name('ferias-prevista.excel')->middleware('can:planejamento_movimentacao_exibir_aba_ferias');
                Route::post('ferias-prevista/atualizacao-status', [FeriasPrevistaController::class, 'atualizacaoStatus'])->name('ferias-prevista.atualizacaoStatus');
                Route::post('ferias-prevista/atualizar', [FeriasPrevistaController::class, 'atualizar'])->name('atualizar')->middleware('can:planejamento_movimentacao_exibir_aba_ferias');
                Route::put('ferias-prevista/{ferias}/aprovarrh', [FeriasPrevistaController::class, 'aprovarRH'])->name('aprovarRH');
                Route::delete('ferias-prevista/{ferias}', [FeriasPrevistaController::class, 'destroy'])->name('ferias-prevista-delete');
                Route::resource('ferias-prevista', FeriasPrevistaController::class, ['parameters' => ['ferias-prevista' => 'ferias']])
                    ->except(['create', 'show']);
            });

            Route::group(['as' => 'solicitacao_admissoes.'], function () {
                Route::get('admissoes-prevista/tipos-contrato', [AdmissoesPrevistaController::class, 'tiposContrato'])->name('admissoes-prevista.tipos-contrato');
                Route::post('admissoes-prevista/atualizacao-status', [AdmissoesPrevistaController::class, 'atualizacaoStatus'])->name('admissoes-prevista.atualizacaoStatus');
                Route::post('admissoes-prevista/atualizar', [AdmissoesPrevistaController::class, 'atualizar'])->name('atualizar')->middleware('can:planejamento_movimentacao_exibir_aba_admissao');
                Route::put('admissoes-prevista/{admissoesPrevista}/aprovar', [AdmissoesPrevistaController::class, 'aprovar'])->name('aprovar');
                Route::put('admissoes-prevista/{admissoesPrevista}/aprovar-extra', [AdmissoesPrevistaController::class, 'aprovarExtra'])->name('aprovarExtra');
                Route::put('admissoes-prevista/{admissoesPrevista}/aprovarrh', [AdmissoesPrevistaController::class, 'aprovarRH'])->name('aprovarRH');
                Route::post('admissoes-prevista/export', [AdmissoesPrevistaController::class, 'export'])->name('admissoes-prevista.excel')->middleware('can:planejamento_movimentacao_exibir_aba_admissao');
                Route::resource('admissoes-prevista', AdmissoesPrevistaController::class, ['parameters' => ['admissoes-prevista' => 'admissoes_prevista']])
                    ->except(['create', 'destroy', 'show']);
            });

            Route::group(['as' => 'solicitacao_valor-extra.'], function () {
                Route::post('valor-extra-prevista/atualizacao-status', [ValorExtraPrevistaController::class, 'atualizacaoStatus'])->name('valor-extra-prevista.atualizacaoStatus');
                Route::post('valor-extra-prevista/atualizar', [ValorExtraPrevistaController::class, 'atualizar'])->name('atualizar')->middleware('can:planejamento_movimentacao_exibir_aba_lideranca_de_pessoal_valor_extra');
                Route::put('valor-extra-prevista/{valorExtraPrevista}/aprovar', [ValorExtraPrevistaController::class, 'aprovar'])->name('aprovar');
                Route::put('valor-extra-prevista/{valorExtraPrevista}/aprovarextra', [ValorExtraPrevistaController::class, 'aprovarExtra'])->name('aprovarExtra');
                Route::put('valor-extra-prevista/{valorExtraPrevista}/aprovarrh', [ValorExtraPrevistaController::class, 'aprovarRH'])->name('aprovarRH');
                Route::post('valor-extra-prevista/export', [ValorExtraPrevistaController::class, 'export'])->name('valor-extra-prevista.excel')->middleware('can:planejamento_movimentacao_exibir_aba_lideranca_de_pessoal_valor_extra');
                Route::resource('valor-extra-prevista', ValorExtraPrevistaController::class, ['parameters' => ['valor-extra-prevista' => 'valor_extra_prevista']])
                    ->except(['create', 'destroy', 'show']);
            });

            Route::group(['as' => 'solicitacao_cargo.'], function () {
                Route::put('mudanca-cargo/{solicitacao}/aprovargestor', [MudancaCargoController::class, 'aprovarGestor'])->name('mudanca-cargo.aprovarGestor');
                Route::put('mudanca-cargo/{solicitacao}/aprovarextra', [MudancaCargoController::class, 'aprovarExtra'])->name('mudanca-cargo.aprovarExtra');
                Route::post('mudanca-cargo/export', [MudancaCargoController::class, 'export'])->name('mudanca-cargo.excel')->middleware('can:planejamento_movimentacao_exibir_aba_mudanca_cargo');
                Route::post('mudanca-cargo/atualizar', [MudancaCargoController::class, 'atualizar'])->name('mudanca-cargo.atualizar')->middleware('can:planejamento_movimentacao_exibir_aba_mudanca_cargo');
                Route::put('mudanca-cargo/{solicitacao}/aprovarrh', [MudancaCargoController::class, 'aprovarRH'])->name('mudanca-cargo.aprovarRH');
                Route::resource('mudanca-cargo', MudancaCargoController::class, ['parameters' => ['ferias-prevista' => 'ferias']])->except(['create', 'destroy', 'show', 'update']);
            });

            Route::group(['as' => 'solicitacao_intermitente.'], function () {
                Route::post('intermitente-fixo-prevista/atualizacao-status', [IntermitenteFixoPrevistaController::class, 'atualizacaoStatus'])->name('intermitente-fixo-prevista.atualizacaoStatus');
                Route::post('intermitente-fixo-prevista/atualizar', [IntermitenteFixoPrevistaController::class, 'atualizar'])->name('atualizar')->middleware('can:planejamento_movimentacao_exibir_aba_mudanca_de_intermitente_para_fixo');
                Route::put('intermitente-fixo-prevista/{intermitenteFixoPrevista}/aprovar', [IntermitenteFixoPrevistaController::class, 'aprovar'])->name('aprovar');
                Route::put('intermitente-fixo-prevista/{intermitenteFixoPrevista}/aprovar-extra', [IntermitenteFixoPrevistaController::class, 'aprovarExtra'])->name('aprovarExtra');
                Route::put('intermitente-fixo-prevista/{intermitenteFixoPrevista}/aprovarrh', [IntermitenteFixoPrevistaController::class, 'aprovarRh'])->name('mudanca-cargo.aprovarRH');
                Route::post('intermitente-fixo-prevista/export', [IntermitenteFixoPrevistaController::class, 'export'])->name('intermitente-fixo-prevista.excel')->middleware('can:planejamento_movimentacao_exibir_aba_mudanca_de_intermitente_para_fixo');
                Route::resource('intermitente-fixo-prevista', IntermitenteFixoPrevistaController::class, ['parameters' => ['intermitente-fixo-prevista' => 'intermitente_fixo_prevista']])
                    ->except(['create', 'destroy', 'show']);
            });

            Route::group(['as' => 'solicitacao_transferencia.'], function () {
                Route::get('centro-custo/{centrocusto}/gestor-responsavel', [TransferenciaPrevistaController::class, 'gestorResponsavel'])->name('centro-custo.gestor-responsavel');
                Route::post('transferencia-prevista/atualizacao-status', [TransferenciaPrevistaController::class, 'atualizacaoStatus'])->name('transferencia-prevista.atualizacaoStatus');
                Route::post('transferencia-prevista/atualizar', [TransferenciaPrevistaController::class, 'atualizar'])->name('atualizar')->middleware('can:planejamento_movimentacao_exibir_aba_transferencia');
                Route::put('transferencia-prevista/{transferenciaPrevista}/aprovar', [TransferenciaPrevistaController::class, 'aprovar'])->name('aprovar');
                Route::put('transferencia-prevista/{transferenciaPrevista}/aprovar-gestor-destino', [TransferenciaPrevistaController::class, 'aprovarGestorDestino'])->name('aprovarGestorDestino');
                Route::put('transferencia-prevista/{transferenciaPrevista}/aprovar-gestor-unico', [TransferenciaPrevistaController::class, 'aprovarGestorUnico'])->name('aprovarGestorUnico');
                Route::put('transferencia-prevista/{transferenciaPrevista}/aprovar-extra', [TransferenciaPrevistaController::class, 'aprovarExtra'])->name('aprovarExtra');
                Route::put('transferencia-prevista/{transferenciaPrevista}/aprovarrh', [TransferenciaPrevistaController::class, 'aprovarRH'])->name('aprovarRH');
                Route::post('transferencia-prevista/export', [TransferenciaPrevistaController::class, 'export'])->name('transferencia-prevista.excel')->middleware('can:planejamento_movimentacao_exibir_aba_transferencia');
                Route::resource('transferencia-prevista', TransferenciaPrevistaController::class, ['parameters' => ['transferencia-prevista' => 'transferencia_prevista']])
                    ->except(['create', 'destroy', 'show']);
            });

            // Rota raiz
            Route::get('/', [MovimentacaoController::class, 'index'])->name('index');
            Route::get('/lista-abas', [MovimentacaoController::class, 'listarAbas'])->name('listarAbas');
        });

        Route::group(['as' => 'mobilizacao.'], function () {
            Route::post('mobilizacao/export-excel', [MobilizacaoController::class, 'exportExcel'])->name('exportExcel')->middleware('can:planejamento_mobilizacao');
            Route::get('mobilizacao/pdf/{projeto}', [MobilizacaoController::class, 'geraPdf'])->name('geraPdf')->middleware('can:planejamento_mobilizacao');
            Route::get('mobilizacao/get-projetos', [MobilizacaoController::class, 'getProjetos'])->name('getProjetos')->middleware('can:planejamento_mobilizacao');
            Route::get('mobilizacao/seleciona-projeto/{projeto}', [MobilizacaoController::class, 'selecionaProjeto'])->name('seleciona-projeto')->middleware('can:planejamento_mobilizacao');
            Route::get('mobilizacao', [MobilizacaoController::class, 'index'])->name('index')->middleware('can:planejamento_mobilizacao');
        });
    });

    // Curriculos
    Route::group(['prefix' => 'curriculos'], function () {
        // Recrutamento
        Route::group(['as' => 'recrutamento.'], function () {
            // Recrutamento colocar depois Middleware
            Route::post('recrutamentos/export', [RecrutamentoController::class, 'export'])->name('recrutamentos.excel')->middleware('can:curriculos_recrutamento');
            // Lido
            Route::put('recrutamentos/{curriculo}/lido', [RecrutamentoController::class, 'marcaLido'])->name('recrutamentos.marcaLido')->middleware('can:curriculos_recrutamento');
            Route::post('recrutamentos/atualizar', [RecrutamentoController::class, 'atualizar'])->name('recrutamentos.atualizar')->middleware('can:curriculos_recrutamento');
            Route::resource('recrutamentos', RecrutamentoController::class)->middleware('can:curriculos_recrutamento')->except(['create', 'store']);
        });

        // Curriculo Seleção
        Route::group(['as' => 'curriculoselecao.'], function () {
            Route::post('curriculos-selecionados/atualizar', [CurriculosSelecionadosController::class, 'atualizar'])->name('curriculos-selecionados.atualizar');
            Route::get('curriculos-selecionados/{feedback}/selecionado', [CurriculosSelecionadosController::class, 'getCurriculo'])->name('curriculos-selecionados.getCurriculo');
            //        Route::put('curriculos-selecionados/{curriculo}/desclassificar', [\App\Http\Controllers\CurriculosSelecionadosController::class,'desclassificar'])->name('curriculos-selecionados.desclassificar');
            Route::put('modificaStatus', [CurriculosSelecionadosController::class, 'modificaStatus'])->name('curriculos-selecionados.modificaStatus');
            Route::get('curriculos-selecionados', [CurriculosSelecionadosController::class, 'index'])->name('curriculos-selecionados.index');
        });
    });

    // Entrevistas
    Route::group(['as' => 'entrevista.', 'prefix' => 'entrevistas'], function () {
        // Parecer de RH
        Route::group(['as' => 'parecer_rh.'], function () {
            Route::post('parecer_rh/export', [ParecerRhController::class, 'export'])->name('excel')->middleware('can:entrevista_parecer_rh');
            Route::post('parecer_rh/atualizar', [ParecerRhController::class, 'atualizar'])->name('atualizar')->middleware('can:entrevista_parecer_rh');
            Route::post('parecer_rh/ficha_pdf', [ParecerRhController::class, 'getFichaPdf'])->name('getFichaPdf')->middleware('can:entrevista_parecer_rh');
            Route::resource('parecer_rh', ParecerRhController::class)->middleware('can:entrevista_parecer_rh')->except(['create', 'destroy', 'show']);
        });

        // Parecer Rota Transporte
        Route::group(['as' => 'parecer_rota_transporte.'], function () {
            Route::post('parecer-rota/export', [ParecerRotaController::class, 'export'])->name('parecer_rota_transporte.excel')->middleware('can:entrevista_parecer_rota');
            Route::post('parecer-rota/atualizar', [ParecerRotaController::class, 'atualizar'])->name('atualizar')->middleware('can:entrevista_parecer_rota');
            Route::post('parecer-rota/ficha_pdf', [ParecerRotaController::class, 'getFichaPdf'])->name('parecer_rota_transporte.getFichaPdf')->middleware('can:entrevista_parecer_rota');
            Route::get('parecer-rota/{parecer_rota}/preview-whatsapp', [ParecerRotaController::class, 'previewWhatsapp'])->name('parecer_rota_transporte.previewWhatsapp')->middleware('can:entrevista_parecer_rota');
            Route::post('parecer-rota/{parecer_rota}/enviar-whatsapp', [ParecerRotaController::class, 'enviarWhatsapp'])->name('parecer_rota_transporte.enviarWhatsapp')->middleware('can:entrevista_parecer_rota');
            Route::resource('parecer-rota', ParecerRotaController::class, ['parameters' => ['parecer-rota' => 'parecer_rota']])->middleware('can:entrevista_parecer_rota')->except(['create', 'show']);
        });

        // Parecer Entrevista Técnica
        Route::group(['as' => 'parecer_entrevista_tecnica.'], function () {
            Route::post('parecer-entrevista-tecnica/export', [ParecerEntrevistaTecnicaController::class, 'export'])->name('parecer_entrevista_tecnica.excel')->middleware('can:entrevista_parecer_entrevista');
            Route::post('parecer-entrevista-tecnica/atualizar', [ParecerEntrevistaTecnicaController::class, 'atualizar'])->name('atualizar')->middleware('can:entrevista_parecer_entrevista');
            Route::post('parecer-entrevista-tecnica/ficha_pdf', [ParecerEntrevistaTecnicaController::class, 'getFichaPdf'])->name('parecer_entrevista_tecnica.getFichaPdf')->middleware('can:entrevista_parecer_entrevista');
            Route::resource('parecer-entrevista-tecnica', ParecerEntrevistaTecnicaController::class, ['parameters' => ['parecer-entrevista-tecnica' => 'entrevista_tecnica']])->middleware('can:entrevista_parecer_entrevista')->except(['create', 'destroy', 'show']);
        });

        // Parecer Entrevista Técnica
        Route::group(['as' => 'parecer_teste_pratico.'], function () {
            Route::post('parecer-teste-pratico/export', [ParecerTestePraticoController::class, 'export'])->name('parecer_teste_pratico.excel')->middleware('can:entrevista_parecer_teste_pratico');
            Route::post('parecer-teste-pratico/atualizar', [ParecerTestePraticoController::class, 'atualizar'])->name('atualizar')->middleware('can:entrevista_parecer_teste_pratico');
            Route::post('parecer-teste-pratico/ficha_pdf', [ParecerTestePraticoController::class, 'getFichaPdf'])->name('parecer_teste_pratico.getFichaPdf')->middleware('can:entrevista_parecer_teste_pratico');
            Route::resource('parecer-teste-pratico', ParecerTestePraticoController::class)->middleware('can:entrevista_parecer_teste_pratico')->except(['create', 'destroy', 'show']);
        });

        // Entrevista Rh Cliente
        Route::group(['as' => 'entrevista_rh_cliente.'], function () {
            Route::get('entrevista-rh/export', [EntrevistaRhClienteController::class, 'export'])->name('excel')->middleware('can:entrevista_rh_cliente');
            Route::get('entrevista-rh/curriculo/{recrutamento}', [RecrutamentoController::class, 'show'])->name('entrevista_rh_cliente.curriculo')->middleware('can:entrevista_rh_cliente');
            Route::post('entrevista-rh/atualizar', [EntrevistaRhClienteController::class, 'atualizar'])->name('atualizar')->middleware('can:entrevista_rh_cliente');
            Route::resource('entrevista-rh', EntrevistaRhClienteController::class, ['parameters' => ['entrevista-rh' => 'parecer_rh']])->middleware('can:entrevista_rh_cliente')->except(['create', 'destroy', 'show']);
        });

        // Entrevista GESTOR
        Route::group(['as' => 'entrevista_gestor_cliente.'], function () {
            Route::get('entrevista-gestor/export', [EntrevistaGestorController::class, 'export'])->name('excel')->middleware('can:entrevista_gestor_cliente');
            Route::get('entrevista-gestor/curriculo/{recrutamento}', [RecrutamentoController::class, 'show'])->name('entrevista_gestor_cliente.curriculo')->middleware('can:entrevista_gestor_cliente');
            Route::post('entrevista-gestor/atualizar', [EntrevistaGestorController::class, 'atualizar'])->name('atualizar')->middleware('can:entrevista_gestor_cliente');
            Route::resource('entrevista-gestor', EntrevistaGestorController::class, ['parameters' => ['entrevista-rh' => 'parecer_rh']])->middleware('can:entrevista_gestor_cliente')->except(['create', 'destroy', 'show']);
        });

        // Entrevista Resultado Integrado
        Route::group(['as' => 'resultado-integrado.'], function () {
            Route::get('resultado-integrado/ficha/{feedback}', [ResultadoIntegradoController::class, 'getFichaPdf'])->name('resultado_integrado.getFichapdf')->middleware('can:entrevista_resultado_integrado');

            Route::post('resultado-integrado/export', [ResultadoIntegradoController::class, 'export'])->name('resultado_integrado.excel')->middleware('can:entrevista_resultado_integrado');
            Route::post('resultado-integrado/atualizar', [ResultadoIntegradoController::class, 'atualizar'])->name('resultado_integrado.atualizar')->middleware('can:entrevista_resultado_integrado');
            //            Route::get('resultado-integrado/ficha/{resultado}', [\App\Http\Controllers\ResultadoIntegradoController::class, 'getFichaPdf'])->name('resultado_integrado.getFichapdf')->middleware('can:entrevista_resultado_integrado');
            Route::resource('resultado-integrado', ResultadoIntegradoController::class)->middleware('can:entrevista_resultado_integrado')->except(['create', 'destroy', 'show']);
        });
    });

    // Controle de Exames
    Route::group(['as' => 'controle_exames.'], function () {
        Route::get('controle-exames-resultado/anexo/{arquivo}', [ControleExameController::class, 'anexoShow'])->name('anexo-show');
        Route::get('controle-exames-resultado/anexoDownload/{arquivo}', [ControleExameController::class, 'download'])->name('anexo-download');
        Route::delete('controle-exames-resultado/anexo/{arquivo}', [ControleExameController::class, 'anexoDelete'])->name('anexo-delete');
        Route::post('controle-exames-resultado/uploadAnexos', [ControleExameController::class, 'uploadAnexos'])->name('.upload-anexos');

        Route::get('controle-exames/ficha-encaminhamento/{exame}/{token}', [ControleExameController::class, 'getFichaPdf'])->name('pdf');
        Route::post('controle-exames/enviar-ficha-para-assinatura', [ControleExameController::class, 'enviarFichaParaAssinatura'])->name('enviarFichaParaAssinatura')->middleware('assinatura.digital.habilitada');
        Route::get('controle-exames/carregaResposta', [ControleExameController::class, 'carregaResposta'])->name('carregaResposta');
        Route::get('controle-exames/resultado/{exame}', [ControleExameController::class, 'getResultado'])->name('getResultado');
        Route::post('controle-exames/salvaResultado', [ControleExameController::class, 'salvaResultado'])->name('salvaResultado');
        Route::put('controle-exames/salvaResultado/{resultado}', [ControleExameController::class, 'updateResultado'])->name('updateResultado');
        Route::match(['post', 'put'], 'controle-exames/salvaUpdate', [ControleExameController::class, 'salvaUpdate'])->name('salvaUpdate');
        Route::post('controle-exames/reenviar-encaminhamento', [ControleExameController::class, 'reenviarEncaminhamento'])
            ->name('reenviarEncaminhamento')
            ->middleware(['can:admissao_controle_exames', 'throttle:controle-exames-reenviar']);
        Route::post('controle-exames/atualizar', [ControleExameController::class, 'atualizar'])->name('atualizar');
        Route::get('controle-exames', [ControleExameController::class, 'index'])->name('index');
    });

    // Menu Admissão
    Route::group(['as' => 'admissao.'], function () {
        Route::group(['as' => 'cih.', 'prefix' => 'apontamento'], function () {
            // anexo
            Route::post('cih/uploadAnexos', [CihController::class, 'uploadAnexos'])->name('cih.upload-anexos');
            Route::get('cih/anexo/{arquivo}', [CihController::class, 'anexoShow'])->name('cih.anexo-show');
            Route::get('cih/anexoDownload/{arquivo}', [CihController::class, 'download'])->name('cih.anexo-download');
            Route::delete('cih/anexo/{arquivo}', [CihController::class, 'anexoDelete'])->name('cih.anexo-delete');

            Route::post('cih/gerapdf', [CihController::class, 'relatorioPdf'])->name('relatorioPdf'); // manter essa rota antes do resource
            Route::post('cih/export', [CihController::class, 'export'])->name('export'); // manter essa rota antes do resource
            Route::post('cih/atualizar', [CihController::class, 'atualizar'])->name('atualizar'); // manter essa rota antes do resource
            Route::put('cih/aprovar/{cih}', [CihController::class, 'aprovar'])->name('aprovar'); // manter essa rota antes do resource
            Route::resource('cih', CihController::class)->middleware('can:admissao_cih')->except(['create', 'destroy', 'show', 'update']);
        });
        Route::group(['as' => 'intermitente.', 'prefix' => 'apontamento'], function () {
            // anexo
            Route::post('intermitente/uploadAnexos', [IntermitenteController::class, 'uploadAnexos'])->name('intermitente.upload-anexos');
            Route::get('intermitente/anexo/{arquivo}', [IntermitenteController::class, 'anexoShow'])->name('intermitente.anexo-show');
            Route::get('intermitente/anexoDownload/{arquivo}', [IntermitenteController::class, 'download'])->name('intermitente.anexo-download');
            Route::delete('intermitente/anexo/{arquivo}', [IntermitenteController::class, 'anexoDelete'])->name('intermitente.anexo-delete');

            Route::post('intermitente/prorrogacao', [IntermitenteController::class, 'storeProrrogacao'])->name('storeProrrogacao'); // manter essa rota antes do resource
            Route::put('intermitente/encerrar-convocacao/{id}', [IntermitenteController::class, 'encerrarConvocacao'])->name('storeEncerrarConvocacao'); // manter essa rota antes do resource
            Route::get('intermitente/prorrogacao/{id}/editar', [IntermitenteController::class, 'editProrrogacao'])->name('editProrrogacao'); // manter essa rota antes do resource
            Route::get('intermitente/{id}/treinamentos', [IntermitenteController::class, 'treinamentosColaborador'])->name('treinamentosColaborador'); // manter essa rota antes do resource
            Route::post('intermitente/export', [IntermitenteController::class, 'export'])->name('export'); // manter essa rota antes do resource
            Route::post('intermitente/atualizar', [IntermitenteController::class, 'atualizar'])->name('atualizar'); // manter essa rota antes do resource
            Route::post('intermitente/storeTipo', [IntermitenteController::class, 'storeTipo'])->name('storeTipo'); // manter essa rota antes do resource
            Route::put('intermitente/tipo/ativa-desativa/{tipo}', [IntermitenteController::class, 'ativaDesativa'])->name('ativaDesativa');
            Route::get('intermitente/tipo/editar/{tipo}', [IntermitenteController::class, 'editarTipo'])->name('editarTipo');
            Route::put('intermitente/aprovar/{intermitente}', [IntermitenteController::class, 'aprovar'])->name('aprovar'); // manter essa rota antes do resource
            Route::resource('intermitente', IntermitenteController::class)->middleware('can:admissao_intermitente')->except(['create', 'destroy', 'show', 'update']);
        });

        Route::group(['as' => 'preadm.', 'prefix' => 'preadmissao'], function () {
            Route::post('atualizar', [PreAdmissaoController::class, 'atualizar'])->name('atualizar'); // manter essa rota antes do resource
            Route::get('/{feedback}', [PreAdmissaoController::class, 'show'])->name('show');
            Route::get('finalizar/{feedback}', [PreAdmissaoController::class, 'showFinalizar'])->name('showFinalizar');
            Route::get('/editar/{feedback}', [PreAdmissaoController::class, 'edit'])->name('edit');
            Route::post('/enviar-email', [PreAdmissaoController::class, 'enviarEmail'])->name('enviarEmail');
            Route::post('/finalizar-encaminhar', [PreAdmissaoController::class, 'finalizarEncaminhar'])->name('finalizarEncaminhar');
            Route::get('/', [PreAdmissaoController::class, 'index'])->name('index');
        });

        Route::group(['prefix' => 'admissao'], function () {
            Route::post('/export', [AdmissaoController::class, 'export'])->name('admissao.excel');
            Route::post('/cadastra-massa', [AdmissaoController::class, 'cadastraMassa'])->name('admissao.cadastraMassa');
            Route::post('/busca-cpf', [AdmissaoController::class, 'buscaCPF'])->name('admissao.buscaCPF');
            Route::get('/{fc_token}/pdf', [AdmissaoController::class, 'getFichaPdf'])->name('admissao.getFichapdf');
            // Anexos
            Route::post('/uploadAnexos', [AdmissaoController::class, 'uploadAnexos'])->name('admissao.upload-anexos');
            Route::get('/anexo/{arquivo}/base64', [AdmissaoController::class, 'anexoShowBase64'])->name('admissao.anexo-show-base64');
            Route::get('/anexo/{arquivo}', [AdmissaoController::class, 'anexoShow'])->name('admissao.anexo-show');
            Route::get('/anexoDownload/{arquivo}', [AdmissaoController::class, 'download'])->name('admissao.anexo-download');
            Route::delete('/anexo/{arquivo}', [AdmissaoController::class, 'anexoDelete'])->name('admissao.anexo-delete');

            Route::get('/listSelects', [AdmissaoController::class, 'listSelects'])->name('admissao.listSelects')->middleware('can:admissao_processo'); // manter essa rota antes do resource
            Route::get('/tipos_dependentes', [AdmissaoController::class, 'getTiposDependentes'])->name('admissao.tiposDependentes'); // get tipos de dependentes
            Route::post('/atualizar', [AdmissaoController::class, 'atualizar'])->name('admissao.atualizar')->middleware('can:admissao_processo'); // manter essa rota antes do resource
            Route::get('/script', [AdmissaoController::class, 'script'])->name('admissao.script')->middleware('can:admissao_processo'); // manter essa rota antes do resource

            Route::get('/import', [AdmissaoController::class, 'import'])->name('admissao.import')->middleware('can:admissao_importacao');
            Route::post('/import', [AdmissaoController::class, 'importUpload'])->name('admissao.import.upload')->middleware('can:admissao_importacao');

            Route::get('/colunas-tabela-processo', [AdmissaoController::class, 'getColunasTabela'])->name('admissao.colunas-tabela-processo');
            Route::put('/colunas-tabela-processo', [AdmissaoController::class, 'atualizarColunasTabela'])->name('admissao.atualizarColunasTabela');

            // Demissao Avulsa via privilegio
            Route::get('/dados-demitido-via-privilegio', [AdmissaoController::class, 'getDadosDemitidoViaPrivilegio'])->name('admissao.getDadosDemitidoViaPrivilegio')->middleware('can:privilegio_processo_demitir');
            Route::post('/demitir-via-privilegio', [AdmissaoController::class, 'demitirViaPrivilegio'])->name('admissao.demitirViaPrivilegio')->middleware('can:privilegio_processo_demitir');

            Route::resource('admissao', AdmissaoController::class)->middleware('can:admissao_processo');

            Route::group(['as' => 'documentos.', 'prefix' => 'documentos'], function () {

                Route::group(['as' => 'cartaoferta.', 'prefix' => 'carta-oferta', 'middleware' => ['can:admissao_documentos_carta_oferta']], function () {
                    Route::post('atualizar', [CartaOfertaGerencialController::class, 'atualizar'])->name('atualizar'); // manter essa rota antes do resource
                    Route::get('buscar-curriculos', [CartaOfertaGerencialController::class, 'buscarCurriculos'])->name('buscarCurriculos');
                    Route::post('criar', [CartaOfertaGerencialController::class, 'criar'])->name('criar');
                    Route::put('responder', [CartaOfertaGerencialController::class, 'responder'])->name('responder')->middleware('can:admissao_documentos_carta_oferta_aprova_reprova');
                    Route::post('/enviar-para-assinatura', [CartaOfertaGerencialController::class, 'enviarParaAssinatura'])->name('enviarParaAssinatura')->middleware('assinatura.digital.habilitada');
                    Route::post('{token}/integra-sgi', [CartaOfertaGerencialController::class, 'requestSgi'])->name('integraSgi');
                    Route::get('/', [CartaOfertaGerencialController::class, 'index'])->name('index');
                });
            });
        });
    });

    Route::group(['as' => 'posadmissao.'], function () {
        Route::post('posadmissao/atualizar', [PosAdmissaoController::class, 'atualizar'])->name('posadmissao.atualizar')->middleware('can:admissao_pos_admissao'); // manter essa rota antes do resource
        Route::put('posadmissao/desmobilizar', [PosAdmissaoController::class, 'desmobilizar'])->name('posadmissao.desmobilizar')->middleware('can:admissao_pos_admissao'); // manter essa rota antes do resource
        Route::post('posadmissao/entrevistar', [PosAdmissaoController::class, 'entrevistar'])->name('posadmissao.entrevistar'); // manter essa rota antes do resource
        Route::put('posadmissao/entrevistar/{entrevista}', [PosAdmissaoController::class, 'entrevistarUpdate'])->name('posadmissao.entrevistarUpdate'); // manter essa rota antes do resource
        Route::post('posadmissao/demitir', [PosAdmissaoController::class, 'demitir'])->name('posadmissao.demitir')->middleware('can:admissao_pos_admissao'); // manter essa rota antes do resource
        Route::get('posadmissao/demitir/pdf/{publicId}', [PosAdmissaoController::class, 'demissaoPdf'])->name('posadmissao.demissaoPdf')->middleware('can:admissao_pos_admissao'); // manter essa rota antes do resource
        Route::post('posadmissao/export', [PosAdmissaoController::class, 'export'])->name('posadmissao.excel')->middleware('can:admissao_pos_admissao');
        Route::put('posadmissao/remover-demissao', [PosAdmissaoController::class, 'removerDemissao'])->middleware('can:privilegio_gestao_rh');
        Route::resource('posadmissao', PosAdmissaoController::class, ['parameters' => ['posadmissao' => 'admissao']])->middleware('can:admissao_pos_admissao')->except(['create', 'destroy', 'show']);
    });

    Route::group(['as' => 'historico.', 'prefix' => 'historico'], function () {
        Route::post('/atualizar', [HistoricoController::class, 'atualizar'])->middleware('can:admissao_historico')->name('atualizar'); // manter essa rota antes do resource
        Route::get('/{feedback}', [HistoricoController::class, 'show'])->middleware('can:admissao_historico')->name('show')->whereNumber('feedback');
        Route::post('/{feedback}', [HistoricoController::class, 'storeMedidas'])->middleware('can:admissao_historico')->name('storeMedidas')->whereNumber('feedback');
        Route::put('/{feedback}', [HistoricoController::class, 'updateMedidas'])->middleware('can:admissao_historico')->name('updateMedidas')->whereNumber('feedback');
        Route::get('/', [HistoricoController::class, 'index'])->name('index')->middleware('can:admissao_historico'); // manter essa rota antes do resource

        // Rotas Medidas Administrativas
        Route::group(['as' => 'medidas-administrativas.', 'prefix' => 'medidas-administrativas'], function () {
            Route::get('/anexo/{arquivo}', [MedidasAdministrativasController::class, 'anexoShow'])->middleware('can:admissao_historico')->name('anexo-show');
            Route::get('/anexoDownload/{arquivo}', [MedidasAdministrativasController::class, 'download'])->middleware('can:admissao_historico')->name('anexo-download');
            Route::delete('/anexo/{arquivo}', [MedidasAdministrativasController::class, 'anexoDelete'])->middleware('can:admissao_historico')->name('anexo-delete');
            Route::post('/uploadAnexos', [MedidasAdministrativasController::class, 'uploadAnexos'])->middleware('can:admissao_historico')->name('upload-anexos');
            Route::put('/remover-medida-administrativa', [MedidasAdministrativasController::class, 'removerMedidaAdministrativa'])->name('remover-medida-administrativa');
            Route::get('/{publicId}/pdf', [MedidasAdministrativasController::class, 'medidasAdministrativasPDF'])->middleware('can:admissao_historico')->name('pdfMedidasAdministrativas');
            Route::post('/enviar-para-assinatura', [MedidasAdministrativasController::class, 'enviarMedidaParaAssinatura'])->middleware('can:admissao_historico')->name('enviarParaAssinatura')->middleware('assinatura.digital.habilitada');
        });

        // Rotas Afastamento Historico
        Route::group(['as' => 'afastamento-historico.', 'prefix' => 'afastamento-historico'], function () {
            Route::get('/anexo/{arquivo}', [AfastamentoController::class, 'anexoShow'])->name('anexo-show');
            Route::get('/anexoDownload/{arquivo}', [AfastamentoController::class, 'download'])->name('anexo-download');
            Route::delete('/anexo/{arquivo}', [AfastamentoController::class, 'anexoDelete'])->name('anexo-delete');
            Route::post('/uploadAnexos', [AfastamentoController::class, 'uploadAnexos'])->name('.upload-anexos');
            Route::post('/', [AfastamentoController::class, 'store'])->name('store-afastamento')->middleware('can:admissao_historico_aba_afastamento');
            Route::get('/{feedback}', [AfastamentoController::class, 'show'])->name('show-afastamento')->middleware('can:admissao_historico_aba_afastamento');
            Route::post('/{feedback}', [AfastamentoController::class, 'store'])->name('store-afastamento')->middleware('can:admissao_historico_aba_afastamento');
            Route::put('/{feedback}', [AfastamentoController::class, 'update'])->name('update-afastamento')->middleware('can:admissao_historico_aba_afastamento');
        });

        // Avaliação de Experiência: gerar link (individual, mesma regra do relatório)
        Route::post('avaliacao-experiencia/{feedbackId}/gerar-link', [HistoricoController::class, 'gerarLinkAvaliacaoExperiencia'])->name('avaliacao-experiencia.gerar-link')->middleware('can:admissao_historico_aba_avaliacao_noventa_dias')->whereNumber('feedbackId');

        // Rotas Formulario Noventa Dias
        Route::group(['as' => 'formulario-noventa-dias.', 'prefix' => 'formulario-noventa-dias'], function () {
            Route::post('/{feedback}', [HistoricoController::class, 'storeFormularioNoventaDias'])->middleware('can:admissao_historico')->name('storeNoventaDias');
            Route::get('/{quantidade_avaliacao}/{feedback_id}/pdf', [HistoricoController::class, 'formularioNoventaDiasPDF'])->middleware('can:admissao_historico')->name('formularioNoventaDiasPDF');
        });

        // Rotas DOSSIE (rotas específicas antes das com parâmetro, igual medidas-administrativas)
        Route::group(['as' => 'dossie.', 'prefix' => 'dossie', 'middleware' => 'can:admissao_historico_aba_dossie'], function () {
            Route::post('/uploadAnexos', [DossieController::class, 'uploadAnexos'])->name('upload-anexos');
            Route::post('/uploadFotoTres', [DossieController::class, 'uploadFotoTres'])->name('upload-foto-tres');
            Route::get('/anexo/{arquivo}', [DossieController::class, 'anexoShow'])->name('anexo-show');
            Route::get('/anexoDownload/{arquivo}', [DossieController::class, 'download'])->name('anexo-download');
            Route::delete('/anexo/{arquivo}', [DossieController::class, 'anexoDelete'])->name('anexo-delete');
            Route::post('enviar-para-assinatura', [DossieController::class, 'enviarParaAssinatura'])->name('enviarParaAssinatura')->middleware('assinatura.digital.habilitada');
            Route::post('/{feedback}', [DossieController::class, 'store'])->name('store');
            Route::get('/{feedback}', [DossieController::class, 'show'])->name('show');
            Route::get('/{tipo_modelo}/{publicId}', [DossieController::class, 'downloadModelo'])->name('downloadModelo');
        });

        // Rotas Avaliacao Anual
        Route::group(['as' => 'avaliacao-anual.', 'prefix' => 'avaliacao-anual'], function () {
            Route::get('/{feedback}', [AvaliacaoAnualFeedbackController::class, 'show'])->name('showAvaliacaoAnual');
            Route::post('/{feedback}', [AvaliacaoAnualFeedbackController::class, 'store'])->name('storeAvaliacaoAnual');
            Route::get('/{quantidade_avaliacao}/{feedback_id}/pdf', [AvaliacaoAnualFeedbackController::class, 'avaliacaoAnualPDF'])->name('avaliacaoAnualPDF');
        });

        // Rotas Ferias e listagem Afastamento
        Route::group(['as' => 'ferias.', 'prefix' => 'ferias'], function () {
            Route::get('/{feedback}', [FeriasFeedbackController::class, 'show'])->name('showFeriasFeedback');
            Route::post('/{feedback}', [FeriasFeedbackController::class, 'store'])->name('storeFeriasFeedback');
            Route::get('/{id}/{feedback_id}/pdf', [FeriasFeedbackController::class, 'feriasPDF'])->name('feriasPDF');
        });

        // Rotas Afastamento
        Route::group(['as' => 'afastamento.', 'prefix' => 'afastamento'], function () {
            Route::post('/{feedback}', [AfastamentoFeedbackController::class, 'store'])->name('storeAfastamentoFeedback');
            Route::get('/{id}/{feedback_id}/pdf', [AfastamentoFeedbackController::class, 'afastamentoPDF'])->name('afastamentoPDF');
        });

        Route::group(['as' => 'beneficio.', 'prefix' => 'beneficio'], function () {
            Route::get('/{feedback}', [BeneficioController::class, 'showBeneficio'])->name('showBeneficio');
            Route::post('/{feedback}', [BeneficioController::class, 'storeBeneficio'])->middleware('can:admissao_historico')->name('storeBeneficio');
        });

        Route::get('/cih/{feedback}', [CihController::class, 'atualizarHistorico'])->middleware('can:admissao_historico')->name('atualizarHistorico');

        Route::group(['as' => 'promocao.', 'prefix' => 'promocao'], function () {
            Route::get('/atualizar/{feedback}', [PromocaoFeedbackController::class, 'atualizar'])->name('atualizarPromocao'); // manter essa rota antes do resource
            Route::post('/{feedback}', [PromocaoFeedbackController::class, 'store'])->name('storePromocao');
        });

        Route::group(['as' => 'meta.', 'prefix' => 'meta'], function () {
            Route::get('/atualizar/{feedback}', [MetasFeedbackController::class, 'atualizar'])->name('atualizarMeta'); // manter essa rota antes do resource
            Route::post('/{feedback}', [MetasFeedbackController::class, 'store'])->name('storeMeta');
        });

        Route::group(['as' => 'feedbackhistorico.', 'prefix' => 'feedback-historico'], function () {
            Route::get('/atualizar/{feedback_id}', [FeedbackHistoricoController::class, 'atualizar'])->name('atualizar'); // manter essa rota antes do resource
            Route::post('/{feedback}', [FeedbackHistoricoController::class, 'store'])->name('store');
        });

        Route::group(['as' => 'logshistorico.', 'prefix' => 'log-historico'], function () {
            Route::post('/atualizar', [LogsHistoricoController::class, 'atualizar'])->name('atualizarLog'); // manter essa rota antes do resource
        });
    });
    // Fim Menu Admissao

    // Componente Etapa Classifica e desclassifica
    Route::group(['as' => 'etapa.'], function () {
        //        Route::get('etapa/{curriculo}/selecionado', 'CurriculosSelecionadosController@getCurriculo')->name('etapa.getCurriculo');
        Route::post('etapa/{feedback}/desclassificar', [EtapasController::class, 'desclassificar'])->name('etapa.desclassificar');
        Route::post('etapa/{feedback}/classificar', [EtapasController::class, 'classificar'])->name('etapa.classificar');
    });

    // TREINAMENTOS
    Route::group(['as' => 'treinamentos.'], function () {
        // anexo
        Route::post('treinamento-evento/uploadAnexos', [TreinamentoEventoController::class, 'uploadAnexos'])->name('treinamento-evento.upload-anexos');
        Route::get('treinamento-evento/anexo/{arquivo}', [TreinamentoEventoController::class, 'anexoShow'])->name('treinamento-evento.anexo-show');
        Route::get('treinamento-evento/anexoDownload/{arquivo}', [TreinamentoEventoController::class, 'download'])->name('treinamento-evento.anexo-download');
        Route::delete('treinamento-evento/anexo/{arquivo}', [TreinamentoEventoController::class, 'anexoDelete'])->name('treinamento-evento.anexo-delete');

        Route::get('controle-exames-resultado/anexo/{arquivo}', [ControleExameController::class, 'anexoShow'])->name('anexo-show');
        Route::get('controle-exames-resultado/anexoDownload/{arquivo}', [ControleExameController::class, 'download'])->name('anexo-download');
        Route::delete('controle-exames-resultado/anexo/{arquivo}', [ControleExameController::class, 'anexoDelete'])->name('anexo-delete');
        Route::post('controle-exames-resultado/uploadAnexos', [ControleExameController::class, 'uploadAnexos'])->name('.upload-anexos');

        // Enviar para Revisao — FAT: URL assinada + permissão de carteira (não passa pelo Cloud)
        Route::post('treinamento/uploadAnexos', [TreinamentoController::class, 'uploadAnexos'])->name('treinamento.upload-anexos');
        Route::get('treinamento/anexo/{arquivo}', [TreinamentoController::class, 'anexoShow'])->name('treinamento.anexo-show')->middleware(['signed:relative', 'can:treinamento_carteira-etiquetas'])->where('arquivo', '.*');
        Route::get('treinamento/anexoDownload/{arquivo}', [TreinamentoController::class, 'download'])->name('treinamento.anexo-download')->middleware(['signed:relative', 'can:treinamento_carteira-etiquetas'])->where('arquivo', '.*');
        Route::delete('treinamento/anexo/{arquivo}', [TreinamentoController::class, 'anexoDelete'])->name('treinamento.anexo-delete')->middleware(['signed:relative', 'can:treinamento_carteira-etiquetas'])->where('arquivo', '.*');

        Route::post('treinamento/enviar-carteira', [TreinamentoController::class, 'enviarCarteiraEmail']);
        Route::post('treinamento/carteiras', [TreinamentoController::class, 'carteiraPdf'])->name('carteiraPdf');
        Route::post('treinamento/export', [TreinamentoController::class, 'export'])->name('excel');
        Route::post('treinamento/atualizar', [TreinamentoController::class, 'atualizar'])->name('atualizar');
        Route::post('treinamento/vencimentos-por-padrao', [TreinamentoController::class, 'vencimentosPorPadrao'])->name('vencimentos-por-padrao');

        Route::get('treinamento/vencimentos', [TreinamentoController::class, 'vencimentos'])->name('vencimentos');

        Route::post('treinamento/proximovencimento', [TreinamentoController::class, 'treinamentoProximoVencimento'])->name('vencimentoTreinamento');
        Route::get('treinamento/proximovencimento', [TreinamentoController::class, 'treinamentoProximoVencimento'])->name('vencimentoTreinamento');
        Route::post('treinamento/salvar-massa', [TreinamentoController::class, 'storeMassa'])->name('storeMassa');
        Route::post('treinamento/desmarcar-treinamento-realizado', [TreinamentoController::class, 'desmarcarTreinamentoRealizado'])->name('desmarcar-treinamento-realizado');
        Route::post('treinamento/atualizar-vencimento', [TreinamentoController::class, 'atualizarVencimento'])->name('atualizar-vencimento');

        Route::get('treinamento/import', [ImportacaoTreinamentoController::class, 'index'])
            ->name('import')
            ->middleware('can:treinamento_importacao');
        Route::get('treinamento/import/modelo', [ImportacaoTreinamentoController::class, 'downloadModelo'])
            ->name('import.modelo')
            ->middleware('can:treinamento_importacao');
        Route::get('treinamento/import/historico', [ImportacaoTreinamentoController::class, 'historico'])
            ->name('import.historico')
            ->middleware('can:treinamento_importacao');
        Route::get('treinamento/import/historico/{importacao}/csv/{tipo}', [ImportacaoTreinamentoController::class, 'downloadCsv'])
            ->name('import.historico.csv')
            ->where(['importacao' => '[0-9]+', 'tipo' => 'sucesso|erro'])
            ->middleware('can:treinamento_importacao');
        Route::post('treinamento/import', [ImportacaoTreinamentoController::class, 'upload'])
            ->name('import.upload')
            ->middleware('can:treinamento_importacao');

        // whereNumber: evita GET /treinamento/carteiras cair em show() com id="carteiras" → 404
        Route::resource('treinamento', TreinamentoController::class)
            ->middleware('can:treinamento_carteira-etiquetas')
            ->whereNumber('treinamento')->except(['create', 'destroy', 'show']);
    });

    // PORTARIA
    Route::group(['as' => 'portaria.'], function () {
        Route::post('portaria/atualizar', [PortariaController::class, 'atualizar'])->name('atualizar');
        Route::post('portaria/pdf', [PortariaController::class, 'pdf'])->name('pdf');
        Route::post('portaria/export', [PortariaController::class, 'export'])->name('export');
        Route::get('portaria/{resultado}', [PortariaController::class, 'edit'])->name('edit');
        Route::put('portaria/{resultado}', [PortariaController::class, 'update'])->name('update');
        Route::get('portaria', [PortariaController::class, 'index'])->name('index')->middleware('can:treinamento_portaria');
    });

    // CERTIFICADO
    Route::group(['as' => 'certificados.'], function () {
        // Enviar para Revisao
        Route::post('certificado/atualizar', [CertificadoController::class, 'atualizar'])->name('atualizar');

        Route::post('certificado/pdf', [CertificadoController::class, 'certificadoPdf'])->name('certificadoPdf');
        Route::resource('certificado', CertificadoController::class)->middleware('can:treinamento_certificado')->except(['create', 'destroy', 'show', 'update']);
    });

    // Cloud
    Route::group(['as' => 'cloud.'], function () {
        Route::get('cloud/atualizar/{cloud}/{id?}', [CloudController::class, 'atualizar'])->name('cloud.atualizar')->middleware('can:cloud'); // manter essa rota antes do resource
        Route::get('cloud/editar/pasta/{item}', [CloudController::class, 'editarPasta'])->name('cloud.editarPasta')->middleware('can:cloud'); // manter essa rota antes do resource
        Route::get('cloud/anexo/{arquivo}', [CloudController::class, 'anexoShow'])->name('anexo-show')->middleware(['signed:relative', 'can:cloud'])->where('arquivo', '.*');
        Route::get('cloud/anexoDownload/{arquivo}', [CloudController::class, 'download'])->name('anexo-download')->middleware(['signed:relative', 'can:cloud'])->where('arquivo', '.*');
        Route::delete('cloud/anexo/{arquivo}', [CloudController::class, 'anexoDelete'])->name('anexo-delete')->middleware(['signed:relative', 'can:cloud'])->where('arquivo', '.*');
        Route::get('cloud/{slug}/resolver-path', [CloudController::class, 'resolverPath'])->name('cloud.resolverPath')->middleware('can:cloud');
        Route::get('cloud/{slug}/buscar', [CloudController::class, 'buscar'])->name('cloud.buscar')->middleware('can:cloud');
        Route::get('cloud/{id}/{titulo}', [CloudController::class, 'redirectLegacy'])->name('cloud.single.legacy')->middleware('can:cloud');
        Route::resource('cloud', CloudController::class)
            ->except(['create', 'destroy', 'show', 'update'])
            ->middleware('can:cloud');
        Route::get('cloud/{slug}', [CloudController::class, 'getSingle'])->name('cloud.single')->middleware('can:cloud');

        Route::group(['as' => 'cadastro.', 'prefix' => 'clouds'], function () {
            Route::get('cadastro', [CloudController::class, 'indexCadastro'])->name('indexCadastro'); //                ->middleware('can:cloud_cadastro')
            Route::post('cadastro/atualizar', [CloudController::class, 'listarClouds'])->name('listarClouds'); //                ->middleware('can:cloud_cadastro')
            Route::post('cadastro', [CloudController::class, 'storeCloud'])->name('storeCloud'); //                ->middleware('can:cloud_cadastro')
            Route::get('cadastro/grupos/{grupocloud}/usuarios', [CloudController::class, 'usuariosDoGrupo'])->name('usuariosDoGrupo'); //                ->middleware('can:cloud_cadastro')
            Route::get('cadastro/{cloud}/editar', [CloudController::class, 'edit'])->name('edit'); //                ->middleware('can:cloud_cadastro')

            Route::put('cadastro/{cloud}', [CloudController::class, 'updateCloud'])->name('updateCloud'); //                ->middleware('can:cloud_cadastro')

            Route::put('cadastro/{cloud}/ativa-desativa', [CloudController::class, 'ativaDesativa'])->name('ativaDesativa'); //                ->middleware('can:cloud_cadastro')
        });

        Route::group(['as' => 'configuracoes.', 'prefix' => 'clouds'], function () {
            Route::post('configuracoes/atualizar', [CloudConfiguracaoController::class, 'atualizar'])->name('atualizar')->middleware('can:cloud_configuracoes');
            Route::resource('configuracoes', CloudConfiguracaoController::class, ['parameters' => ['configuracoes' => 'grupocloud']])
                ->middleware('can:cloud_configuracoes')->except(['create', 'show']);
        });
    });

    // itens Cloud
    Route::group(['as' => 'itenscloud.'], function () {
        // Enviar para Revisao
        Route::post('itenscloud/enviar-para-revisao', [ItensCloudController::class, 'enviarRevisao']);
        // Enviar para Aprovação
        Route::post('itenscloud/enviar-para-aprovacao', [ItensCloudController::class, 'enviarAprovacao']);

        // ANEXO DE ITENS
        Route::post('itenscloud/uploadAnexos', [ItensCloudController::class, 'uploadAnexos'])->name('upload-anexos');
        Route::post('itenscloud/uploadAtualizarAnexos', [ItensCloudController::class, 'uploadAtualizarAnexos'])->name('uploadAtualizarAnexos');
        Route::post('itenscloud/multipart/iniciar', [CloudMultipartUploadController::class, 'iniciar'])->name('multipart.iniciar');
        Route::post('itenscloud/multipart/assinar-parte', [CloudMultipartUploadController::class, 'assinarParte'])->name('multipart.assinar-parte');
        Route::post('itenscloud/multipart/parte', [CloudMultipartUploadController::class, 'receberParte'])->name('multipart.parte');
        Route::post('itenscloud/multipart/completar', [CloudMultipartUploadController::class, 'completar'])->name('multipart.completar');
        Route::post('itenscloud/multipart/abortar', [CloudMultipartUploadController::class, 'abortar'])->name('multipart.abortar');

        Route::post('itenscloud/mover/{item}', [ItensCloudController::class, 'moverArquivo']);
        Route::post('itenscloud/mover-varios', [ItensCloudController::class, 'moverVarios']);
        Route::get('itenscloud/estrutura-mover/{cloud}/{id?}', [ItensCloudController::class, 'moverEstruturaPasta']);

        Route::put('itenscloud/{item}/revisar', [ItensCloudController::class, 'revisar']);
        Route::put('itenscloud/{item}/aprovar', [ItensCloudController::class, 'aprovar']);
        // Itens do Cloud são geridos na SPA /cloud/{slug}; sem tela index/create.
        Route::resource('itenscloud', ItensCloudController::class)
            ->except(['index', 'create', 'show'])
            ->middleware('can:cloud');
    });

    // Ocorrencias
    Route::group(['as' => 'ocorrencia.'], function () {
        // Controle de Ocorrencias
        Route::post('ocorrencia/uploadAnexos', [OcorrenciaController::class, 'uploadAnexos'])->name('ocorrencia.upload-anexos');
        Route::get('ocorrencia/anexo/{arquivo}', [OcorrenciaController::class, 'anexoShow'])->name('ocorrencia.anexo-show');
        Route::get('ocorrencia/anexoDownload/{arquivo}', [OcorrenciaController::class, 'download'])->name('ocorrencia.anexo-download');
        Route::delete('ocorrencia/anexo/{arquivo}', [OcorrenciaController::class, 'anexoDelete'])->name('ocorrencia.anexo-delete');
        Route::get('ocorrencia/exibir/{id}', [OcorrenciaController::class, 'Exibir'])->name('ocorrencia.exibir')->middleware('can:ocorrencia');
        Route::get('ocorrencia/listaSetoresTags', [OcorrenciaController::class, 'listaSetoresTags'])->name('ocorrencia.listasetorestags')->middleware('can:ocorrencia');
        Route::post('ocorrencia/nova_mensagem', [OcorrenciaController::class, 'novaMensagem'])->name('ocorrencia.nova_mensagem')->middleware('can:ocorrencia');
        Route::post('ocorrencia/mudar_setor', [OcorrenciaController::class, 'mudarSetor'])->name('ocorrencia.nova_mensagem')->middleware('can:ocorrencia');
        Route::post('ocorrencia/finalizar', [OcorrenciaController::class, 'finalizar'])->name('ocorrencia.finalizar')->middleware('can:ocorrencia');
        Route::post('ocorrencia/atualizar', [OcorrenciaController::class, 'atualizar'])->name('ocorrencia.atualizar')->middleware('can:ocorrencia');
        Route::post('ocorrencia/cadastro-tag', [OcorrenciaController::class, 'cadastroTag'])->name('ocorrencia.cadastro-tag')->middleware('can:ocorrencia');
        Route::post('ocorrencia/cadastro-setor', [OcorrenciaController::class, 'cadastroSetor'])->name('ocorrencia.cadastro-setor')->middleware('can:ocorrencia');
        Route::resource('ocorrencia', OcorrenciaController::class)->parameters(['ocorrencia' => 'ocorrencia'])->middleware('can:ocorrencia')->except(['create', 'destroy', 'show', 'update']);
    });

    // Site
    Route::group(['as' => 'site.'], function () {
        // ANEXO DE FOTOS
        Route::post('galeria/uploadFotos', [GaleriaController::class, 'uploadFotos'])->name('galeria.upload-fotos')->middleware('can:site_galeria_site');
        Route::put('galeria/{galeria}/ativa-desativa', [GaleriaController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:site_galeria_site');

        Route::post('galeria/atualizar', [GaleriaController::class, 'atualizar'])->name('galeria.atualizar')->middleware('can:site_galeria_site');
        Route::resource('galeria', GaleriaController::class, ['parameters' => ['galeria' => 'galeria']])->middleware('can:site_galeria_site')->except(['create', 'show']);

        // CLIENTES
        Route::group(['as' => 'cliente.'], function () {
            Route::post('cliente-logo/atualizar', [ClienteLogoSiteController::class, 'atualizar'])->name('atualizar')->middleware('can:site_cartela_cliente_site');
            Route::post('cliente-logo/fotoUpload', [ClienteLogoSiteController::class, 'fotoUpload'])->name('upload-fotos')->middleware('can:site_cartela_cliente_site_insert');
            //                Route::get('cliente/fotoDownload/{arquivo}', 'ClientesController@download')->name('foto-download');
            Route::resource('cliente-logo', ClienteLogoSiteController::class)->middleware('can:site_cartela_cliente_site')->except(['create', 'destroy', 'show']);
        });

        Route::group(['as' => 'testemunhal.'], function () {
            // Anexos
            Route::post('testemunhal/uploadAnexos', [TestemunhalController::class, 'uploadAnexos'])->name('testemunhal.upload-anexos')->middleware('can:site_depoimento_site_insert');
            Route::get('testemunhal/anexo/{arquivo}', [TestemunhalController::class, 'anexoShow'])->name('testemunhal.anexo-show');
            Route::get('testemunhal/anexoDownload/{arquivo}', [TestemunhalController::class, 'download'])->name('testemunhal.anexo-download');
            Route::delete('testemunhal/anexo/{arquivo}', [TestemunhalController::class, 'anexoDelete'])->name('testemunhal.anexo-delete');

            Route::post('testemunhal/atualizar', [TestemunhalController::class, 'atualizar'])->name('testemunhal.atualizar')->middleware('can:site_depoimento_site');
            Route::resource('testemunhal', TestemunhalController::class)->middleware('can:site_depoimento_site')->except(['create', 'show']);
        });
    });

    // Relatorios
    Route::group(['as' => 'relatorios.', 'prefix' => 'relatorios'], function () {
        Route::group(['as' => 'controleusuarios.'], function () {
            Route::get('controleusuarios', [ControleUsuariosController::class, 'index'])->name('index')->middleware('can:relatorio_relatorios');
            Route::post('controleusuarios/dados', [ControleUsuariosController::class, 'dadosusuarioSistema'])->name('dadosusuarioSistema')->middleware('can:relatorio_relatorios');
            //            Route::get('relatorios/controleusuarios/pdf/{dados}', [\App\Http\Controllers\ControleUsuariosController::class, 'usuarioSistema'])->name('usuarioSistema')->middleware('can:relatorios');
        });
        Route::group(['as' => 'vencimentoasos.'], function () {
            Route::get('vencimentoasos', [VencimentoAsosController::class, 'index'])->name('index')->middleware('can:relatorio_asos');
            Route::get('tipos-exames', [VencimentoAsosController::class, 'tiposExames'])->name('tiposExames')->middleware('can:relatorio_asos');
            Route::post('vencimentoasos/export-excel', [VencimentoAsosController::class, 'exportExcel'])->name('exportExcel')->middleware('can:relatorio_asos');
            Route::post('vencimentoasos', [VencimentoAsosController::class, 'show'])->name('show')->middleware('can:relatorio_asos');
        });
        Route::group(['as' => 'medidasadministrativas.'], function () {
            Route::get('medidasadministrativas', [App\Http\Controllers\Relatorios\MedidasAdministrativasController::class, 'index'])->name('index')->middleware('can:relatorio_medidas_administrativas');
            Route::post('medidasadministrativas', [App\Http\Controllers\Relatorios\MedidasAdministrativasController::class, 'show'])->name('show')->middleware('can:relatorio_medidas_administrativas');
            Route::post('medidasadministrativas/export-excel', [App\Http\Controllers\Relatorios\MedidasAdministrativasController::class, 'exportExcel'])->name('exportExcel')->middleware('can:relatorio_medidas_administrativas');
        });

        Route::group(['as' => 'vencimentotreinamento.'], function () {
            Route::get('vencimento-treinamento', [App\Http\Controllers\Relatorios\TreinamentoController::class, 'index'])->name('index')->middleware('can:relatorio_treinamento');
            Route::post('vencimento-treinamento', [App\Http\Controllers\Relatorios\TreinamentoController::class, 'show'])->name('show')->middleware('can:relatorio_treinamento');
            Route::post('vencimento-treinamento/export-excel', [App\Http\Controllers\Relatorios\TreinamentoController::class, 'exportExcel'])->name('exportExcel')->middleware('can:relatorio_treinamento');
        });

        Route::group(['as' => 'vencimentoferias.'], function () {
            Route::get('vencimento-ferias', [FeriasController::class, 'indexVencimentoFerias'])->name('indexVencimentoFerias')->middleware('can:relatorio_ferias');
            Route::post('vencimento-ferias', [FeriasController::class, 'showVencimentoFerias'])->name('showVencimentoFerias')->middleware('can:relatorio_ferias');
            Route::post('vencimento-ferias/export-excel', [FeriasController::class, 'exportExcelVencimentoFerias'])->name('exportExcelVencimentoFerias')->middleware('can:relatorio_ferias');
        });

        Route::group(['as' => 'ferias.'], function () {
            Route::get('ferias', [FeriasController::class, 'index'])->name('index')->middleware('can:relatorio_ferias');
            Route::post('ferias', [FeriasController::class, 'show'])->name('show')->middleware('can:relatorio_ferias');
            Route::post('ferias/listaperiodos', [FeriasController::class, 'listaperiodos'])->name('listaperiodos')->middleware('can:relatorio_ferias');
            Route::post('ferias/export-excel', [FeriasController::class, 'exportExcel'])->name('exportExcel')->middleware('can:relatorio_ferias');
        });

        Route::group(['as' => 'centrodecusto.'], function () {
            Route::get('centrodecusto', [CentroDeCustoController::class, 'index'])->name('index')->middleware('can:relatorio_centro_de_custo');
            Route::post('centrodecusto/pdf', [CentroDeCustoController::class, 'exportPdf'])->name('exportPdf')->middleware('can:relatorio_centro_de_custo');
            Route::post('centrodecusto/export-excel', [CentroDeCustoController::class, 'exportExcel'])->name('exportExcel')->middleware('can:relatorio_centro_de_custo');
            Route::post('centrodecusto/atualizar', [CentroDeCustoController::class, 'atualizar'])->name('atualizar')->middleware('can:relatorio_centro_de_custo');
        });

        Route::group(['as' => 'efetivo.'], function () {
            Route::get('efetivo', [EfetivoController::class, 'index'])->name('index')->middleware('can:relatorio_efetivo');
            Route::post('efetivo/pdf', [EfetivoController::class, 'exportPdf'])->name('exportPdf')->middleware('can:relatorio_efetivo');
            Route::post('efetivo/export-excel', [EfetivoController::class, 'exportExcel'])->name('exportExcel')->middleware('can:relatorio_efetivo');
            Route::post('efetivo/atualizar', [EfetivoController::class, 'atualizar'])->name('atualizar')->middleware('can:relatorio_efetivo');
        });

        Route::group(['as' => 'avaliacaoExperiencia.'], function () {
            Route::get('avaliacao-de-experiencia', [AvaliacaoNoventaDiasController::class, 'index'])->name('index')->middleware('can:relatorio_avaliacao_90_dias');
            Route::get('avaliacao-de-experiencia/dados', [AvaliacaoNoventaDiasController::class, 'dados'])->name('dados')->middleware('can:relatorio_avaliacao_90_dias');
            Route::post('avaliacao-de-experiencia/atualizar', [AvaliacaoNoventaDiasController::class, 'atualizar'])->name('atualizar')->middleware('can:relatorio_avaliacao_90_dias');
            Route::post('avaliacao-de-experiencia/exportar', [AvaliacaoNoventaDiasController::class, 'exportar'])->name('exportar')->middleware('can:relatorio_avaliacao_90_dias');
            Route::get('avaliacao-de-experiencia/status-exportacao', [AvaliacaoNoventaDiasController::class, 'statusExportacao'])->name('statusExportacao')->middleware('can:relatorio_avaliacao_90_dias');
            Route::post('avaliacao-de-experiencia/gerar-links-lote', [AvaliacaoNoventaDiasController::class, 'gerarLinksLote'])->name('gerarLinksLote')->middleware('can:relatorio_avaliacao_90_dias');
            Route::post('avaliacao-de-experiencia/{feedbackId}/gerar-link', [AvaliacaoNoventaDiasController::class, 'gerarLink'])->name('gerarLink')->whereNumber('feedbackId')->middleware('can:relatorio_avaliacao_90_dias');
            Route::get('avaliacao-de-experiencia/{feedbackId}/link', [AvaliacaoNoventaDiasController::class, 'consultarLink'])->name('consultarLink')->whereNumber('feedbackId')->middleware('can:relatorio_avaliacao_90_dias');
        });

        // Aniversariantes
        Route::group(['as' => 'aniversariantes.'], function () {
            Route::post('aniversariantes/atualizar', [AniversariantesController::class, 'relatorioAtualizar'])->name('relatNiversAtualizar')->middleware('can:relatorio_aniversariantes');
            Route::get('aniversariantes', [AniversariantesController::class, 'relatorioIndex'])->name('relatorioNivers')->middleware('can:relatorio_aniversariantes');
            Route::post('aniversariantes/pdf', [AniversariantesController::class, 'exporRelatorioPdf'])->name('relatNiversPdf')->middleware('can:relatorio_aniversariantes');
            Route::post('aniversariantes/export', [AniversariantesController::class, 'exporRelatorioExcel'])->name('relatNiversExcel')->middleware('can:relatorio_aniversariantes');
        });
    });

    // Usuarios
    Route::group(['as' => 'usuarios.'], function () {
        // Usuários
        Route::get('usuario/autenticado', [UserController::class, 'getUsuario'])->name('getUsuario');
        Route::put('usuarios/simularUsuario', [UserController::class, 'simularUsuario'])->name('simularUsuario');

        Route::post('usuarios/atualizar', [UserController::class, 'atualizar'])->name('usuarios.atualizar')->middleware('can:usuario_usuarios');
        Route::get('usuarios/whatsapp-preferencias/modelo', [UserController::class, 'whatsappPreferenciasModelo'])->name('usuarios.whatsapp-preferencias.modelo')->middleware('can:usuario_usuarios');
        Route::put('usuarios/{usuario}/ativa-desativa', [UserController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:usuario_usuarios');

        Route::resource('usuarios', UserController::class)->middleware('can:usuario_usuarios')->except(['create', 'show']);

        // busca os grupos da uma empresa
        Route::get('usuario/busca-grupo-empresa/{empresa_id}', [UserController::class, 'buscaGrupoEmpresa'])->name('buscaGrupoEmpresa')->middleware('can:usuario_usuarios');
    });

    Route::group(['as' => 'perfil.'], function () {
        Route::get('perfil/{id}', [UserController::class, 'perfilUsuario'])->name('perfilUsuario');
        Route::put('perfil/{id}', [UserController::class, 'atualizaPerfilUsuario'])->name('atualizaPerfilUsuario');
        Route::post('perfil/anexo/uploadAnexos', [UserController::class, 'uploadAnexos'])->name('upload-anexos-perfil');
        Route::get('perfil/anexo/{arquivo}/base64', [UserController::class, 'anexoShowBase64'])->name('anexo-show-perfil-base64');
        Route::get('perfil/anexo/{arquivo}', [UserController::class, 'anexoShow'])->name('anexo-show-perfil');
        Route::get('perfil/anexoDownload/{arquivo}', [UserController::class, 'download'])->name('anexo-download-perfil');
        Route::delete('perfil/anexo/{arquivo}', [UserController::class, 'anexoDelete'])->name('anexo-delete-perfil');
    });

    // Financeiro
    Route::group(['as' => 'financeiro.'], function () {

        Route::group(['as' => 'fluxo-caixa.'], function () {
            Route::put('fluxo-caixa/{empresa}/lancamento/{lancamento}/mudarStatus', [FluxoCaixaController::class, 'mudarStatus'])->name('mudarStatus')->middleware('can:privilegio_realizar-lancamento');
            Route::put('fluxo-caixa/{empresa}/lancamento/{lancamento}', [FluxoCaixaController::class, 'alterarLancamento'])->name('alterarLancamento')->middleware('can:financeiro_fluxo-caixa');
            Route::delete('fluxo-caixa/{empresa}/lancamento/{lancamento}', [FluxoCaixaController::class, 'excluirLancamento'])->name('excluirLancamento')->middleware('can:financeiro_fluxo-caixa');
            Route::post('fluxo-caixa/{empresa}/lancamento', [FluxoCaixaController::class, 'cadastrarLancamento'])->name('cadastrarLancamento')->middleware('can:financeiro_fluxo-caixa_insert');
            Route::get('fluxo-caixa/{empresa}/lancamento/{lancamento}', [FluxoCaixaController::class, 'carregarLancamento'])->name('carregarLancamento')->middleware('can:financeiro_fluxo-caixa');
            Route::get('fluxo-caixa/buscaNomePlanoConta', [FluxoCaixaController::class, 'buscaNomePlanoConta'])->name('buscaNomePlanoConta'); // ->middleware('can:financeiro_fluxo-caixa'); não tem restrição (tela de recibos usa)
            Route::post('fluxo-caixa/{empresa}/atualizaFluxoCaixa', [FluxoCaixaController::class, 'atualizaFluxoCaixa'])->name('atualizaFluxoCaixa')->middleware('can:financeiro_fluxo-caixa');
            Route::get('fluxo-caixa/{empresa}', [FluxoCaixaController::class, 'show'])->name('show')->middleware('can:financeiro_fluxo-caixa');
            Route::get('fluxo-caixa', [FluxoCaixaController::class, 'index'])->name('index')->middleware('can:financeiro_fluxo-caixa');
        });

        // Categoria Plano Conta
        Route::group(['as' => 'classificacao-plano-conta.'], function () {
            Route::post('classificacao-plano-conta/atualizar', [CategoriaPlanoContaController::class, 'atualizar'])->name('atualizar')->middleware('can:financeiro_classificacao-plano-conta');
        });
        Route::resource('classificacao-plano-conta', CategoriaPlanoContaController::class, ['parameters' => ['classificacao-plano-conta' => 'categoria']])->middleware('can:financeiro_classificacao-plano-conta')->except(['create', 'show']);

        // Planos de conta
        Route::group(['as' => 'plano-conta.'], function () {
            Route::post('plano-conta/atualizar', [PlanoContaController::class, 'atualizar'])->name('atualizar')->middleware('can:financeiro_plano-conta');
        });
        Route::resource('plano-conta', PlanoContaController::class, ['parameters' => ['plano-conta' => 'plano']])->middleware('can:financeiro_plano-conta')->except(['create', 'show']);

        // Formas de pagamento
        Route::group(['as' => 'formas-pagamento.'], function () {
            Route::post('formas-pagamento/atualizar', [FormaPagamentoController::class, 'atualizar'])->name('atualizar')->middleware('can:financeiro_formas-pagamento');
        });
        Route::resource('formas-pagamento', FormaPagamentoController::class, ['parameters' => ['formas-pagamento' => 'forma']])->middleware('can:financeiro_formas-pagamento')->except(['create', 'show']);
    });

    // Controle de ponto
    Route::group(['as' => 'controle-ponto.', 'prefix' => 'controle-ponto'], function () {

        // Configuracoes
        Route::group(['as' => 'configuracoes.'], function () {
            Route::post('configuracoes/buscarPerimetros', [EmpresaConfigController::class, 'atualizarFuncionarios'])->name('atualizarFuncionarios')->middleware('can:controle_ponto_config_empresa');
            Route::post('configuracoes/atualizarFuncionarios', [EmpresaConfigController::class, 'atualizarFuncionarios'])->name('atualizarFuncionarios')->middleware('can:controle_ponto_config_empresa');
            Route::get('configuracoes/getPermissoes', [EmpresaConfigController::class, 'getPermissoes'])->name('getPermissoes');
        });
        Route::resource('configuracoes', EmpresaConfigController::class, ['parameters' => ['configuracoes' => 'config']])->middleware('can:controle_ponto_config_empresa')->except(['create', 'destroy', 'edit', 'show', 'store']);

        // Feriados
        Route::group(['as' => 'feriados.'], function () {
            Route::put('feriados/{feriado}/ativa-desativa', [FeriadoController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:controle_ponto_feriados');
            Route::post('feriados/search', [FeriadoController::class, 'searchFeriado'])->name('search')->middleware('can:controle_ponto_feriados');
            Route::post('feriados/atualizar', [FeriadoController::class, 'atualizar'])->name('atualizar')->middleware('can:controle_ponto_feriados');
        });
        Route::resource('feriados', FeriadoController::class)->middleware('can:controle_ponto_feriados')->except(['create', 'show']);

        // Perimetro
        Route::group(['as' => 'perimetros.'], function () {
            Route::post('perimetros/atualizarPerimetros', [PerimetroController::class, 'atualizarPerimetros'])->name('atualizarPerimetros')->middleware('can:controle_ponto_perimetros');
            Route::put('perimetros/assosicarPerimetro', [PerimetroController::class, 'assosicarPerimetro'])->name('assosicarPerimetro')->middleware('can:controle_ponto_perimetros_funcionarios');
        });
        Route::resource('perimetros', PerimetroController::class, ['parameters' => ['perimetros' => 'perimetro']])->middleware('can:controle_ponto_perimetros')->except(['create', 'index', 'show']);

        // Ocorrencais jornadas
        Route::group(['as' => 'ocorrencias_jornadas.'], function () {
            Route::post('ocorrencias_jornadas/atualizar', [OcorrenciaJornadaController::class, 'atualizar'])->name('atualizar')->middleware('can:controle_ponto_ocorrencias_jornadas');
        });
        Route::resource('ocorrencias_jornadas', OcorrenciaJornadaController::class, ['parameters' => ['ocorrencias_jornadas' => 'ocorrencia_jornada']])->middleware('can:controle_ponto_ocorrencias_jornadas')->except(['create', 'show']);

        // Escalas
        Route::group(['as' => 'escalas.'], function () {
            Route::post('escalas/atualizarEscalas', [EmpresaEscalaController::class, 'atualizarEscalas'])->name('atualizarEscalas')->middleware('can:controle_ponto_escalas');
            Route::put('escalas/assosicarEscalas', [EmpresaEscalaController::class, 'assosicarEscalas'])->name('assosicarEscalas')->middleware('can:controle_ponto_escalas_funcionarios');

            Route::post('escalas/atualizarFuncionarios', [EmpresaEscalaController::class, 'atualizarFuncionarios'])->name('atualizarFuncionarios')->middleware('can:controle_ponto_escalas');
            Route::get('escalas/getPermissoes', [EmpresaEscalaController::class, 'getPermissoes'])->name('getPermissoes');
        });
        Route::resource('escalas', EmpresaEscalaController::class, ['parameters' => ['escalas' => 'escala']])->middleware('can:controle_ponto_escalas')->except(['create', 'show']);

        // Ponto eletronico
        Route::group(['as' => 'ponto-eletronico.'], function () {
            Route::get('ponto-eletronico/fotos/{arquivo}', [PontoEletronicoController::class, 'fotoShow'])->name('fotoShow')->middleware('can:controle_ponto_ponto-eletronico');
            Route::get('ponto-eletronico/init', [PontoEletronicoController::class, 'init'])->name('init')->middleware('can:controle_ponto_ponto-eletronico');
            Route::post('ponto-eletronico/atualizarHistorico', [PontoEletronicoController::class, 'atualizarHistorico'])->name('atualizarHistorico')->middleware('can:controle_ponto_ponto-eletronico');
            Route::get('ponto-eletronico/{ponto}/{periodo}', [PontoEletronicoController::class, 'showPeriodo'])->name('showPeriodo')->middleware('can:controle_ponto_ponto-eletronico');
        });
        Route::resource('ponto-eletronico', PontoEletronicoController::class, ['parameters' => ['ponto-eletronico' => 'ponto']])->middleware('can:controle_ponto_ponto-eletronico')->except(['create', 'destroy', 'edit', 'show', 'update']);

        // Ajustar jornada
        Route::group(['as' => 'ajustar-jornadas.'], function () {
            Route::post('ajustar-jornadas/atualizaJornadasVerificadas', [AjusteJornadaController::class, 'atualizaJornadasVerificadas'])->name('atualizaJornadasVerificadas')->middleware('can:controle_ponto_ajustar-jornadas');
            Route::post('ajustar-jornadas/atualizaJornadasPendentes', [AjusteJornadaController::class, 'atualizaJornadasPendentes'])->name('atualizaJornadasPendentes')->middleware('can:controle_ponto_ajustar-jornadas');
            Route::post('ajustar-jornadas/atualizaJornadasIncompletas', [AjusteJornadaController::class, 'atualizaJornadasIncompletas'])->name('atualizaJornadasIncompletas')->middleware('can:controle_ponto_ajustar-jornadas');
        });
        Route::resource('ajustar-jornadas', AjusteJornadaController::class, ['parameters' => ['ajustar-jornadas' => 'ponto']])->middleware('can:controle_ponto_ajustar-jornadas')->except(['create', 'destroy', 'show', 'store']);

        // Folha de ponto
        Route::group(['as' => 'folha-ponto.'], function () {
            Route::post('folha-ponto/atualizarLista', [FolhaDePontoController::class, 'atualizarLista'])->name('atualizarLista')->middleware('can:controle_ponto_folha-ponto');
            Route::post('folha-ponto/{user}/frequencia', [FolhaDePontoController::class, 'buscarFrequencia'])->name('buscarFrequencia')->middleware('can:controle_ponto_folha-ponto');
            Route::post('folha-ponto/{user}/imprimir', [FolhaDePontoController::class, 'imprimir'])->name('imprimir')->middleware('can:controle_ponto_folha-ponto');
            Route::get('folha-ponto/relatorio-sintetico', [FolhaDePontoController::class, 'relatoriosintetico'])->name('relatoriosintetico')->middleware('can:controle_ponto_folha-ponto');
            Route::get('folha-ponto/relatorio-sintetico/exportacao', [FolhaDePontoController::class, 'relatoriosinteticoexportacao'])->name('relatoriosinteticoexportacao')->middleware('can:controle_ponto_relatorio_sintetico');
        });
        Route::resource('folha-ponto', FolhaDePontoController::class, ['parameters' => ['folha-ponto' => 'user']])->middleware('can:controle_ponto_folha-ponto')->except(['create', 'destroy', 'show', 'store', 'update']);

        Route::group(['as' => 'folha-manual.', 'prefix' => 'folha-manual'], function () {
            Route::post('atualizar', [FolhaManualController::class, 'atualizar'])->name('folha-manual')->middleware('can:controle_ponto_folha_ponto_manual');
            Route::post('imprimir', [FolhaManualController::class, 'imprimir'])->name('folha-manual_imprimir')->middleware('can:controle_ponto_folha_ponto_manual');
            Route::get('', [FolhaManualController::class, 'index'])->name('index')->middleware('can:controle_ponto_folha_ponto_manual');
        });
    });

    // Weekley report
    Route::group(['as' => 'weekly-report.'], function () {

        // Itens
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/checklist/{checklist}/item/{item}/updateMembro', [ChecklistsTarefaItemController::class, 'updateMembro'])
            ->name('item.updateMembro')
            ->middleware('can:weekly_report_quadro_tarefa_update');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/checklist/{checklist}/item/{item}', [ChecklistsTarefaItemController::class, 'update'])->name('update');
        Route::delete('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/checklist/{checklist}/item/{item}', [ChecklistsTarefaItemController::class, 'destroy'])->name('destroy');
        Route::post('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/checklist/{checklist}/item', [ChecklistsTarefaItemController::class, 'store'])->name('store');

        // Checklists
        Route::delete('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/checklist/{checklist}', [ChecklistsTarefaController::class, 'destroy'])->name('destroy');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/checklist/{checklist}/atualizarOrdemItens', [ChecklistsTarefaController::class, 'atualizarOrdemItens'])->name('atualizarOrdemItens');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/checklist/{checklist}', [ChecklistsTarefaController::class, 'update'])->name('update');
        Route::post('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/checklist', [ChecklistsTarefaController::class, 'store'])->name('store');

        // Anexos
        Route::post('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/uploadAnexos', [TarefasController::class, 'uploadAnexos'])->name('anexo-tarefa.upload-anexos');
        Route::post('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/uploadEditorImage', [TarefasController::class, 'uploadEditorImage'])
            ->name('anexo-tarefa.upload-editor-image')
            ->middleware('can:weekly_report_quadro_tarefa_update');
        Route::get('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/anexo/{arquivo}', [TarefasController::class, 'anexoShow'])->name('anexo-tarefa.anexo-show');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/anexo/{arquivo}', [TarefasController::class, 'anexoUpdate'])->name('anexo-tarefa.anexo-update');
        Route::get('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/anexoDownload/{arquivo}', [TarefasController::class, 'download'])->name('anexo-tarefa.anexo-download');
        Route::delete('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/anexo/{arquivo}', [TarefasController::class, 'anexoDelete'])->name('anexo-tarefa.anexo-delete');

        // Comentários
        Route::get('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/comentarios', [TarefasComentarioController::class, 'index'])
            ->name('comentarios.index');
        Route::post('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/comentarios', [TarefasComentarioController::class, 'store'])
            ->name('comentarios.store')
            ->middleware('can:weekly_report_quadro_tarefa_update');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/comentarios/{comentario}', [TarefasComentarioController::class, 'update'])
            ->name('comentarios.update')
            ->middleware('can:weekly_report_quadro_tarefa_update');
        Route::delete('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/comentarios/{comentario}', [TarefasComentarioController::class, 'destroy'])
            ->name('comentarios.destroy')
            ->middleware('can:weekly_report_quadro_tarefa_update');

        // Tarefa

        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/atualizarOrdemCheckList', [TarefasController::class, 'atualizarOrdemCheckList'])->name('atualizarOrdemCheckList');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/updateDataHoraInicio', [TarefasController::class, 'updateDataHoraInicio'])->name('updateDataHoraInicio');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/updateDataHoraEntrega', [TarefasController::class, 'updateDataHoraEntrega'])->name('updateDataHoraEntrega');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/updateMembro', [TarefasController::class, 'updateMembro'])->name('updateMembro');
        Route::get('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/buscarMembros', [AutoCompletesController::class, 'buscarMembros'])->name('buscarMembros');

        Route::get('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}/logs', [TarefasController::class, 'logs'])->name('tarefa.logs');
        Route::delete('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}', [TarefasController::class, 'destroy'])->name('delete')->middleware('can:weekly_report_quadro_tarefa_delete');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}', [TarefasController::class, 'update'])->name('update')->middleware('can:weekly_report_quadro_tarefa_update');
        Route::get('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas/{tarefa}', [TarefasController::class, 'show'])->name('show');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas', [TarefasController::class, 'atualizarOrdem'])->name('atualizarOrdem');
        Route::post('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}/tarefas', [TarefasController::class, 'store'])->name('store')->middleware('can:weekly_report_quadro_tarefa_insert');

        // Listas
        Route::delete('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}', [ListaTarefaController::class, 'destroy'])->name('delete')->middleware('can:weekly_report_quadro_lista_delete');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas/{lista}', [ListaTarefaController::class, 'update'])->name('update')->middleware('can:weekly_report_quadro_lista_update');
        Route::put('weekly-report/{empresa}/quadros/{quadro}/listas', [ListaTarefaController::class, 'atualizarOrdem'])->name('atualizarOrdem');
        Route::post('weekly-report/{empresa}/quadros/{quadro}/listas', [ListaTarefaController::class, 'store'])->name('store')->middleware('can:weekly_report_quadro_lista_insert');
        Route::get('weekly-report/{empresa}/quadros/{quadro}/listas', [ListaTarefaController::class, 'index'])->name('listas.index');

        // Quadros
        Route::get('weekly-report/{empresa}/quadros/{quadro}/membros/buscar', [QuadroMembroController::class, 'buscar'])
            ->name('quadros.membros.buscar');
        Route::get('weekly-report/{empresa}/quadros/{quadro}/membros', [QuadroMembroController::class, 'index'])
            ->name('quadros.membros.index');
        Route::post('weekly-report/{empresa}/quadros/{quadro}/membros', [QuadroMembroController::class, 'store'])
            ->name('quadros.membros.store');
        Route::delete('weekly-report/{empresa}/quadros/{quadro}/membros/{user}', [QuadroMembroController::class, 'destroy'])
            ->name('quadros.membros.destroy');

        Route::delete('weekly-report/{empresa}/quadros/{quadro}', [QuadroController::class, 'destroy'])->name('delete')->middleware('can:weekly_report_quadro_delete');
        Route::put('weekly-report/{empresa}/quadros/{quadro}', [QuadroController::class, 'update'])->name('update')->middleware('can:weekly_report_quadro_update');
        Route::post('weekly-report/{empresa}/quadros', [QuadroController::class, 'store'])->name('store')->middleware('can:weekly_report_quadro_insert');
        Route::get('weekly-report/{empresa}', [QuadroController::class, 'show'])->name('show')->middleware('can:weekly_report');
        Route::get('weekly-report', [QuadroController::class, 'index'])->name('index')->middleware('can:weekly_report');
    });

    // Chat
    Route::group(['as' => 'chat.'], function () {

        Route::post('chat/{empresa}/carregarMaisMensagens', [MensagemChatController::class, 'carregarMaisMensagens'])->name('carregarMaisMensagens');
        Route::put('chat/{empresa}/visualizarMensagem', [MensagemChatController::class, 'visualizarMensagem'])->name('visualizarMensagem');
        Route::post('chat/{empresa}/enviarMensagem', [MensagemChatController::class, 'store'])->name('store');
        Route::get('chat/{empresa}/buscaContato', [ChatController::class, 'buscarContato'])->name('buscarContato');
        Route::get('chat/{empresa}', [ChatController::class, 'show'])->name('show');
        Route::get('chat', [ChatController::class, 'index'])->name('index');
    });

    Route::get('bp-chamados', [BpChamadosController::class, 'index'])->name('bp-chamados.index');

    // Notificaçoes
    Route::group(['as' => 'notificacoes.'], function () {

        Route::post('notificacoes/{usuario}', [NotificacoesController::class, 'marcarVisto'])->name('marcarVisto');
        Route::get('notificacoes/{usuario}', [NotificacoesController::class, 'getUpdate'])->name('getUpdate');
    });

    // Configurações
    Route::group(['as' => 'configuracoes.'], function () {
        // Habilidades
        Route::post('habilidades/atualizar', [HabilidadesController::class, 'atualizar'])->name('habilidades.atualizar')->middleware('can:configuracao_habilidades'); // manter essa rota antes do resource
        Route::resource('habilidades', HabilidadesController::class)->middleware('can:configuracao_habilidades')->except(['create', 'show']);
        // Papeis
        Route::put('papeis/{papel}/ativa-desativa', [PapeisController::class, 'ativaDesativa'])->name('ativaDesativa')->middleware('can:configuracao_papel');
        Route::post('papeis/atualizar', [PapeisController::class, 'atualizar'])->name('papeis.atualizar')->middleware('can:configuracao_papel');
        Route::resource('papeis', PapeisController::class, ['parameters' => ['papeis' => 'papel']])->middleware('can:configuracao_papel');
    });

    // Clinica Exame
    Route::group(['as' => 'acesso-clinica.'], function () {
        Route::post('acesso-clinica/atualizar', [ControleExamesController::class, 'atualizar'])->name('atualizar')->middleware('can:acesso_clinica');
        Route::resource('acesso-clinica', ControleExamesController::class)
            ->except(['create', 'destroy', 'edit', 'show', 'store', 'update'])
            ->middleware('can:acesso_clinica');
    });

    // Ajuda (assistente do manual — disponível para todos autenticados).
    // O manual completo (página inteira e PDF) não é exposto: só seções isoladas, citadas pelo assistente.
    Route::group(['as' => 'ajuda.', 'prefix' => 'ajuda'], function () {
        Route::get('manual/secao/{ancora}', [AjudaController::class, 'secao'])
            ->where('ancora', '[a-z0-9-]+')
            ->name('manual.secao')
            ->middleware('throttle:assistente-manual-secao');
        Route::get('manual/img/{path}', [AjudaController::class, 'asset'])
            ->where('path', '.*')
            ->name('manual.asset');
        Route::post('assistente/perguntar', [AssistenteManualController::class, 'perguntar'])
            ->name('assistente.perguntar')
            ->middleware('throttle:assistente-manual');
    });
});

// Rotas de provas protegidas
Route::group(['as' => 'provas.'], function () {
    // Provas
    Route::post('provas/autenticar', [SimuladoCandidatoController::class, 'autenticar'])
        ->middleware('throttle:15,1')
        ->name('prova.autenticar');
    Route::post('prova/get-simulado', [SimuladoCandidatoController::class, 'getSimulado'])->name('prova.atualiza');
    Route::post('prova/grava-tempo', [SimuladoCandidatoController::class, 'gravaTempo'])->name('prova.gravaTempo');
    Route::post('prova/responder', [SimuladoCandidatoController::class, 'responder'])->name('prova.responder');
    Route::post('prova/finalizar', [SimuladoCandidatoController::class, 'finalizar'])->name('prova.finalizar');

    Route::post('prova/salvar-vinculo', [SimuladoCandidatoController::class, 'salvarVinculo'])->name('prova.salvarVinculo');

    Route::get('provas/{empresa_id}/{vagas_abertas_id}/{simulado_id}', [SimuladoCandidatoController::class, 'index'])->name('prova.simulado');
});

// Rotas de pre-admissao protegidas
Route::group(['as' => 'documentospreadmissao.'], function () {
    // Provas
    Route::group(['prefix' => '{apelido}'], function () {
        Route::post('documentos-pre-admissao/solicitar-codigo', [DocumentosPreAdmissaoController::class, 'solicitarCodigo'])->name('documentos.solicitarCodigo')->middleware('throttle:20,1');
        Route::post('documentos-pre-admissao/validar-codigo', [DocumentosPreAdmissaoController::class, 'validarCodigo'])->name('documentos.validarCodigo')->middleware('throttle:20,1');
        Route::get('documentos/{publicId?}', [DocumentosPreAdmissaoController::class, 'index'])->name('documentos.index')->whereUuid('publicId');
        Route::put('documentos/{curriculo_id}', [DocumentosPreAdmissaoController::class, 'update'])->name('documentos.update')->middleware('throttle:30,1');

        // "verificacao" antes de {publicId}: destino do QR code do comprovante de aceite
        Route::get('carta-oferta/verificacao', [CartaOfertaController::class, 'verificacao'])->name('carta-oferta.verificacao')->middleware('throttle:30,1');
        Route::get('carta-oferta/{publicId}', [CartaOfertaController::class, 'index'])->name('carta-oferta.index');
        Route::get('carta-oferta/{publicId}/proposta.pdf', [CartaOfertaController::class, 'proposta'])->name('carta-oferta.proposta');
        Route::get('carta-oferta/{publicId}/comprovante.pdf', [CartaOfertaController::class, 'comprovante'])->name('carta-oferta.comprovante');
        Route::post('carta-oferta/{publicId}/aceitar', [CartaOfertaController::class, 'aceitar'])->name('carta-oferta.aceitar')->middleware('throttle:20,1');
        Route::post('carta-oferta/{publicId}/recusar', [CartaOfertaController::class, 'recusar'])->name('carta-oferta.recusar')->middleware('throttle:20,1');
        Route::post('carta-oferta/{publicId}/solicitar-codigo', [CartaOfertaController::class, 'solicitarCodigo'])->name('carta-oferta.solicitarCodigo')->middleware('throttle:20,1');
        Route::post('carta-oferta/{publicId}/validar-codigo', [CartaOfertaController::class, 'validarCodigo'])->name('carta-oferta.validarCodigo')->middleware('throttle:20,1');
        Route::post('carta-oferta/{publicId}/salvar', [CartaOfertaController::class, 'salvarCartaOferta'])
            ->name('carta-oferta.salvarCartaOferta')
            ->middleware('throttle:20,1');

        // "verificacao" antes de {token} para evitar shadowing da rota
        Route::get('assinatura/verificacao', [VerificacaoAssinaturaController::class, 'index'])->name('assinatura.verificacao')->middleware('throttle:60,1');
        Route::get('assinatura/{token}', [AssinaturaPublicaController::class, 'index'])->name('assinatura.publica.index')->middleware('throttle:60,1');
        Route::post('assinatura/{token}/validar-cpf', [AssinaturaPublicaController::class, 'validarCpf'])->name('assinatura.publica.validar-cpf')->middleware('throttle:20,1');
        Route::get('assinatura/{token}/codigo', [AssinaturaPublicaController::class, 'codigo'])->name('assinatura.publica.codigo')->middleware('throttle:20,1');
        Route::post('assinatura/{token}/validar-codigo', [AssinaturaPublicaController::class, 'validarCodigo'])->name('assinatura.publica.validar-codigo')->middleware('throttle:20,1');
        Route::get('assinatura/{token}/pdf', [AssinaturaPublicaController::class, 'pdf'])->name('assinatura.publica.pdf')->middleware('throttle:30,1');
        Route::post('assinatura/{token}/assinar', [AssinaturaPublicaController::class, 'assinar'])->name('assinatura.publica.assinar')->middleware('throttle:20,1');
        Route::post('assinatura/{token}/recusar', [AssinaturaPublicaController::class, 'recusar'])->name('assinatura.publica.recusar')->middleware('throttle:20,1');
    });

    Route::post('documentos/uploadAnexos', [DocumentosPreAdmissaoController::class, 'uploadAnexos'])->name('documentos.upload-anexos');
    Route::get('documentos/anexo/{arquivo}', [DocumentosPreAdmissaoController::class, 'anexoShow'])->name('documentos.anexo-show')->middleware('signed:relative');
    Route::get('documentos/anexoDownload/{arquivo}', [DocumentosPreAdmissaoController::class, 'download'])->name('documentos.anexo-download')->middleware('signed:relative');
    Route::delete('documentos/anexo/{arquivo}', [DocumentosPreAdmissaoController::class, 'anexoDelete'])->name('documentos.anexo-delete')->middleware('signed:relative');
});

// Rotas de pesquisa clima protegidas
Route::group(['as' => 'pesquisaclima.'], function () {
    // Provas
    Route::post('pesquisaclima/autenticar', [PesquisaClimaController::class, 'autenticar'])
        ->middleware('throttle:15,1')
        ->name('pesquisaclima.autenticar');

    Route::get('pesquisaclima', [PesquisaClimaController::class, 'index'])->name('pesquisaclima.index');
    Route::post('pesquisaclima', [PesquisaClimaController::class, 'store'])->name('pesquisaclima.store');
});
