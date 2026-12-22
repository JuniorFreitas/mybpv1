<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\FeriasPrevista
 *
 * @property int $id
 * @property int|null $cliente_id
 * @property int $colaborador_id
 * @property int $centro_custo_id
 * @property Carbon $data_saida
 * @property int $qnt_dias
 * @property Carbon $data_retorno
 * @property int $dias_saldo
 * @property int|null $user_id
 * @property string|null $solicitante
 * @property string|null $status
 * @property string|null $obs
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $user_aprovacao_id
 * @property Carbon|null $data_aprovacao
 * @property string|null $obs_aprovacao
 * @property string|null $status_aprovacao
 * @property bool $tem_faltas
 * @property int|null $qnt_faltas
 * @property int|null $user_rh_id
 * @property string|null $resposta_rh
 * @property string|null $obs_rh
 * @property Carbon|null $data_aprovacao_rh
 * @property int|null $empresa_id
 * @property int|null $gestor_id
 * @property string|null $periodo_aquisitivo
 * @property Carbon|null $ultima_data
 * @property string|null $mes
 * @property int|null $periodo_aquisitivo_id
 * @property int|null $aprovacao_extra_id
 * @property string|null $status_aprovacao_extra
 * @property string|null $obs_aprovacao_extra
 * @property Carbon|null $data_aprovacao_extra
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 * @property-read CentroCusto|null $CentroCusto
 * @property-read Cliente|null $Cliente
 * @property-read Curriculo|null $Colaborador
 * @property-read User|null $Empresa
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read User|null $GestorAprovacao
 * @property-read PeriodoAquisitivo|null $PeriodoAquisitivo
 * @property-read User|null $QuemAprovou
 * @property-read User|null $RhAprovacao
 * @property-read User|null $UserCadastrou
 * @property-read User|null $AprovacaoExtra
 *
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista query()
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereCentroCustoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereClienteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereColaboradorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereDataAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereDataAprovacaoRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereDataRetorno($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereDataSaida($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereDiasSaldo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereGestorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereMes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereObs($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereObsAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereObsRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista wherePeriodoAquisitivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista wherePeriodoAquisitivoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereQntDias($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereQntFaltas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereRespostaRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereSolicitante($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereStatusAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereTemFaltas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereUltimaData($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereUserAprovacaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasPrevista whereUserRhId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FeriasPrevista whereAprovacaoExtraId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FeriasPrevista whereDataAprovacaoExtra($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FeriasPrevista whereObsAprovacaoExtra($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FeriasPrevista whereStatusAprovacaoExtra($value)
 *
 * @mixin \Eloquent
 */
class FeriasPrevista extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory, TenantTrait;

    protected static $logName = 'FeriasPrevista';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'cliente_id',
        'colaborador_id',
        'centro_custo_id',
        'data_saida',
        'qnt_dias',
        'data_retorno',
        'dias_saldo',
        'user_id',
        'solicitante',
        'status',
        'obs',
        'user_aprovacao_id',
        'obs_aprovacao',
        'data_aprovacao',
        'status_aprovacao',
        'gestor_id',
        'tem_faltas',
        'qnt_faltas',
        'user_rh_id',
        'resposta_rh',
        'obs_rh',
        'data_aprovacao_rh',
        'empresa_id',
        'periodo_aquisitivo',
        'ultima_data',
        'periodo_aquisitivo_id',
        'aprovacao_extra_id',
        'status_aprovacao_extra',
        'obs_aprovacao_extra',
        'data_aprovacao_extra',
    ];

    protected $casts = [
        'id' => 'int',
        'cliente_id' => 'int',
        'colaborador_id' => 'int',
        'centro_custo_id' => 'int',
        'data_saida' => 'date:d/m/Y',
        'qnt_dias' => 'int',
        'data_retorno' => 'date:d/m/Y',
        'dias_saldo' => 'int',
        'user_id' => 'int',
        'solicitante' => 'string',
        'status' => 'string',
        'obs' => 'string',

        'user_aprovacao_id' => 'int',
        'obs_aprovacao' => 'string',
        'data_aprovacao' => 'date:d/m/Y',
        'status_aprovacao' => 'string',
        'gestor_id' => 'int',
        'tem_faltas' => 'boolean',
        'qnt_faltas' => 'int',
        'user_rh_id' => 'int',
        'resposta_rh' => 'string',
        'obs_rh' => 'string',
        'data_aprovacao_rh' => 'date:d/m/Y',
        'created_at' => 'datetime:d/m/Y à\s H:i:s',
        'updated_at' => 'datetime:d/m/Y à\s H:i:s',

        'empresa_id' => 'int',

        'periodo_aquisitivo' => 'string',
        'ultima_data' => 'date:d/m/Y',

        'periodo_aquisitivo_id' => 'int',
        'aprovacao_extra_id' => 'int',
        'status_aprovacao_extra' => 'string',
        'obs_aprovacao_extra' => 'string',
        'data_aprovacao_extra' => 'datetime:d/m/Y à\s H:i:s',
    ];

    const STATUS_APROVADO = 'aprovado';

    const STATUS_REPROVADO = 'reprovado';

    public function setDataSaidaAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['data_saida'] = $data->dataInsert();
        } else {
            $this->attributes['data_saida'] = null;
        }
    }

    // Acessor ->data_inicio
    public function getDataSaidaAttribute($value)
    {
        $data = new DataHora($this->attributes['data_saida']);

        return $data->dataCompleta();
    }

    // Acessor ->data_inicio
    public function getUltimaDataAttribute($value)
    {
        $data = new DataHora($this->attributes['ultima_data']);

        return $data->dataCompleta();
    }

    public function setDataRetornoAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['data_retorno'] = $data->dataInsert();
        } else {
            $this->attributes['data_retorno'] = null;
        }
    }

    // Acessor ->data_inicio
    public function getDataRetornoAttribute($value)
    {
        $data = new DataHora($this->attributes['data_retorno']);

        return $data->dataCompleta();
    }

    // Acessor ->data_inicio
    public function getDataAprovacaoAttribute($value)
    {
        $data = new DataHora($this->attributes['data_aprovacao']);

        return $data->dataCompleta();
    }

    /** @return HasOne<Cliente, $this> */
    public function Cliente()
    {
        return $this->hasOne(Cliente::class, 'id', 'cliente_id');
    }

    /** @return HasOne<Curriculo, $this> */
    public function Colaborador()
    {
        return $this->hasOne(Curriculo::class, 'id', 'colaborador_id');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'curriculo_id', 'colaborador_id');
    }

    /** @return HasOne<CentroCusto, $this> */
    public function CentroCusto()
    {
        return $this->hasOne(CentroCusto::class, 'id', 'centro_custo_id');
    }

    /** @return HasOne<User, $this> */
    public function UserCadastrou()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    /** @return HasOne<User, $this> */
    public function QuemAprovou()
    {
        return $this->hasOne(User::class, 'id', 'user_aprovacao_id');
    }

    /** @return HasOne<User, $this> */
    public function GestorAprovacao()
    {
        return $this->hasOne(User::class, 'id', 'gestor_id');
    }

    /** @return HasOne<User, $this> */
    public function RhAprovacao()
    {
        return $this->hasOne(User::class, 'id', 'user_rh_id');
    }

    /** @return HasOne<User, $this> */
    public function AprovacaoExtra()
    {
        return $this->hasOne(User::class, 'id', 'aprovacao_extra_id');
    }

    /** @return HasOne<PeriodoAquisitivo, $this> */
    public function PeriodoAquisitivo()
    {
        return $this->hasOne(PeriodoAquisitivo::class, 'id', 'periodo_aquisitivo_id');
    }

    /** @return HasOne<User, $this> */
    public function Empresa()
    {
        return $this->hasOne(User::class, 'id', 'empresa_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'documento_legais_contratos_anexos', 'id', 'arquivo_id');
    }
}
