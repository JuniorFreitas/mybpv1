<?php

namespace App\Models;

use App\Infrastructure\Whatsapp\WhatsappNotificationGateService;
use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\User
 *
 * @property int $id
 * @property string $nome
 * @property string|null $logradouro
 * @property string|null $complemento
 * @property string|null $bairro
 * @property string|null $municipio
 * @property string|null $uf
 * @property string|null $cep
 * @property string|null $login
 * @property string|null $password
 * @property string $tipo
 * @property int|null $grupo_id
 * @property int|null $grupo_cloud_id
 * @property string|null $cadastrou
 * @property bool $ativo
 * @property bool $temp
 * @property Carbon|null $ultimo_acesso
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $remember_token
 * @property bool|null $termos
 * @property string|null $device_token
 * @property string|null $api_token
 * @property int|null $empresa_id
 * @property bool|null $gestor
 * @property Carbon|null $deleted_at
 * @property bool $privilegio_gestor_area
 * @property bool $privilegio_gestor_centro_custo
 * @property-read Collection<int, Arquivo> $ArquivamentoDossie
 * @property-read int|null $arquivamento_dossie_count
 * @property-read Collection<int, AvaliacaoFeedback> $Avaliadores
 * @property-read int|null $avaliadores_count
 * @property-read UsuarioConta|null $BancoConta
 * @property-read Cliente|null $Cliente
 * @property-read Collection<int, User> $ClienteFuncionarios
 * @property-read int|null $cliente_funcionarios_count
 * @property-read Collection<int, User> $ClientesEmpresa
 * @property-read int|null $clientes_empresa_count
 * @property-read Collection<int, Arquivo> $ClientesLogo
 * @property-read int|null $clientes_logo_count
 * @property-read Collection<int, Arquivo> $ClientesMascote
 * @property-read int|null $clientes_mascote_count
 * @property-read Collection<int, Cloud> $Clouds
 * @property-read int|null $clouds_count
 * @property-read EmpresaConfig|null $ConfigEmpresa
 * @property-read Curriculo|null $Curriculo
 * @property-read Cliente|null $DadosEmpresa
 * @property-read Cliente|null $Empresa
 * @property-read ClienteConfig|null $EmpresaConfiguracoes
 * @property-read Collection<int, EmpresaEscala> $EmpresaEscalas
 * @property-read int|null $empresa_escalas_count
 * @property-read EmpresaExame|null $EmpresaExame
 * @property-read Collection<int, User> $EmpresaFuncionarios
 * @property-read int|null $empresa_funcionarios_count
 * @property-read EmpresaConfig|null $EmpresaPontoConfiguracoes
 * @property-read Collection<int, EmpresaEscala> $EscalasFuncionario
 * @property-read int|null $escalas_funcionario_count
 * @property-read Collection<int, Exportacao> $Exportacoes
 * @property-read int|null $exportacoes_count
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read Collection<int, FormaPagamento> $FormasPagamento
 * @property-read int|null $formas_pagamento_count
 * @property-read Fornecedor|null $Fornecedor
 * @property-read Collection<int, User> $FornecedoresEmpresa
 * @property-read int|null $fornecedores_empresa_count
 * @property-read Collection<int, Arquivo> $FotoPerfil
 * @property-read int|null $foto_perfil_count
 * @property-read GrupoCloud|null $GrupoCloud
 * @property-read Collection<int, GrupoCloud> $GrupoClouds
 * @property-read int|null $grupo_clouds_count
 * @property-read Papel|null $Papel
 * @property-read Collection<int, EmpresaPerimetro> $PerimetrosEmpresa
 * @property-read int|null $perimetros_empresa_count
 * @property-read Collection<int, EmpresaPerimetro> $PerimetrosFuncionario
 * @property-read int|null $perimetros_funcionario_count
 * @property-read RecuperacaoSenha|null $RecuperacaoSenha
 * @property-read Collection<int, TipoRecebeEmail> $UserRecebeEmail
 * @property-read int|null $user_recebe_email_count
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read Collection<int, Avaliacao> $avaliadoresFuncionario
 * @property-read int|null $avaliadores_funcionario_count
 * @property mixed $loginl
 * @property-read mixed $privilegios
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection<int, PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 *
 * @method static Builder|User ativoNaoExcluido()
 * @method static \Database\Factories\UserFactory factory(...$parameters)
 * @method static Builder|User newModelQuery()
 * @method static Builder|User newQuery()
 * @method static Builder|User onlyTrashed()
 * @method static Builder|User query()
 * @method static Builder|User tiposGerenciais()
 * @method static Builder|User whereApiToken($value)
 * @method static Builder|User whereAtivo($value)
 * @method static Builder|User whereBairro($value)
 * @method static Builder|User whereCadastrou($value)
 * @method static Builder|User whereCep($value)
 * @method static Builder|User whereComplemento($value)
 * @method static Builder|User whereCreatedAt($value)
 * @method static Builder|User whereDeletedAt($value)
 * @method static Builder|User whereDeviceToken($value)
 * @method static Builder|User whereEmpresaId($value)
 * @method static Builder|User whereGestor($value)
 * @method static Builder|User whereGrupoCloudId($value)
 * @method static Builder|User whereGrupoId($value)
 * @method static Builder|User whereId($value)
 * @method static Builder|User whereLogin($value)
 * @method static Builder|User whereLogradouro($value)
 * @method static Builder|User whereMunicipio($value)
 * @method static Builder|User whereNome($value)
 * @method static Builder|User wherePassword($value)
 * @method static Builder|User wherePrivilegioGestorArea($value)
 * @method static Builder|User wherePrivilegioGestorCentroCusto($value)
 * @method static Builder|User whereRememberToken($value)
 * @method static Builder|User whereTemp($value)
 * @method static Builder|User whereTermos($value)
 * @method static Builder|User whereTipo($value)
 * @method static Builder|User whereUf($value)
 * @method static Builder|User whereUltimoAcesso($value)
 * @method static Builder|User whereUpdatedAt($value)
 * @method static Builder|User withTrashed()
 * @method static Builder|User withoutTrashed()
 *
 * @property bool $require_password_reset Habilita/desabilita reset forçado de senha
 * @property int|null $password_reset_days Quantidade de dias para forçar reset de senha
 * @property Carbon|null $password_changed_at Data da última alteração de senha
 * @property-read Collection<int, UsuarioTelefone> $Telefones
 * @property-read int|null $telefones_count
 *
 * @method static Builder|User wherePasswordChangedAt($value)
 * @method static Builder|User wherePasswordResetDays($value)
 * @method static Builder|User whereRequirePasswordReset($value)
 *
 * @property-read Collection<int, Papel> $UserHabilidades
 * @property-read int|null $user_habilidades_count
 *
 * @method static Builder<static>|User usuariosPrivilegioRh()
 *
 * @mixin \Eloquent
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, LogsActivity, HasActivitylogOptions, SoftDeletes;

    protected static $logFillable = true;

    protected static $logName = 'user';

    protected static $logOnlyDirty = true;

    protected static $submitEmptyLogs = false;

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nome',
        'logradouro',
        'complemento',
        'bairro',
        'municipio',
        'uf',
        'cep',
        'login',
        'password',
        'tipo',
        'grupo_id',
        'grupo_cloud_id',
        //        'cliente_id',
        'cadastrou',
        'ativo',
        'temp',
        'termos',
        'ultimo_acesso',
        'device_token',
        'api_token',
        'empresa_id',
        'gestor',
        'gestor_superior_id',
        'privilegio_gestor_area',
        'privilegio_gestor_centro_custo',
        'require_password_reset',
        'password_reset_days',
        'password_changed_at',
        //        'privilegios'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'int',
        'nome' => 'string',
        'login' => 'string',
        'password' => 'string',
        'grupo_id' => 'int',
        'grupo_cloud_id' => 'int',
        //        'cliente_id' => 'int',
        'tipo' => 'string',
        'email' => 'string',
        'email_verified_at' => 'datetime',
        'logradouro' => 'string',
        'complemento' => 'string',
        'bairro' => 'string',
        'municipio' => 'string',
        'uf' => 'string',
        'cep' => 'string',
        'cadastrou' => 'string',
        'ativo' => 'boolean',
        'temp' => 'boolean',
        'termos' => 'boolean',
        'ultimo_acesso' => 'datetime:d/m/Y H:i:s',
        'device_token' => 'string',
        'api_token' => 'string',
        'empresa_id' => 'int',
        'gestor' => 'boolean',
        'gestor_superior_id' => 'int',
        'privilegio_gestor_area' => 'boolean',
        'privilegio_gestor_centro_custo' => 'boolean',
        'require_password_reset' => 'boolean',
        'password_reset_days' => 'int',
        'password_changed_at' => 'datetime',
    ];

    private $listaDeHabilidade = [];

    public const BPSE = 104; // Empresa BPSE

    public const MYBP_EMPRESA_ID = 100; // Empresa MYBP_EMPRESA_ID

    public const SUPORTE = 'Suporte';

    public const ADMINISTRADOR = 'Administrador';

    public const FUNCIONARIO = 'Funcionario';

    public const EMPRESA = 'Empresa';

    public const GESTOR = 'Gestor';

    public const FORNECEDOR = 'Fornecedor';

    public const CANDIDATO = 'Candidato';

    public const CLINICA_EXAME = 'ClinicaExame';

    public const API = 'Api';

    public const LISTA_SUPORTE = [1, 54831];

    public const TIPOS_USUARIOS_GERENCIAIS = [
        self::SUPORTE,
        self::ADMINISTRADOR,
        self::FUNCIONARIO,
        self::GESTOR,
        self::FORNECEDOR,
    ];

    public const TIPOS_USUARIOS_COMUNS = [
        self::ADMINISTRADOR,
        self::FUNCIONARIO,
        self::FORNECEDOR,
        self::GESTOR,
    ];

    public static function getUser($fields = null)
    {
        if ($fields) {
            return User::find(auth()->id(), $fields);
        }

        return User::find(auth()->id());
    }

    public function limparCacheHabilidades(): void
    {
        $this->listaDeHabilidade = [];
        $this->unsetRelation('papel');
        $this->unsetRelation('Papel');
    }

    // retorna um array de habilidades
    public function listaDeHabilidades()
    {
        if (count($this->listaDeHabilidade) == 0) {
            // buscar no banco qual é o papel dele. e dair fazer o array com todas as habilidades que ele tem
            $lista = collect([]);

            // foreach ($this->papel as $papel) {

            // $habilidades = $papel->habilidades->pluck('nome');

            if (! $this->papel) {
                return [];
            }
            if ($this->papel->empresa_id !== null && (int) $this->papel->empresa_id !== (int) $this->empresa_id) {
                return [];
            }
            $habilidades = $this->papel->habilidades->pluck('nome');
            foreach ($habilidades as $habilidade) {

                if ($lista->search($habilidade) === false) {

                    $lista->push($habilidade);

                }
            }

            // }
            $this->listaDeHabilidade = $lista->toArray();
        }

        return $this->listaDeHabilidade;
    }

    /** @return HasMany<Papel, $this> */
    public function UserHabilidades()
    {
        return $this->hasMany(Papel::class, 'id', 'grupo_id');
    }

    public function getLoginlAttribute($value)
    {
        return trim(mb_strtolower($value));
    }

    public function setUltimoAcessoAttribute($value)
    {
        $datahora = new DataHora($value);
        $this->attributes['ultimo_acesso'] = $datahora->dataHoraInsert();
    }

    // relacionamento Tokens() esta dentro de HasApiTokens::class

    // Modificador ->nascimento
    public function setLoginlAttribute($value)
    {
        $this->attributes['login'] = trim(mb_strtolower($value));
    }

    public function getPrivilegiosAttribute($value)
    {
        return json_decode($value);
    }

    /** @return HasOne<Curriculo, $this> */
    public function Curriculo()
    {
        return $this->hasOne(Curriculo::class, 'id', 'id');
    }

    /** @return BelongsTo<User, $this> */
    public function GestorSuperior()
    {
        return $this->belongsTo(User::class, 'gestor_superior_id', 'id')
            ->select(['id', 'nome', 'login', 'ativo', 'gestor_superior_id']);
    }

    /** @return HasOne<Cliente, $this> */
    public function Cliente()
    {
        return $this->hasOne(Cliente::class, 'id', 'id');
    }

    /** @return HasOne<Cliente, $this> */
    public function Empresa()
    {
        return $this->hasOne(Cliente::class, 'id', 'empresa_id');
    }

    /** @return HasOne<Fornecedor, $this> */
    public function Fornecedor()
    {
        return $this->hasOne(Fornecedor::class, 'id', 'id');
    }

    /** @return HasOne<Papel, $this> */
    public function Papel()
    {
        return $this->hasOne(Papel::class, 'id', 'grupo_id');
    }

    /** @return HasOne<GrupoCloud, $this> */
    public function GrupoCloud()
    {
        return $this->hasOne(GrupoCloud::class, 'id', 'grupo_cloud_id');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'curriculo_id', 'id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function ArquivamentoDossie()
    {
        return $this->belongsToMany(Arquivo::class, 'dossie', 'feedback_id', 'arquivo_id')
            ->withPivot(['tipo', 'feedback_id', 'label'])
            ->whereTipo('ArquivamentoDossie');
    }

    /** @return BelongsToMany<User, $this> */
    public function ClientesEmpresa()
    {
        return $this->belongsToMany(User::class, 'empresa_clientes', 'empresa_id', 'cliente_id', 'empresa_id');
    }

    /** @return BelongsToMany<TipoRecebeEmail, $this> */
    public function UserRecebeEmail()
    {
        return $this->belongsToMany(TipoRecebeEmail::class, 'user_recebe_email', 'user_id', 'tipo_email_id')->withPivot(['ativo']);
    }

    /**
     * Destinatários de e-mail operacional: ativos, com o check do tipo ligado,
     * e fora da lista que não pode receber (ex.: sistema@mybp.com.br).
     */
    public function scopeParaNotificacaoEmail($query, string $tipoEmail, ?int $empresaId = null)
    {
        $bloqueados = self::loginsBloqueadosNotificacao();
        $placeholders = implode(',', array_fill(0, count($bloqueados), '?'));

        $query->where('users.ativo', true)
            ->whereNull('users.deleted_at')
            ->whereNotNull('users.login')
            ->where('users.login', '!=', '')
            ->whereRaw(
                "REPLACE(LOWER(users.login), ' ', '') NOT IN ({$placeholders})",
                $bloqueados
            )
            ->whereHas('UserRecebeEmail', function ($q) use ($tipoEmail) {
                $q->where('tipo_recebe_email.nome', $tipoEmail)
                    ->where('user_recebe_email.ativo', true);
            });

        if ($empresaId !== null) {
            $query->where('users.empresa_id', $empresaId);
        }

        return $query;
    }

    public static function loginsBloqueadosNotificacao(): array
    {
        $lista = config('mail.suppress_recipients', [Sistema::EMAILPADRAO]);
        $lista[] = Sistema::EMAILPADRAO;

        $normalizados = array_map(function ($email) {
            $email = strtolower(trim((string) $email));

            return preg_replace('/\s+/', '', $email) ?: null;
        }, $lista);

        return array_values(array_unique(array_filter($normalizados)));
    }

    public static function elegivelParaNotificacaoEmail(int $userId, string $tipoEmail): bool
    {
        return static::withoutGlobalScopes()
            ->where('users.id', $userId)
            ->paraNotificacaoEmail($tipoEmail)
            ->exists();
    }

    /**
     * Usuário da empresa para escopo de consulta. Evita autenticar como o e-mail de sistema.
     */
    public static function usuarioContextoEmpresa(int $empresaId): ?self
    {
        $base = static::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->where('ativo', true)
            ->whereNull('deleted_at')
            ->whereNotNull('login')
            ->where('login', '!=', '');

        $bloqueados = self::loginsBloqueadosNotificacao();
        $placeholders = implode(',', array_fill(0, count($bloqueados), '?'));

        $usuario = $base->clone()
            ->whereRaw("REPLACE(LOWER(login), ' ', '') NOT IN ({$placeholders})", $bloqueados)
            ->first();

        return $usuario ?: $base->clone()->first();
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function ClientesLogo()
    {
        return $this->belongsToMany(Arquivo::class, 'cliente_logotipo', 'cliente_id', 'arquivo_id', 'empresa_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function ClientesMascote()
    {
        return $this->belongsToMany(Arquivo::class, 'cliente_mascote', 'cliente_id', 'arquivo_id', 'empresa_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function ClienteFuncionarios()
    {
        return $this->belongsToMany(User::class, 'cliente_funcionarios', 'funcionario_id', 'cliente_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function EmpresaFuncionarios()
    {
        return $this->belongsToMany(User::class, 'empresa_funcionarios', 'empresa_id', 'funcionario_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function FornecedoresEmpresa()
    {
        return $this->belongsToMany(User::class, 'empresa_fornecedores', 'empresa_id', 'fornecedor_id', 'empresa_id');
    }

    /** @return HasMany<FormaPagamento, $this> */
    public function FormasPagamento()
    {
        return $this->hasMany(FormaPagamento::class, 'empresa_id', 'id');
    }

    // --------------------------------

    /** @return HasOne<Cliente, $this> */
    public function DadosEmpresa()
    {
        return $this->hasOne(Cliente::class, 'id', 'empresa_id');
    }

    /** @return HasOne<EmpresaConfig, $this> */
    public function ConfigEmpresa()
    {
        return $this->hasOne(EmpresaConfig::class, 'empresa_id', 'empresa_id');
    }

    /** @return HasMany<EmpresaPerimetro, $this> */
    public function PerimetrosEmpresa()
    {
        return $this->hasMany(EmpresaPerimetro::class, 'empresa_id', 'empresa_id');
    }

    /** @return BelongsToMany<EmpresaPerimetro, $this> */
    public function PerimetrosFuncionario()
    {
        return $this->belongsToMany(EmpresaPerimetro::class, 'funcionario_perimetros', 'funcionario_id', 'perimetro_id');
    }

    /** @return HasMany<EmpresaEscala, $this> */
    public function EmpresaEscalas()
    {
        return $this->hasMany(EmpresaEscala::class, 'empresa_id', 'empresa_id');
    }

    /** @return BelongsToMany<EmpresaEscala, $this> */
    public function EscalasFuncionario()
    {
        return $this->belongsToMany(EmpresaEscala::class, 'funcionario_escalas', 'funcionario_id', 'escala_id');
    }

    /** @return BelongsToMany<Avaliacao, $this> */
    public function avaliadoresFuncionario()
    {
        return $this->belongsToMany(Avaliacao::class, 'avaliacoes', 'funcionario_id', 'avaliador_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function FotoPerfil()
    {
        return $this->belongsToMany(Arquivo::class, 'user_anexos', 'user_id', 'arquivo_id');
    }

    /** @return HasOne<UsuarioConta, $this> */
    public function BancoConta()
    {
        return $this->hasOne(UsuarioConta::class, 'user_id', 'id');
    }

    /**
     * Relacionamento com os clouds para o usuário referente a empresa que ele faz parte.
     *
     * @return BelongsToMany<Cloud, $this>
     */
    public function Clouds()
    {
        return $this->belongsToMany(Cloud::class, 'user_clouds', 'user_id', 'cloud_id');
    }

    public function CloudsAtivo()
    {
        return $this->Clouds()->where('ativo', true);
    }

    /** @return BelongsToMany<GrupoCloud, $this> */
    public function GrupoClouds()
    {
        return $this->belongsToMany(GrupoCloud::class, 'user_grupo_cloud', 'grupo_cloud_id', 'user_id');
    }

    /** @return HasOne<RecuperacaoSenha, $this> */
    public function RecuperacaoSenha()
    {
        return $this->hasOne(RecuperacaoSenha::class, 'user_id', 'id');
    }

    /** @return HasMany<Exportacao, $this> */
    public function Exportacoes()
    {
        return $this->hasMany(Exportacao::class, 'user_id', 'id')->whereRemovido(false)->orderBy('created_at', 'desc');
    }

    /** @return HasOne<ClienteConfig, $this> */
    public function EmpresaConfiguracoes()
    {
        return $this->hasOne(ClienteConfig::class, 'cliente_id', 'empresa_id');
    }

    /** @return HasOne<EmpresaConfig, $this> */
    public function EmpresaPontoConfiguracoes()
    {
        return $this->hasOne(EmpresaConfig::class, 'empresa_id', 'empresa_id');
    }

    /** @return HasOne<EmpresaExame, $this> */
    public function EmpresaExame()
    {
        return $this->hasOne(EmpresaExame::class, 'user_id', 'id');
    }

    /**
     * Sincronizamento de Empresa e Funcionario e Funcionario Empresa
     *
     * @return void
     */
    public static function SincronizaEmpresaFuncionario($empresa_id, $colaborador_id)
    {
        $Empresa = User::select(['id'])->find($empresa_id);
        $Colaborador = User::find($colaborador_id);

        if ($Empresa->EmpresaFuncionarios()->whereFuncionarioId($Colaborador->id)->first()) {
            $Empresa->EmpresaFuncionarios()->detach($Colaborador->id);
        }
        $Empresa->EmpresaFuncionarios()->attach($Colaborador->id);
        $Colaborador->ClienteFuncionarios()->sync($Empresa->id);
    }

    /** @return HasMany<AvaliacaoFeedback, $this> */
    public function Avaliadores()
    {
        return $this->hasMany(AvaliacaoFeedback::class, 'funcionario_id', 'id')->where('origem_feedback', AvaliacaoFeedback::ORIGEM_AVALIADOR);
    }

    public function scopeAtivoNaoExcluido($query)
    {
        return $query->where('ativo', true)->whereNull('deleted_at');
    }

    public function scopeTiposGerenciais($query)
    {
        return $query->whereIn('tipo', User::TIPOS_USUARIOS_GERENCIAIS)->where('ativo', true)
            ->whereNull('deleted_at');
    }

    /**
     * Elegível para avaliações: admissão ADMITIDO, ou sem admissão.
     * Usa EXISTS enxuto (evita whereHas aninhado + ORDER BY do ScopeOrderFeedback).
     * Demitido continua excluído.
     *
     * @param  Builder  $query
     * @param  bool  $incluirFornecedorAtivo  Inclui fornecedor ativo (autocomplete de avaliadores).
     */
    public function scopeElegivelAvaliacaoPorAdmissao($query, int $empresaId, bool $incluirFornecedorAtivo = false)
    {
        return $query->where(function ($q) use ($empresaId, $incluirFornecedorAtivo) {
            $q->whereExists(function ($sub) use ($empresaId) {
                $sub->select(DB::raw('1'))
                    ->from('curriculos as c')
                    ->join('feedback_curriculos as fc', function ($join) use ($empresaId) {
                        $join->on('fc.curriculo_id', '=', 'c.id')
                            ->where('fc.empresa_id', '=', $empresaId)
                            ->whereNull('fc.deleted_at');
                    })
                    ->join('admissoes as a', function ($join) {
                        $join->on('a.feedback_id', '=', 'fc.id')
                            ->whereNull('a.deleted_at');
                    })
                    ->whereColumn('c.id', 'users.id')
                    ->whereNull('c.deleted_at')
                    ->where('a.status', Admissao::STATUS_ADMISSAO_ADMITIDO);
            })->orWhereNotExists(function ($sub) use ($empresaId) {
                $sub->select(DB::raw('1'))
                    ->from('curriculos as c')
                    ->join('feedback_curriculos as fc', function ($join) use ($empresaId) {
                        $join->on('fc.curriculo_id', '=', 'c.id')
                            ->where('fc.empresa_id', '=', $empresaId)
                            ->whereNull('fc.deleted_at');
                    })
                    ->join('admissoes as a', function ($join) {
                        $join->on('a.feedback_id', '=', 'fc.id')
                            ->whereNull('a.deleted_at');
                    })
                    ->whereColumn('c.id', 'users.id')
                    ->whereNull('c.deleted_at');
            });

            if ($incluirFornecedorAtivo) {
                $q->orWhereExists(function ($sub) use ($empresaId) {
                    $sub->select(DB::raw('1'))
                        ->from('fornecedores as f')
                        ->whereColumn('f.id', 'users.id')
                        ->where('f.empresa_id', $empresaId)
                        ->where('f.ativo', true);
                });
            }
        });
    }

    public function scopeUsuariosPrivilegioRh($queryBuilder)
    {
        return $queryBuilder->whereHas('UserHabilidades', function ($query) {
            $query->where('ativo', true)->whereHas('habilidades', function ($q) {
                $q->where('nome', 'privilegio_gestao_rh');
            });
        });
    }

    /**
     * Empresa com WhatsApp liberado (mesmo critério do gate).
     * Preferir WhatsappNotificationGateService::podeEnviar() para checagem por tipo/módulo.
     */
    public function enviaWhatsApp(): bool
    {
        $empresaId = (int) ($this->empresa_id ?? 0);
        if ($empresaId <= 0) {
            return false;
        }

        return app(WhatsappNotificationGateService::class)
            ->empresaPermiteWhatsapp($empresaId);
    }

    public function temPrivilegioGestaoRh(): bool
    {
        return (bool) $this->can('privilegio_gestao_rh');
    }

    /**
     * Verifica se o usuário precisa alterar a senha
     */
    public function needsPasswordReset(): bool
    {
        // Verifica se é primeiro acesso ou tem senha temporária
        if ($this->isFirstAccess() || $this->hasTemporaryPassword()) {
            return true;
        }

        // Se não está habilitado o reset forçado, não precisa alterar
        if (! $this->require_password_reset || ! $this->password_reset_days) {
            return false;
        }

        // Se nunca alterou a senha, considera a data de criação
        $lastPasswordChange = $this->password_changed_at ?? $this->created_at;

        if (! $lastPasswordChange) {
            return true; // Se não tem data de referência, força a alteração
        }

        // Verifica se passou do prazo
        $daysPassed = now()->diffInDays($lastPasswordChange);

        return $daysPassed >= $this->password_reset_days;
    }

    /**
     * Verifica se é o primeiro acesso do usuário
     */
    public function isFirstAccess(): bool
    {
        return is_null($this->password_changed_at);
    }

    /**
     * Verifica se o usuário tem senha temporária
     */
    public function hasTemporaryPassword(): bool
    {
        return $this->temp == true;
    }

    /**
     * Retorna o motivo pelo qual a senha precisa ser alterada
     */
    public function getPasswordResetReason(): string
    {
        if ($this->isFirstAccess()) {
            return 'Primeiro acesso detectado. É obrigatório alterar sua senha.';
        }

        if ($this->hasTemporaryPassword()) {
            return 'Senha temporária detectada. É obrigatório alterar sua senha.';
        }

        if ($this->require_password_reset && $this->password_reset_days) {
            $lastPasswordChange = $this->password_changed_at ?? $this->created_at;
            if ($lastPasswordChange) {
                $daysPassed = now()->diffInDays($lastPasswordChange);

                return "Sua senha expirou há {$daysPassed} dias. É necessário alterá-la para continuar.";
            }
        }

        return 'É necessário alterar sua senha para continuar.';
    }

    /**
     * Atualiza a data da última alteração de senha
     */
    public function updatePasswordChangedAt(): void
    {
        $this->update(['password_changed_at' => now()]);
    }

    /** @return HasMany<UsuarioTelefone, $this> */
    public function Telefones()
    {
        return $this->hasMany(UsuarioTelefone::class, 'user_id', 'id');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if ($model->tipo == self::CLINICA_EXAME) {
                $model->setAttribute('api_token', Str::uuid());
            } elseif ($model->tipo === self::API) {
                $model->setAttribute('require_password_reset', 0);
                $model->setAttribute('password_reset_days', null);
            } else {
                $model->setAttribute('require_password_reset', 1);
                $model->setAttribute('password_reset_days', 120);
            }
        });
        //        static::created(function ($model) {
        //            \Cache::forget("contatosEmpresa" . auth()->user()->empresa_id);
        //        });
        //        static::updated(function ($model) {
        //            \Cache::forget("contatosEmpresa" . auth()->user()->empresa_id);
        //        });
    }
}
