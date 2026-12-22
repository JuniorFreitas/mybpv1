<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Support\EnderecoCompleto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Cliente
 *
 * @property int $id
 * @property string $tipo_cliente
 * @property string|null $cnpj
 * @property string|null $cpf
 * @property string|null $nome
 * @property string|null $apelido
 * @property string $tipo
 * @property string|null $razao_social
 * @property string|null $nome_fantasia
 * @property int $area_id
 * @property string|null $ramo
 * @property string|null $cep
 * @property string|null $logradouro
 * @property string|null $numero
 * @property string|null $complemento
 * @property string|null $bairro
 * @property string|null $municipio
 * @property string|null $uf
 * @property string|null $contato
 * @property string|null $email
 * @property string|null $tel_principal
 * @property string|null $aniversario
 * @property string|null $como_conheceu
 * @property string|null $como_conheceu_outro
 * @property string|null $politica_ehs
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $missao
 * @property string|null $visao
 * @property string|null $valores
 * @property string|null $politica_gq
 * @property-read Area|null $Area
 * @property-read \Illuminate\Database\Eloquent\Collection<int, AreaEtiqueta> $AreasEtiquetas
 * @property-read int|null $areas_etiquetas_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Vaga> $Cargos
 * @property-read int|null $cargos_count
 * @property-read CarteiraAssinatura|null $CarteiraAssinatura
 * @property-read ClienteConfig|null $ClienteConfig
 * @property-read \Illuminate\Database\Eloquent\Collection<int, User> $EmpresaFuncionarios
 * @property-read int|null $empresa_funcionarios_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ClienteFilial> $Filiais
 * @property-read int|null $filiais_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, User> $Funcionarios
 * @property-read int|null $funcionarios_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Arquivo> $Logo
 * @property-read int|null $logo_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Arquivo> $Mascote
 * @property-read int|null $mascote_count
 * @property-read Papel|null $Papel
 * @property-read ParabensEnviado|null $Parabens
 * @property-read PesquisaClimaCliente|null $PesquisaClimaCliente
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ServicosCliente> $ServicosCliente
 * @property-read int|null $servicos_cliente_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ServicosProspects> $ServicosProspect
 * @property-read int|null $servicos_prospect_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ClienteTelefone> $Telefones
 * @property-read int|null $telefones_count
 * @property-read EmpresaTemporaria|null $Temporaria
 * @property-read User|null $Usuario
 * @property-read \Illuminate\Database\Eloquent\Collection<int, VagasAbertas> $VagasAbertas
 * @property-read int|null $vagas_abertas_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read mixed $endereco_completo
 * @property mixed $inicio
 *
 * @method static Builder|Cliente newModelQuery()
 * @method static Builder|Cliente newQuery()
 * @method static Builder|Cliente query()
 * @method static Builder|Cliente whereAniversario($value)
 * @method static Builder|Cliente whereApelido($value)
 * @method static Builder|Cliente whereAreaId($value)
 * @method static Builder|Cliente whereAtivo($value)
 * @method static Builder|Cliente whereBairro($value)
 * @method static Builder|Cliente whereCep($value)
 * @method static Builder|Cliente whereCnpj($value)
 * @method static Builder|Cliente whereComoConheceu($value)
 * @method static Builder|Cliente whereComoConheceuOutro($value)
 * @method static Builder|Cliente whereComplemento($value)
 * @method static Builder|Cliente whereContato($value)
 * @method static Builder|Cliente whereCpf($value)
 * @method static Builder|Cliente whereCreatedAt($value)
 * @method static Builder|Cliente whereEmail($value)
 * @method static Builder|Cliente whereId($value)
 * @method static Builder|Cliente whereLogradouro($value)
 * @method static Builder|Cliente whereMissao($value)
 * @method static Builder|Cliente whereMunicipio($value)
 * @method static Builder|Cliente whereNome($value)
 * @method static Builder|Cliente whereNomeFantasia($value)
 * @method static Builder|Cliente whereNumero($value)
 * @method static Builder|Cliente wherePoliticaEhs($value)
 * @method static Builder|Cliente wherePoliticaGq($value)
 * @method static Builder|Cliente whereRamo($value)
 * @method static Builder|Cliente whereRazaoSocial($value)
 * @method static Builder|Cliente whereTelPrincipal($value)
 * @method static Builder|Cliente whereTipo($value)
 * @method static Builder|Cliente whereTipoCliente($value)
 * @method static Builder|Cliente whereUf($value)
 * @method static Builder|Cliente whereUpdatedAt($value)
 * @method static Builder|Cliente whereValores($value)
 * @method static Builder|Cliente whereVisao($value)
 *
 * @mixin \Eloquent
 */
