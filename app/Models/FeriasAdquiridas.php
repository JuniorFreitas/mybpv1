<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\FeriasAdquiridas
 *
 * @property int $id
 * @property int $admissao_id
 * @property string $periodo_gozado
 * @property int $qnt_dias
 * @property string $data_saida
 * @property string $data_retorno
 * @property string $proximo_periodo
 * @property string $data_limite
 * @property int $user_cadastrou_id
 * @property int|null $user_alterou_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $status
 * @property int|null $ferias_prevista_id
 * @property-read Admissao|null $Admissao
 * @property-read Curriculo|null $Colaborador
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read FeriasPrevista|null $FeriasPrevista
 * @property-read User|null $UsuarioCadastrou
 * @property-read User|null $UsuarioEditou
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas query()
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereAdmissaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereDataLimite($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereDataRetorno($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereDataSaida($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereFeriasPrevistaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas wherePeriodoGozado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereProximoPeriodo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereQntDias($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereUserAlterouId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasAdquiridas whereUserCadastrouId($value)
 *
 * @mixin \Eloquent
 */
class FeriasAdquiridas extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'ferias_adquiridas';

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

    protected $fillable = [
        'admissao_id',
        'periodo_gozado',
        'qnt_dias',
        'data_saida',
        'data_retorno',
        'proximo_periodo',
        'data_limite',
        'user_cadastrou_id',
        'user_alterou_id',
    ];

    protected $casts = [
        'id' => 'int',
        'admissao_id' => 'int',
        'periodo_gozado' => 'string',
        'qnt_dias' => 'int',
        'data_saida' => 'string',
        'data_retorno' => 'string',
        'proximo_periodo' => 'string',
        'data_limite' => 'string',
        'user_cadastrou_id' => 'int',
        'user_alterou_id' => 'int',
    ];

    const STATUS_GOZANDO = 'gozando';

    const STATUS_GOZADA = 'gozada';

    const STATUS_AGUARDANDO = 'aguardando';

    const STATUS_CANCELADA = 'cancelada';

    // Acessor ->data_saida
    public function getDataSaidaAttribute($value)
    {
        $data = new DataHora($this->attributes['data_saida']);

        return $data->dataCompleta();
    }

    // Modificador ->data_saida
    public function setDataSaidaAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['data_saida'] = $data->dataInsert();
    }

    // Acessor ->data_retorno
    public function getDataRetornoAttribute($value)
    {
        $data = new DataHora($this->attributes['data_retorno']);

        return $data->dataCompleta();
    }

    // Modificador ->data_retorno
    public function setDataRetornoAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['data_retorno'] = $data->dataInsert();
    }

    // Acessor ->data_limite
    public function getDataLimiteAttribute($value)
    {
        $data = new DataHora($this->attributes['data_limite']);

        return $data->dataCompleta();
    }

    // Modificador ->data_limite
    public function setDataLimiteAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['data_limite'] = $data->dataInsert();
    }

    /** @return HasOne<Admissao, $this> */
    public function Admissao()
    {
        return $this->hasOne(Admissao::class, 'id', 'admissao_id');
    }

    /** @return HasOne<User, $this> */
    public function UsuarioCadastrou()
    {
        return $this->hasOne(User::class, 'id', 'user_cadastrou_id')->select(['id', 'nome']);
    }

    /** @return HasOne<User, $this> */
    public function UsuarioEditou()
    {
        return $this->hasOne(User::class, 'id', 'user_editou_id')->select(['id', 'nome']);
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

    /** @return HasOne<FeriasPrevista, $this> */
    public function FeriasPrevista()
    {
        return $this->hasOne(FeriasPrevista::class, 'id', 'ferias_prevista_id');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->user_cadastrou_id = auth()->id();
        });

        static::updating(function ($model) {
            $model->user_cadastrou_id = auth()->id();
        });
    }
}
