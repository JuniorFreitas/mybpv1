<?php

namespace App\Http\Controllers;

use App\Domain\Whatsapp\Services\WhatsappConfigService;
use App\Http\Requests\Cadastros\RecuperaSenhaRequest;
use App\Http\Requests\Cadastros\StoreUserRequest;
use App\Http\Requests\Cadastros\UpdatePerfilUsuarioRequest;
use App\Http\Requests\Cadastros\UpdateUserRequest;
use App\Http\Requests\WhatsappPreferenciasUsuarioRequest;
use App\Jobs\JobBoasVindas;
use App\Jobs\JobRecuperaSenha;
use App\Models\Arquivo;
use App\Models\Cliente;
use App\Models\ClienteConfig;
use App\Models\ClienteFilial;
use App\Models\Curriculo;
use App\Models\GrupoCloud;
use App\Models\Papel;
use App\Models\RecrutamentoHistorico;
use App\Models\RecuperacaoSenha;
use App\Models\TipoRecebeEmail;
use App\Models\User;
use App\Models\TelefoneCurriculo;
use DB;
use Illuminate\Http\Request;
use MasterTag\DataHora;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $listaEmpresas = Cliente::whereAtivo(true)->get(['id', 'nome_fantasia']);
        $empresaId = auth()->user()->empresa_id;
        $isMybpEmpresa = $empresaId === User::MYBP_EMPRESA_ID;
        $canInsert = auth()->user()->can('usuario_usuarios_insert');
        $canUpdate = auth()->user()->can('usuario_usuarios_update');
        $canDelete = auth()->user()->can('usuario_usuarios_delete');
        $podeSimular = (int) auth()->user()->grupo_id === 1;
        $urlAtualizar = route('g.usuarios.usuarios.atualizar');

        return view('g.usuarios.usuarios.index', compact(
            'listaEmpresas',
            'empresaId',
            'isMybpEmpresa',
            'canInsert',
            'canUpdate',
            'canDelete',
            'podeSimular',
            'urlAtualizar'
        ));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreUserRequest $request)
    {
        $dados = $this->dadosSegurosCadastroUsuario($request);
        $password = \Str::random(8);
        $dados['password'] = bcrypt($password);
        $dados['cadastrou'] = auth()->id();

        JobBoasVindas::dispatch([
            'nome' => $dados['nome'],
            'email' => $dados['login'],
            'empresa_id' => $dados['empresa_id'],
            'senha' => $password,
        ]);

        try {
            DB::beginTransaction();

            $usuario = User::create($dados);

            if (isset($dados['user_recebe_email'])) {
                unset($dados['user_recebe_email'][0]);
                foreach ($dados['user_recebe_email'] as $index => $email) {
                    $usuario->UserRecebeEmail()->attach($index, ['ativo' => $email == null ? false : true]);
                }
            }

            $this->processarTelefones($usuario, $dados['telefones'] ?? []);
            $this->salvarWhatsappPreferenciasAdmin($usuario, $dados['whatsapp_preferencias'] ?? null);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'msg' => 'Erro ao cadastrar usuário',
            ], 400);
        }

        return response()->json([], 201);

    }


    public function show(User $user)
    {
        //
    }


    public function edit(User $usuario)
    {
        $this->authorize('usuario_usuarios_update');
        $this->assertUsuarioGerenciavel($usuario);
        $usuario->load('papel:id,nome', 'Empresa', 'UserRecebeEmail', 'GestorSuperior:id,nome');
        $usuario->setRelation(
            'telefones',
            TelefoneCurriculo::where('curriculo_id', $usuario->id)->get()
        );

        $ids_form = array();
        foreach ($usuario->UserRecebeEmail as $f) {
            $ids_form[$f->pivot->tipo_email_id] = $f->pivot->ativo;
        }

        $formulario_vazio = collect($ids_form);

        $papeis = Papel::whereEmpresaId($usuario->empresa_id)->NotClinica()->orderBy('nome');
        $cloud = GrupoCloud::whereEmpresaId($usuario->empresa_id)->orderBy('nome')->get();

        return response()->json([
            'usuario' => $usuario,
            'papeis' => $papeis->get(),
            'cloud' => $cloud,
            'formulario_vazio' => $formulario_vazio,
            'whatsapp_liberado' => $this->whatsappLiberadoParaEmpresa((int) $usuario->empresa_id),
            'whatsapp_preferencias' => app(WhatsappConfigService::class)->listPreferenciasUsuarioForApi(
                (int) $usuario->id,
                (int) $usuario->empresa_id,
            ),
        ], 200);
    }


    public function update(UpdateUserRequest $request, User $usuario)
    {
        $this->assertUsuarioGerenciavel($usuario);
        $dados = $this->dadosSegurosAtualizacaoUsuario($request, $usuario);

        try {
            DB::beginTransaction();

            if (isset($dados['user_recebe_email'])) {
                    if (count($usuario->UserRecebeEmail) == 0) {
                        unset($dados['user_recebe_email'][0]);
                        foreach ($dados['user_recebe_email'] as $index => $email) {
                            $usuario->UserRecebeEmail()->attach($index, ['ativo' => $email == null ? false : true]);
                        }
                    } else if (count($usuario->UserRecebeEmail) < count($dados['user_recebe_email'])) {
                        foreach ($dados['user_recebe_email'] as $index => $email) {
                            $usuario->UserRecebeEmail()->detach($index);
                            $usuario->UserRecebeEmail()->attach($index, ['ativo' => $email == null ? false : true]);
                        }
                    } else {
                        foreach ($dados['user_recebe_email'] as $index => $email) {
                            $usuario->UserRecebeEmail()->updateExistingPivot($index, ['ativo' => $email]);
                        }
                    }
                }

                $this->excluirTelefones($usuario, $dados['telefonesDelete'] ?? []);
                $this->processarTelefones($usuario, $dados['telefones'] ?? []);
                $this->salvarWhatsappPreferenciasAdmin($usuario, $dados['whatsapp_preferencias'] ?? null);

                // Nunca mass-assign de password/api_token/empresa_id via request cru.
                $usuario->update($dados);

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();

                return response()->json([
                    'msg' => 'Erro ao atualizar os dados do usuário',
                ], 400);
            }

            return response()->json([], 201);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Models\User $user
     * @return \Illuminate\Http\Response
     */
    public function destroy(User $usuario)
    {
        $this->authorize('usuario_usuarios_delete');
        $this->assertUsuarioGerenciavel($usuario);
        $usuario->delete();
    }

    public function getUsuario()
    {
        $user = auth()->user();
        $clienteFuncionario = $user->ClienteFuncionarios->first();

        // Respeita o global scope de Cliente (ClientesEmpresa). Se o pivot
        // cliente_funcionarios apontar para cliente fora do tenant, a relação
        // vem null e area_id cai em 0 — evita 500 sem vazar área cross-tenant.
        $areaId = (int) ($clienteFuncionario?->Cliente?->area_id ?? 0);

        $whatsappLiberado = ClienteConfig::select('envia_whatsapp')
            ->whereClienteId($user->empresa_id)
            ->first();
        $temfilial = ClienteFilial::select('id')
            ->whereEmpresaId($user->empresa_id)
            ->whereAtivo(true)
            ->first();
        // empresa_id do usuário autenticado; scope aplica, sem ID externo.
        $apelido = Cliente::query()
            ->whereKey($user->empresa_id)
            ->value('apelido');

        $usuario = [
            'cliente_id' => $user->empresa_id,
            'area_id' => $areaId,
            'config_empresa' => $user->EmpresaPontoConfiguracoes,
            'empresa_configuracoes' => $user->EmpresaConfiguracoes,
            'empresa_id' => $user->empresa_id,
            'user_id' => $user->id,
            'nome' => $user->nome,
            'whatsappLiberado' => $whatsappLiberado ? $whatsappLiberado->envia_whatsapp : false,
            'podeConfigurarWhatsapp' => $user->can('configuracao_whatsapp') || $user->can('administracao_clientes'),
            'podeConfigurarPreferenciasWhatsapp' => $user->can('preferencias_notificacao_whatsapp'),
            'temFilial' => (bool) $temfilial,
            'apelido' => $apelido,
            'cnpjs' => (new Cliente())->Cnpjs((int) $user->empresa_id),
            'gestao_rh' => $user->can('privilegio_gestao_rh'),
        ];

        return response()->json($usuario, 200);
    }

    public function ativaDesativa(Request $request)
    {

        $this->authorize('usuario_usuarios_update');
        $user = User::select('id', 'ativo', 'empresa_id')->findOrFail($request->id);
        $this->assertUsuarioGerenciavel($user);
        $user->ativo = !$user->ativo;
        $user->save();
        $user->refresh();
        return response()->json(['ativo' => $user->ativo], 201);
    }

    public function atualizar(Request $request)
    {
        $this->authorize('usuario_usuarios');
        $porPagina = $request->get('porPagina');

        $resultado = User::with('Papel:id,nome')
            ->with('Empresa:id,nome_fantasia')
            ->whereIn('tipo', User::TIPOS_USUARIOS_COMUNS)
            ->where('empresa_id', auth()->user()->empresa_id);

        if (auth()->user()->empresa_id === User::MYBP_EMPRESA_ID) {
            $resultado = User::with('Papel:id,nome', 'Empresa')
                ->whereNotIn('tipo', [User::CANDIDATO, User::EMPRESA]);
        }

        if ($request->filled('campoBusca')) {
            $resultado->where('nome', 'like', '%' . $request->campoBusca . '%');
        }

        if ($request->filled('campoLogin')) {
            $resultado->where('login', 'like', '%' . $request->campoLogin . '%');
        }

        if ($request->filled('campoEmpresa')) {
            $resultado->whereEmpresaId($request->campoEmpresa);
        }

        if ($request->filled('campoGrupo')) {
            $resultado->whereGrupoId($request->campoGrupo);
        }

        if ($request->filled('campoTipo')) {
            $resultado->whereTipo($request->campoTipo);
        }

        if ($request->filled('campoStatus')) {
            $resultado->whereAtivo($request->campoStatus);
        }


//        dd($resultado->toSql(), $resultado->getBindings());
        $empresa = auth()->user()->empresa_id;

        $tipo_email = TipoRecebeEmail::all();

        $ids_form = array();
        foreach ($tipo_email as $f) {
            $ids_form[$f->id] = false;
        }

        $formulario_vazio = collect($ids_form);

        $resultado = $resultado->orderBy('nome')->paginate($porPagina);

        $lista_tipos = $empresa == User::MYBP_EMPRESA_ID ? User::TIPOS_USUARIOS_GERENCIAIS : User::TIPOS_USUARIOS_COMUNS;

        // MyBPIN: grupos da empresa filtrada; demais empresas: grupos da própria empresa
        $empresaGrupos = (int) $empresa;
        if ((int) $empresa === User::MYBP_EMPRESA_ID && $request->filled('campoEmpresa')) {
            $empresaGrupos = (int) $request->campoEmpresa;
        }

        $lista_grupos = collect();
        if (!((int) $empresa === User::MYBP_EMPRESA_ID && !$request->filled('campoEmpresa'))) {
            $lista_grupos = Papel::whereEmpresaId($empresaGrupos)
                ->where('master', false)
                ->where('nome', 'not like', '% - Clinica Exame')
                ->orderBy('nome')
                ->get();
        }

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'resultado' => $resultado->items(),
                'empresa' => $empresa,
                'tipo_email' => $tipo_email,
                'formulario_vazio' => $formulario_vazio,
                'lista_tipos' => $lista_tipos,
                'lista_grupos' => $lista_grupos,
                'tipos_usuarios_gerenciais' => User::TIPOS_USUARIOS_GERENCIAIS,
            ],
        ]);

    }

    public function buscaGrupoEmpresa($empresa_id)
    {
        $empresaId = (int) $empresa_id;
        $authEmpresaId = (int) auth()->user()->empresa_id;

        // Só MyBPIN pode consultar grupos de outra empresa
        if ($authEmpresaId !== User::MYBP_EMPRESA_ID && $empresaId !== $authEmpresaId) {
            return response()->json(['msg' => 'Não autorizado'], 403);
        }

        $papeis = Papel::whereEmpresaId($empresaId)
            ->where('master', false)
            ->where('nome', 'not like', '% - Clinica Exame')
            ->orderBy('nome')
            ->get();

        // GrupoCloud tem TenantTrait: sem withoutGlobalScopes só retorna a empresa logada
        $grupo_cloud = GrupoCloud::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->get();

        return response()->json(['papeis' => $papeis, 'cloud' => $grupo_cloud], 200);
    }

    public function perfilUsuario($id)
    {
        if ((int) auth()->id() !== (int) $id) {
            return response()->json(['msg' => 'Não autorizado'], 403);
        }

        $user = User::findOrFail($id)->load('FotoPerfil');

        return response()->json(['user' => $user]);
    }

    public function atualizaPerfilUsuario(UpdatePerfilUsuarioRequest $request, $id)
    {
        $usuario = User::findOrFail($id);
        $dados = $request->validated();
        $usuario->update([
            'nome' => $dados['nome'],
            'login' => $dados['login'],
        ]);

        if (isset($dados['foto_perfilDel'])) {
            foreach ($dados['foto_perfilDel'] as $id_anexo) {
                $arquivo = Arquivo::query()
                    ->whereKey((int) $id_anexo)
                    ->where('disco', Arquivo::DISCO_PERFIL_USUARIO)
                    ->where('quem_enviou', auth()->id())
                    ->first();
                if ($arquivo) {
                    $arquivo->excluir();
                }
            }
        }

        if (isset($dados['foto_perfil'])) {
            foreach ($dados['foto_perfil'] as $anexo) {
                $chave = trim((string) ($anexo['chave'] ?? ''));
                if ($chave === '') {
                    continue;
                }
                $arquivo = Arquivo::query()
                    ->whereKey((int) ($anexo['id'] ?? 0))
                    ->where('chave', $chave)
                    ->where('temporario', true)
                    ->where('disco', Arquivo::DISCO_PERFIL_USUARIO)
                    ->where('quem_enviou', auth()->id())
                    ->first();
                if ($arquivo) {
                    $arquivo->temporario = false;
                    $arquivo->chave = '';
                    $arquivo->save();
                    $usuario->FotoPerfil()->attach($arquivo->id);
                }
            }
        }

        return response()->json([], 201);
    }

    public function solicitaRecuperaSenha(Request $request)
    {
        $mensagemGenerica = 'Se o login informado existir, enviaremos um e-mail com instruções. Verifique a caixa de entrada e o SPAM.';

        $usuario = User::whereLogin(trim(mb_strtolower($request->login)))
            ->whereAtivo(true)
            ->first();
        if ($usuario) {
            try {
                DB::beginTransaction();
                $exp = new DataHora();
                $exp->addHora(6);
                $recSenha = $usuario->RecuperacaoSenha()->create([
                    'token' => \Str::random(64),
                    'expiracao' => $exp->dataHoraInsert(),
                    'ip_solicitacao' => $request->ip(),
                    'solicitacao' => (new DataHora())->dataHoraInsert(),
                    'recuperado' => false
                ]);
                DB::commit();
                JobRecuperaSenha::dispatch([
                    'nome' => $usuario->nome,
                    'email' => $usuario->login,
                    'token' => $recSenha->token,
                    'empresa_id' => $usuario->empresa_id,
                    'expiracao' => $recSenha->expiracao
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['msg' => 'Erro ao enviar solicitação de recuperação de senha'], 400);
            }
        }

        return response()->json(['msg' => $mensagemGenerica], 200);
    }

    public function recuperaSenhaPost(RecuperaSenhaRequest $request)
    {
        $usuario = null;

        DB::transaction(function () use ($request, &$usuario) {
            $recuperacao = RecuperacaoSenha::whereToken($request->token)
                ->where('recuperado', false)
                ->where('expiracao', '>=', (new DataHora())->dataHoraInsert())
                ->lockForUpdate()
                ->first();

            if (!$recuperacao) {
                return;
            }

            $recuperacao->update([
                'ip_recuperacao' => $request->ip(),
                'recuperacao' => (new DataHora())->dataInsert(),
                'recuperado' => true
            ]);

            // Invalida outros tokens de recuperação ainda abertos do mesmo usuário
            RecuperacaoSenha::where('user_id', $recuperacao->user_id)
                ->where('recuperado', false)
                ->where('id', '!=', $recuperacao->id)
                ->update(['recuperado' => true]);

            $usuario = User::find($recuperacao->user_id);
            if ($usuario) {
                $usuario->update([
                    'password' => bcrypt($request->novaSenha),
                    'password_changed_at' => now(),
                    'temp' => false,
                ]);
                $usuario->tokens()->delete();
            }
        });

        if ($usuario) {
            $mfa = app(\App\Services\Auth\MfaLoginService::class);
            if ($mfa->empresaExigeMfa($usuario) && !$mfa->dispositivoConfiavel($usuario, $request)) {
                try {
                    $mfa->iniciarChallenge($usuario, $request, false);
                } catch (\RuntimeException $e) {
                    return response()->json([
                        'msg' => 'Senha alterada. Faça login e conclua a verificação em duas etapas.',
                        'mfa_required' => true,
                        'redirect' => route('login'),
                    ], 201);
                }

                return response()->json([
                    'msg' => 'Senha recuperada. Informe o código de verificação para continuar.',
                    'mfa_required' => true,
                    'redirect' => route('login.mfa.show'),
                ], 201);
            }

            \Auth::login($usuario);
            $request->session()->regenerate();

            return response()->json(['msg' => 'Senha recuperada com sucesso'], 201);
        }

        return response()->json(['msg' => 'Token inválido'], 404);
    }

    public function recuperaSenha(Request $request, $token)
    {
        $recuperacao = RecuperacaoSenha::whereToken($token)->whereRecuperado(false)
            ->where('expiracao', '>=', (new DataHora())->dataHoraInsert())
            ->first();

        if ($recuperacao) {
            return view('recupera-senha', compact('recuperacao'));
        } else {
            abort(404);
        }
    }

    public function simularUsuario(Request $request)
    {
        $ator = auth()->user();
        if ((int) $ator->grupo_id !== 1 || (int) $ator->empresa_id !== User::MYBP_EMPRESA_ID) {
            return response()->json(['simulacao' => false, 'msg' => 'Não autorizado'], 403);
        }

        $alvoId = (int) $request->input('user_id');
        $alvo = User::find($alvoId);
        if (!$alvo) {
            return response()->json(['simulacao' => false, 'msg' => 'Usuário não encontrado'], 404);
        }

        $request->session()->put('impersonator_id', $ator->id);
        \Auth::loginUsingId($alvo->id);
        $request->session()->regenerate();

        activity('simular_usuario')
            ->causedBy($ator)
            ->performedOn($alvo)
            ->withProperties([
                'ator_id' => $ator->id,
                'alvo_id' => $alvo->id,
                'alvo_empresa_id' => $alvo->empresa_id,
            ])
            ->log('simular_usuario');

        return response()->json(['simulacao' => true], 200);
    }

    public function uploadAnexos(Request $request)
    {
        return Arquivo::uploadAnexos($request, Arquivo::MIMEAPENASIMAGENS, Arquivo::DISCO_PERFIL_USUARIO);
    }

    public function anexoShow(Request $request, $arquivo)
    {
        $this->assertAnexoPerfilProprio($arquivo);

        return Arquivo::anexoShow(Arquivo::DISCO_PERFIL_USUARIO, $arquivo);
    }

    /**
     * Retorna anexo de perfil em base64 (JSON). Usa o mesmo cache de anexoShow.
     */
    public function anexoShowBase64(Request $request, $arquivo)
    {
        $this->assertAnexoPerfilProprio($arquivo);
        $data = Arquivo::getPerfilAnexoContentAndMime($arquivo);
        if ($data === null) {
            abort(404);
        }
        return response()->json([
            'base64' => base64_encode($data['content']),
            'mime' => $data['mime'],
        ]);
    }

    public function anexoDelete(Request $request, $arquivo)
    {
        $this->assertAnexoPerfilProprio($arquivo);

        return Arquivo::anexoDelete(Arquivo::DISCO_PERFIL_USUARIO, $arquivo);
    }

    //anexo ou foto
    public function download(Request $request, $arquivo)
    {
        $this->assertAnexoPerfilProprio($arquivo);

        return Arquivo::anexoDownload(Arquivo::DISCO_PERFIL_USUARIO, $arquivo);
    }

    public function telefoneDeveAtualizar()
    {
        $usuario = auth()->user();

        if (!$usuario->termos) {
            return response()->json(['mostrar' => false]);
        }

        $status = $this->statusTelefoneUsuario($usuario);

        if (!$status['precisa']) {
            return response()->json(['mostrar' => false]);
        }

        $mensagens = [
            'sem_telefone' => 'Você ainda não possui telefone cadastrado. Atualize seus dados para continuar utilizando a plataforma.',
            'sem_principal' => 'Nenhum telefone está marcado como principal. Marque um contato principal para continuar.',
        ];

        return response()->json([
            'mostrar' => true,
            'motivo' => $status['motivo'],
            'mensagem' => $mensagens[$status['motivo']] ?? '',
            'telefones' => $status['telefones']->values(),
        ]);
    }

    public function atualizarTelefoneUsuario(Request $request)
    {
        $usuario = auth()->user();
        $dados = $request->input();
        $telefones = $dados['telefones'] ?? [];

        $telefonesComNumero = array_values(array_filter($telefones, function ($telefone) {
            return trim((string) ($telefone['numero'] ?? '')) !== '';
        }));

        if (count($telefonesComNumero) === 0) {
            return response()->json(['msg' => 'Informe pelo menos um telefone'], 400);
        }

        $temPrincipal = collect($telefonesComNumero)->contains(function ($telefone) {
            return filter_var($telefone['principal'] ?? false, FILTER_VALIDATE_BOOLEAN);
        });

        if (!$temPrincipal) {
            return response()->json(['msg' => 'Marque um telefone como principal'], 400);
        }

        try {
            DB::beginTransaction();
            $this->excluirTelefones($usuario, $dados['telefonesDelete'] ?? []);
            $this->processarTelefones($usuario, $telefones);
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['msg' => 'Erro ao atualizar telefone'], 400);
        }

        $status = $this->statusTelefoneUsuario($usuario->fresh());
        if ($status['precisa']) {
            return response()->json(['msg' => 'Não foi possível validar o telefone principal'], 400);
        }

        return response()->json([], 201);
    }

    public function whatsappPreferenciasModelo(Request $request, WhatsappConfigService $configService)
    {
        $this->authorize('usuario_usuarios');

        $empresaId = $this->resolverEmpresaIdParaPreferencias($request);

        return response()->json([
            'whatsapp_liberado' => $this->whatsappLiberadoParaEmpresa($empresaId),
            'preferencias' => $this->preferenciasPadraoParaEmpresa($configService, $empresaId),
        ]);
    }

    public function showWhatsappPreferencias(WhatsappConfigService $configService)
    {
        $user = auth()->user();

        if (!$user->can('preferencias_notificacao_whatsapp')) {
            abort(403, 'Sem permissão para configurar preferências de WhatsApp.');
        }

        return response()->json([
            'whatsapp_liberado' => (bool) ClienteConfig::query()
                ->where('cliente_id', $user->empresa_id)
                ->value('envia_whatsapp'),
            'preferencias' => $configService->listPreferenciasUsuarioForApi(
                (int) $user->id,
                (int) $user->empresa_id,
            ),
        ]);
    }

    public function updateWhatsappPreferencias(
        WhatsappPreferenciasUsuarioRequest $request,
        WhatsappConfigService $configService,
    ) {
        $user = auth()->user();
        $configService->savePreferenciasUsuario((int) $user->id, $request->input('preferencias', []));

        return response()->json([
            'success' => true,
            'preferencias' => $configService->listPreferenciasUsuarioForApi(
                (int) $user->id,
                (int) $user->empresa_id,
            ),
        ]);
    }

    private function statusTelefoneUsuario(User $usuario): array
    {
        $telefones = TelefoneCurriculo::where('curriculo_id', $usuario->id)->get();
        $telefonesValidos = $telefones->filter(function ($telefone) {
            return trim((string) $telefone->numero) !== '';
        });

        if ($telefonesValidos->isEmpty()) {
            return [
                'precisa' => true,
                'motivo' => 'sem_telefone',
                'telefones' => $telefones,
            ];
        }

        $temPrincipal = $telefonesValidos->contains(function ($telefone) {
            return (bool) $telefone->principal;
        });

        if (!$temPrincipal) {
            return [
                'precisa' => true,
                'motivo' => 'sem_principal',
                'telefones' => $telefones,
            ];
        }

        return [
            'precisa' => false,
            'motivo' => null,
            'telefones' => $telefones,
        ];
    }

    private function processarTelefones(User $usuario, array $telefones): void
    {
        $this->garantirCurriculoUsuario($usuario);

        foreach ($telefones as $telefone) {
            if (empty($telefone['numero'])) {
                continue;
            }

            $dados = [
                'tipo' => $telefone['tipo'] ?? TelefoneCurriculo::TIPO_CELULAR,
                'pais' => $telefone['pais'] ?? '55',
                'numero' => $telefone['numero'],
                'ramal' => $telefone['ramal'] ?? null,
                'detalhe' => $telefone['detalhe'] ?? null,
                'principal' => filter_var($telefone['principal'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'curriculo_id' => $usuario->id,
            ];

            if (!empty($telefone['id']) && (int) $telefone['id'] > 0) {
                $telefoneExistente = TelefoneCurriculo::where('id', $telefone['id'])
                    ->where('curriculo_id', $usuario->id)
                    ->first();

                if (!$telefoneExistente) {
                    continue;
                }

                $dadosAnteriores = $telefoneExistente->toArray();
                $telefoneExistente->update($dados);

                RecrutamentoHistorico::registrar(
                    $usuario->id,
                    RecrutamentoHistorico::ACAO_TELEFONE_ATUALIZADO,
                    RecrutamentoHistorico::MODULO_TELEFONE,
                    null,
                    "Telefone {$dados['numero']} foi atualizado",
                    $dadosAnteriores,
                    $telefoneExistente->fresh()->toArray()
                );
            } else {
                $novoTelefone = TelefoneCurriculo::create($dados);

                RecrutamentoHistorico::registrar(
                    $usuario->id,
                    RecrutamentoHistorico::ACAO_TELEFONE_ADICIONADO,
                    RecrutamentoHistorico::MODULO_TELEFONE,
                    null,
                    "Telefone {$dados['numero']} foi adicionado",
                    null,
                    $novoTelefone->toArray()
                );
            }
        }
    }

    private function excluirTelefones(User $usuario, array $telefonesDelete): void
    {
        foreach ($telefonesDelete as $telefoneId) {
            $telefone = TelefoneCurriculo::where('id', $telefoneId)
                ->where('curriculo_id', $usuario->id)
                ->first();

            if (!$telefone) {
                continue;
            }

            RecrutamentoHistorico::registrar(
                $usuario->id,
                RecrutamentoHistorico::ACAO_TELEFONE_REMOVIDO,
                RecrutamentoHistorico::MODULO_TELEFONE,
                null,
                "Telefone {$telefone->numero} foi removido",
                $telefone->toArray(),
                null
            );

            $telefone->delete();
        }
    }

    private function garantirCurriculoUsuario(User $usuario): void
    {
        $curriculoExiste = Curriculo::withoutGlobalScopes()
            ->where('id', $usuario->id)
            ->exists();

        if ($curriculoExiste) {
            return;
        }

        Curriculo::withoutGlobalScopes()->create([
            'id' => $usuario->id,
            'cpf' => $this->cpfPlaceholderUsuario($usuario->id),
            'nome' => $usuario->nome,
            'email' => $usuario->login,
            'nascimento' => '1900-01-01',
        ]);
    }

    private function resolverEmpresaIdParaPreferencias(Request $request): int
    {
        $empresaId = (int) ($request->input('empresa_id') ?: auth()->user()->empresa_id);

        if (
            auth()->user()->empresa_id !== User::MYBP_EMPRESA_ID
            && $empresaId !== (int) auth()->user()->empresa_id
        ) {
            $empresaId = (int) auth()->user()->empresa_id;
        }

        return $empresaId;
    }

    private function whatsappLiberadoParaEmpresa(int $empresaId): bool
    {
        return (bool) ClienteConfig::query()
            ->where('cliente_id', $empresaId)
            ->value('envia_whatsapp');
    }

    /** @return array<int, array<string, mixed>> */
    private function preferenciasPadraoParaEmpresa(WhatsappConfigService $configService, int $empresaId): array
    {
        return array_map(static function (array $item) {
            return [
                'modulo' => $item['modulo'],
                'receber' => true,
                'habilitado_empresa' => (bool) $item['habilitado'],
                'tipos' => $item['tipos'],
            ];
        }, $configService->listModulosHabilitadosForApi($empresaId));
    }

    private function salvarWhatsappPreferenciasAdmin(User $usuario, mixed $preferencias): void
    {
        if (!is_array($preferencias)) {
            return;
        }

        app(WhatsappConfigService::class)->savePreferenciasUsuario((int) $usuario->id, $preferencias);
    }

    private function cpfPlaceholderUsuario(int $userId): string
    {
        return '9' . str_pad((string) $userId, 10, '0', STR_PAD_LEFT);
    }

    /**
     * Impede IDOR/BOLA cross-tenant em usuários. Empresa MyBP (master) pode gerenciar qualquer tenant.
     */
    private function assertUsuarioGerenciavel(User $usuario): void
    {
        $ator = auth()->user();
        if ((int) $ator->empresa_id === User::MYBP_EMPRESA_ID) {
            return;
        }

        abort_unless((int) $usuario->empresa_id === (int) $ator->empresa_id, 404);
    }

    /**
     * Campos permitidos no create — nunca aceita password/api_token do cliente.
     *
     * @return array<string, mixed>
     */
    private function dadosSegurosCadastroUsuario(StoreUserRequest $request): array
    {
        $dados = $request->safe()->only(['nome', 'login', 'tipo', 'ativo', 'empresa_id']);
        $extras = $request->only([
            'logradouro', 'complemento', 'bairro', 'municipio', 'uf', 'cep',
            'grupo_id', 'grupo_cloud_id', 'gestor', 'gestor_superior_id',
            'privilegio_gestor_area', 'privilegio_gestor_centro_custo',
            'user_recebe_email', 'telefones', 'whatsapp_preferencias',
        ]);

        $dados = array_merge($extras, $dados);

        if ((int) auth()->user()->empresa_id !== User::MYBP_EMPRESA_ID) {
            $dados['empresa_id'] = (int) auth()->user()->empresa_id;
        } else {
            $dados['empresa_id'] = (int) ($dados['empresa_id'] ?? auth()->user()->empresa_id);
        }

        unset($dados['password'], $dados['api_token']);
        $this->validarGruposPermitidosParaEmpresa($dados, (int) $dados['empresa_id']);

        return $dados;
    }

    /**
     * Campos permitidos no update — bloqueia privilege escalation via mass assignment.
     *
     * @return array<string, mixed>
     */
    private function dadosSegurosAtualizacaoUsuario(UpdateUserRequest $request, User $usuario): array
    {
        $dados = $request->safe()->only(['nome', 'login', 'tipo', 'ativo']);
        $extras = $request->only([
            'logradouro', 'complemento', 'bairro', 'municipio', 'uf', 'cep',
            'grupo_id', 'grupo_cloud_id', 'gestor', 'gestor_superior_id',
            'privilegio_gestor_area', 'privilegio_gestor_centro_custo',
            'user_recebe_email', 'telefones', 'telefonesDelete', 'whatsapp_preferencias',
        ]);

        $dados = array_merge($extras, $dados);

        // Tenant do alvo permanece; só master MyBP pode mover empresa.
        if ((int) auth()->user()->empresa_id === User::MYBP_EMPRESA_ID && $request->filled('empresa_id')) {
            $dados['empresa_id'] = (int) $request->input('empresa_id');
        } else {
            $dados['empresa_id'] = (int) $usuario->empresa_id;
        }

        unset($dados['password'], $dados['api_token']);
        $this->validarGruposPermitidosParaEmpresa($dados, (int) $dados['empresa_id']);

        return $dados;
    }

    /**
     * Garante que grupo_id (Papel) e grupo_cloud_id pertençam ao tenant alvo
     * e impede que usuários não-MyBP atribuam papéis master ou de outras empresas.
     *
     * @param array<string, mixed> $dados
     */
    private function validarGruposPermitidosParaEmpresa(array &$dados, int $empresaAlvoId): void
    {
        $atorEhMybp = (int) auth()->user()->empresa_id === User::MYBP_EMPRESA_ID;

        if (array_key_exists('grupo_id', $dados) && $dados['grupo_id'] !== null && $dados['grupo_id'] !== '') {
            $grupoId = (int) $dados['grupo_id'];
            $query = Papel::where('id', $grupoId)->where('empresa_id', $empresaAlvoId);
            if (!$atorEhMybp) {
                $query->where('master', false);
            }
            abort_unless($query->exists(), 403, 'Perfil de acesso não permitido para esta empresa.');
            $dados['grupo_id'] = $grupoId;
        }

        if (array_key_exists('grupo_cloud_id', $dados) && $dados['grupo_cloud_id'] !== null && $dados['grupo_cloud_id'] !== '') {
            $grupoCloudId = (int) $dados['grupo_cloud_id'];
            $existe = \App\Models\GrupoCloud::withoutGlobalScopes()
                ->where('id', $grupoCloudId)
                ->where('empresa_id', $empresaAlvoId)
                ->exists();
            abort_unless($existe, 403, 'Grupo Cloud não permitido para esta empresa.');
            $dados['grupo_cloud_id'] = $grupoCloudId;
        }
    }

    private function assertAnexoPerfilProprio(string $arquivo): Arquivo
    {
        $model = Arquivo::findByArquivo(Arquivo::sanitizarPathStorage($arquivo));
        abort_unless(
            $model
            && $model->disco === Arquivo::DISCO_PERFIL_USUARIO
            && (int) $model->quem_enviou === (int) auth()->id(),
            404
        );

        return $model;
    }
}