class Cliente extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'cliente';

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

    protected $table = 'clientes';

    protected $fillable = [
        'id',
        'tipo_cliente',
        'cnpj',
        'cpf',
        'nome',
        'tipo',
        'razao_social',
        'nome_fantasia',
        'area_id',
        'ramo',
        'cep',
        'logradouro',
        'numero',
        'complemento',
        'bairro',
        'municipio',
        'uf',
        'contato',
        'email',
        'aniversario',
        'como_conheceu',
        'como_conheceu_outro',
        'apelido',
        'tel_principal',
        'politica_ehs',
        'missao',
        'visao',
        'valores',
        'politica_gq',
        'ativo',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id' => 'int',
        'tipo_cliente' => 'string',
        'cnpj' => 'string',
        'cpf' => 'string',
        'nome' => 'string',
        'tipo' => 'string',
        'razao_social' => 'string',
        'nome_fantasia' => 'string',
        'area_id' => 'int',
        'ramo' => 'string',
        'cep' => 'string',
        'logradouro' => 'string',
        'numero' => 'string',
        'complemento' => 'string',
        'bairro' => 'string',
        'municipio' => 'string',
        'uf' => 'string',
        'contato' => 'string',
        'email' => 'string',
        'aniversario' => 'string',
        'como_conheceu' => 'string',
        'como_conheceu_outro' => 'string',
        'apelido' => 'string',
        'tel_principal' => 'string',
        'politica_ehs' => 'string',
        'missao' => 'string',
        'visao' => 'string',
        'valores' => 'string',
        'politica_gq' => 'string',
        'ativo' => 'boolean',
        'created_at' => 'date:d/m/Y',
        'updated_at' => 'date:d/m/Y',
    ];

    public const BPSE = 1; // Empresa BPSE

    protected $appends = ['endereco_completo'];

    public const TIPO_PESSOA_FISICA = 'Pessoa Física';

    public const TIPO_PESSOA_JURIDICA = 'Pessoa Jurídica';

    public const TIPO_CONTRATO_FIXO = 'Fixo';

    public const TIPO_CONTRATO_SPOT = 'Spot';

    public const TIPO_CONTRATO_PROPOSTA = 'Proposta';

    //    public function getRazaoSocialAttribute()
    //    {
    //        return "BPSE";
    //    }

    //    public function getCnpjAttribute()
    //    {
    //        $cnpj = $this->attributes['cnpj'];
    //        $pt1 = substr($cpf, 4, 3);
    //        $pt2 = substr($cpf, 8, 3);
    //
    //        return "XXX.{$pt1}.{$pt2}-XX";
    // //        return $pt1 . '.XXX.XXX-' . $pt2;
    //    }

    public function getEnderecoCompletoAttribute()
    {
        return EnderecoCompleto::montar(
            $this->logradouro,
            $this->numero,
            $this->complemento,
            $this->bairro,
            $this->cep,
            $this->municipio,
            $this->uf
        );
    }

    // Acessor ->inicio
    public function getInicioAttribute($value)
    {
        $data = new DataHora($this->attributes['inicio']);

        return $data->dataCompleta();
    }

    // Modificador ->inicio
    public function setInicioAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['inicio'] = $data->dataInsert();
    }

    // Acessor ->aniversario
    public function getAniversarioAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['aniversario']);

            return $data->dia().'/'.$data->mes();
        } else {
            $this->attributes['aniversario'] = null;
        }
    }

    // Modificador ->aniversario
    public function setAniversarioAttribute($value)
    {
        if (! is_null($value)) {
            $data = $value.'/'.date('Y H:i:s');
            $this->attributes['aniversario'] = (new DataHora($data))->dataInsert();
        } else {
            $this->attributes['aniversario'] = null;
        }
    }

    // Acessor ->aniversario
    public function getCreatedAtAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['created_at']);

            return $data->dataHoraInsert();
            //            return $data->dataCompleta() . ' às ' . $data->hora() . ':' . $data->minuto();
        } else {
            $this->attributes['created_at'] = null;
        }
    }

    // Modificador ->created_at
    public function setCreatedAtAttribute($value)
    {
        if (! is_null($value)) {
            $this->attributes['created_at'] = (new DataHora($value))->dataHoraInsert();
        } else {
            $this->attributes['created_at'] = null;
        }
    } // Acessor ->aniversario

    public function getUpdatedAtAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['updated_at']);

            return $data->dataHoraInsert();
            //            return $data->dataCompleta() . ' às ' . $data->hora() . ':' . $data->minuto();
        } else {
            $this->attributes['updated_at'] = null;
        }
    }

    // Modificador ->updated_at
    public function setUpdatedAtAttribute($value)
    {
        if (! is_null($value)) {
            $this->attributes['updated_at'] = (new DataHora($value))->dataHoraInsert();
        } else {
            $this->attributes['updated_at'] = null;
        }
    }

    /** @return HasOne<User, $this> */
    public function Usuario()
    {
        return $this->hasOne(User::class, 'id', 'id');
    }

    /** @return HasOne<Area, $this> */
    public function Area()
    {
        return $this->hasOne(Area::class, 'id', 'area_id');
    }

    /** @return HasMany<ClienteTelefone, $this> */
    public function Telefones()
    {
        return $this->hasMany(ClienteTelefone::class, 'cliente_id', 'id');
    }

    /** @return HasMany<ServicosCliente, $this> */
    public function ServicosCliente()
    {
        return $this->hasMany(ServicosCliente::class, 'cliente_id', 'id')->orderByDesc('id');
    }

    /** @return HasMany<ServicosProspects, $this> */
    public function ServicosProspect()
    {
        return $this->hasMany(ServicosProspects::class, 'cliente_id', 'id');
    }

    /** @return HasOne<PesquisaClimaCliente, $this> */
    public function PesquisaClimaCliente()
    {
        return $this->hasOne(PesquisaClimaCliente::class, 'cliente_id', 'id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Logo()
    {
        return $this->belongsToMany(Arquivo::class, 'cliente_logotipo', 'cliente_id', 'arquivo_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Mascote()
    {
        return $this->belongsToMany(Arquivo::class, 'cliente_mascote', 'cliente_id', 'arquivo_id');
    }

    /** @return BelongsToMany<AreaEtiqueta, $this> */
    public function AreasEtiquetas()
    {
        return $this->belongsToMany(AreaEtiqueta::class, 'cliente_area_etiquetas', 'cliente_id', 'area_etiqueta_id')->withPivot(['numero_supervisor']);
    }

    /** @return BelongsToMany<User, $this> */
    public function Funcionarios()
    {
        return $this->belongsToMany(User::class, 'cliente_funcionarios', 'cliente_id', 'funcionario_id');
    }

    /** @return HasOne<ParabensEnviado, $this> */
    public function Parabens()
    {
        return $this->hasOne(ParabensEnviado::class, 'cliente_id', 'id');
    }

    /** @return BelongsToMany<Vaga, $this> */
    public function Cargos()
    {
        return $this->belongsToMany(Vaga::class, 'cliente_cargo', 'cliente_id', 'cargo_id');
    }

    /** @return HasMany<VagasAbertas, $this> */
    public function VagasAbertas()
    {
        return $this->hasMany(VagasAbertas::class, 'empresa_id', 'id');
    }

    /** @return HasOne<ClienteConfig, $this> */
    public function ClienteConfig()
    {
        return $this->hasOne(ClienteConfig::class, 'cliente_id', 'id');
    }

    /** @return BelongsToMany<User, $this> */
    public function EmpresaFuncionarios()
    {
        return $this->belongsToMany(User::class, 'empresa_funcionarios', 'empresa_id', 'funcionario_id');
    }

    /** @return HasOne<EmpresaTemporaria, $this> */
    public function Temporaria()
    {
        return $this->hasOne(EmpresaTemporaria::class, 'empresa_id', 'id');
    }

    public function TemporariaAtiva()
    {
        return $this->Temporaria()->whereAtivo(true);
    }

    /** @return HasOne<CarteiraAssinatura, $this> */
    public function CarteiraAssinatura()
    {
        return $this->hasOne(CarteiraAssinatura::class, 'empresa_id', 'id');
    }

    /** Assinatura padrão Gestor/RH (padrao nulo = fallback quando não houver assinatura específica). */
    public function CarteiraAssinaturaGestorRh()
    {
        return $this->CarteiraAssinatura()
            ->whereAtivo(true)
            ->whereTipo(CarteiraAssinatura::TIPO_GERENTE_OU_RH)
            ->whereNull('padrao_treinamento_id')
            ->with('Anexos')
            ->first();
    }

    /** Assinatura padrão SESMT (padrao nulo = fallback quando não houver assinatura específica). */
    public function CarteiraAssinaturaSesmt()
    {
        return $this->CarteiraAssinatura()
            ->whereAtivo(true)
            ->whereTipo(CarteiraAssinatura::TIPO_SESMT)
            ->whereNull('padrao_treinamento_id')
            ->with('Anexos')
            ->first();
    }

    /** @return HasOne<Papel, $this> */
    public function Papel()
    {
        return $this->hasOne(Papel::class, 'empresa_id', 'id')->where('master', true);
    }

    /** @return HasMany<ClienteFilial, $this> */
    public function Filiais()
    {
        return $this->hasMany(ClienteFilial::class, 'empresa_id', 'id');
    }

    //    public function EmpresaHabilidades()
    //    {
    //        return $this->hasMany(EmpresaHabilidade::class, 'empresa_id', 'id');
    //    }

    /**
     * @throws \Exception
     */
    public function Cnpjs(int $idDaEmpresa): Collection
    {
        $cache_key = "cnpjs_{$idDaEmpresa}";

        if (is_null(cache()->get($cache_key))) {
            $empresa = $this::where('id', $idDaEmpresa)
                ->with('Filiais')
                ->first();

            $cnpjs = [
                'matriz' => [
                    'id' => $empresa->id,
                    'cnpj' => $empresa->cnpj,
                    'nome_fantasia' => $empresa->nome_fantasia,
                    'razao_social' => $empresa->razao_social,
                    'endereco' => $empresa->endereco_completo,
                    'ativo' => $empresa->ativo,
                ],
                'filiais' => $empresa->Filiais->map(function ($filial) {
                    return $this->prepararDadosDaFilial($filial);
                }),
            ];

            $result = collect($cnpjs);

            cache()->put($cache_key, $result, now()->addDays(7));

            return $result;
        }

        return cache()->get($cache_key);
    }

    private function prepararDadosDaFilial($filial): array
    {
        $enderecoCompleto = $this->prepararEndereco($filial->dados);

        return [
            'id' => $filial->id,
            'cnpj' => $filial->dados->cnpj,
            'nome_fntasia' => $filial->dados->nome_fantasia,
            'razao_social' => $filial->dados->razao_social,
            'endereco' => $enderecoCompleto,
            'ativo' => $filial->ativo,
        ];
    }

    private function prepararEndereco($dadosDaFilial): string
    {
        $numero = $dadosDaFilial->end_numero ?? $dadosDaFilial->numero ?? null;

        return EnderecoCompleto::montar(
            $dadosDaFilial->logradouro ?? null,
            $numero,
            $dadosDaFilial->complemento ?? null,
            $dadosDaFilial->bairro ?? null,
            $dadosDaFilial->cep ?? null,
            $dadosDaFilial->municipio ?? null,
            $dadosDaFilial->uf ?? null
        );
    }

    public function temFilial($empresaId)
    {
        return $this->Cnpjs($empresaId)['filiais']->count() > 0;
    }

    public function temFilialAtiva($empresaId)
    {
        return $this->Cnpjs($empresaId)['filiais']->where('ativo', true)->count() > 0;
    }

    public function findFiliarOuMatriz($empresaId)
    {
        if ($this->temFilial($empresaId)) {
            return $this->Cnpjs($empresaId)['filiais'];
        }
        $matriz = $this->Cnpjs($empresaId)['matriz'];
        $matriz['matriz'] = true;
        $matriz['cnpjkey'] = preg_replace('/[^0-9]/', '', $matriz['cnpj']);

        return $matriz;
    }

    protected static function booted()
    {
        static::updating(function ($model) {
            if ($model->tipo == self::TIPO_PESSOA_JURIDICA) {
                $model->Usuario->find($model->id)->update([
                    'nome' => $model->razao_social,
                    'login' => $model->email,
                    'ativo' => $model->ativo,
                ]);
            } else {
                $model->Usuario->find($model->id)->update([
                    'nome' => $model->nome,
                    'login' => $model->email,
                    'ativo' => $model->ativo,
                ]);
            }
        });

        static::updated(function (Cliente $cliente) {
            $camposEmpresaPdf = [
                'razao_social',
                'nome_fantasia',
                'cnpj',
                'logradouro',
                'numero',
                'complemento',
                'bairro',
                'cep',
                'municipio',
                'uf',
            ];

            if ($cliente->wasChanged($camposEmpresaPdf)) {
                cache()->forget('getEmpresa_'.$cliente->id);
            }
        });

        static::addGlobalScope('scopeCliente', function (Builder $builder) {
            $user = auth()->user();

            // Fail-closed em HTTP sem auth (igual ScopeEmpresa). Console/fila
            // não filtra aqui — jobs devem usar withoutGlobalScopes + empresa_id.
            if (! $user) {
                if (app()->runningInConsole()) {
                    return;
                }

                $builder->whereRaw('0 = 1');

                return;
            }

            $ids = $user->ClientesEmpresa->pluck('id');

            if ($ids->isEmpty()) {
                $builder->whereRaw('0 = 1');

                return;
            }

            $builder->whereIn('id', $ids);
        });
    }
}
