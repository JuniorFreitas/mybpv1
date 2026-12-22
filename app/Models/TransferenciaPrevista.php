<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use DateTimeInterface;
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
 * App\Models\TransferenciaPrevista
 *
 * @property int $id
 * @property int|null $colaborador_id
 * @property int|null $centro_custo_origem_id
 * @property int $centro_custo_destino_id
 * @property Carbon $data_transferencia
 * @property int|null $user_id
 * @property string|null $solicitante
 * @property string|null $obs
 * @property int|null $user_aprovacao_id
 * @property Carbon|null $data_aprovacao
 * @property string|null $obs_aprovacao
 * @property string|null $status_aprovacao
 * @property int|null $empresa_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $gestor_id
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 * @property-read CentroCusto|null $CentroCustoDestino
 * @property-read CentroCusto|null $CentroCustoOrigem
 * @property-read Curriculo|null $Colaborador
 * @property-read User|null $GestorAprovacao
 * @property-read User|null $QuemAprovou
 * @property-read User|null $UserAprovacao
 * @property-read User|null $UserCadastrou
 *
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista query()
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereCentroCustoDestinoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereCentroCustoOrigemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereColaboradorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereDataAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereDataTransferencia($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereGestorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereObs($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereObsAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereSolicitante($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereStatusAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereUserAprovacaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransferenciaPrevista whereUserId($value)
 *
 * @property int|null $aprovacao_extra_id
 * @property int|null $user_rh_id
 * @property string|null $resposta_rh
 * @property string|null $status_aprovacao_extra
 * @property string|null $obs_aprovacao_extra
 * @property Carbon|null $data_aprovacao_extra
 * @property int|null $rh_aprovacao_id
 * @property string|null $status_aprovacao_rh
 * @property string|null $obs_rh
 * @property Carbon|null $data_aprovacao_rh
 * @property-read User|null $AprovacaoExtra
 * @property-read User|null $RhAprovacao
 * @property-read User|null $Solicitante
 * @property-read User|null $UserAprovacaoExtra
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereAprovacaoExtraId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereDataAprovacaoExtra($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereDataAprovacaoRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereObsAprovacaoExtra($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereObsRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereRespostaRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereRhAprovacaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereStatusAprovacaoExtra($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereStatusAprovacaoRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TransferenciaPrevista whereUserRhId($value)
 *
 * @mixin \Eloquent
 */
class TransferenciaPrevista extends Model
{
    use TenantTrait, HasFactory, LogsActivity, HasActivitylogOptions;

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'colaborador_id',
        'centro_custo_origem_id',
        'centro_custo_destino_id',
        'data_transferencia',
        'user_id',
        'solicitante',
        'obs',
        'user_aprovacao_id',
        'data_aprovacao',
        'obs_aprovacao',
        'status_aprovacao',
        'empresa_id',
        'gestor_id',
        'exige_aprovacao_gestor_destino',
        'fluxo_gestores_automatico',
        'gestor_destino_id',
        'user_aprovacao_gestor_destino_id',
        'status_aprovacao_gestor_destino',
        'obs_aprovacao_gestor_destino',
        'data_aprovacao_gestor_destino',
        'aprovacao_extra_id',
        'status_aprovacao_extra',
        'obs_aprovacao_extra',
        'data_aprovacao_extra',
        'user_rh_id',
        'resposta_rh',
        'obs_rh',
        'data_aprovacao_rh',
        'modo_aprovacao',
        'gestor_aprovacao_id',
        'status_aprovacao_gestor_unico',
        'user_aprovacao_gestor_unico_id',
        'data_aprovacao_gestor_unico',
        'obs_aprovacao_gestor_unico',
    ];

    protected $casts = [
        'id' => 'int',
        'colaborador_id' => 'int',
        'centro_custo_origem_id' => 'int',
        'centro_custo_destino_id' => 'int',
        'data_transferencia' => 'date:d/m/Y',
        'user_id' => 'int',
        'solicitante' => 'string',
        'obs' => 'string',
        'user_aprovacao_id' => 'int',
        'obs_aprovacao' => 'string',
        'data_aprovacao' => 'date:d/m/Y',
        'status_aprovacao' => 'string',
        'empresa_id' => 'int',
        'created_at' => 'datetime:d/m/Y à\s H:i:s',
        'updated_at' => 'datetime:d/m/Y à\s H:i:s',
        'gestor_id' => 'int',
        'exige_aprovacao_gestor_destino' => 'boolean',
        'fluxo_gestores_automatico' => 'boolean',
        'gestor_destino_id' => 'int',
        'user_aprovacao_gestor_destino_id' => 'int',
        'status_aprovacao_gestor_destino' => 'string',
        'obs_aprovacao_gestor_destino' => 'string',
        'data_aprovacao_gestor_destino' => 'datetime:d/m/Y à\s H:i:s',
        'aprovacao_extra_id' => 'int',
        'status_aprovacao_extra' => 'string',
        'obs_aprovacao_extra' => 'string',
        'data_aprovacao_extra' => 'datetime:d/m/Y à\s H:i:s',
        'user_rh_id' => 'int',
        'resposta_rh' => 'string',
        'obs_rh' => 'string',
        'data_aprovacao_rh' => 'datetime:d/m/Y à\s H:i:s',
        'modo_aprovacao' => 'string',
        'gestor_aprovacao_id' => 'int',
        'status_aprovacao_gestor_unico' => 'string',
        'user_aprovacao_gestor_unico_id' => 'int',
        'data_aprovacao_gestor_unico' => 'datetime:d/m/Y à\s H:i:s',
        'obs_aprovacao_gestor_unico' => 'string',
    ];

    public const MODO_APROVACAO_PADRAO = 'padrao';

    public const MODO_APROVACAO_GESTOR_UNICO = 'gestor_unico';

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function setDataTransferenciaAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['data_transferencia'] = $data->dataInsert();
        } else {
            $this->attributes['data_transferencia'] = null;
        }
    }

    /** @return HasOne<Curriculo, $this> */
    public function Colaborador()
    {
        return $this->hasOne(Curriculo::class, 'id', 'colaborador_id');
    }

    /** @return HasOne<CentroCusto, $this> */
    public function CentroCustoOrigem()
    {
        return $this->hasOne(CentroCusto::class, 'id', 'centro_custo_origem_id');
    }

    /** @return HasOne<CentroCusto, $this> */
    public function CentroCustoDestino()
    {
        return $this->hasOne(CentroCusto::class, 'id', 'centro_custo_destino_id');
    }

    /** @return HasOne<User, $this> */
    public function UserCadastrou()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    /** @return HasOne<User, $this> */
    public function Solicitante()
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
    public function GestorOrigem()
    {
        return $this->hasOne(User::class, 'id', 'gestor_id')->select(['id', 'nome', 'login', 'ativo']);
    }

    /** @return HasOne<User, $this> */
    public function GestorDestino()
    {
        return $this->hasOne(User::class, 'id', 'gestor_destino_id')->select(['id', 'nome', 'login', 'ativo']);
    }

    /** @return HasOne<User, $this> */
    public function QuemAprovouGestorDestino()
    {
        return $this->hasOne(User::class, 'id', 'user_aprovacao_gestor_destino_id')->select(['id', 'nome', 'login', 'ativo']);
    }

    /** @return HasOne<User, $this> */
    public function GestorAprovacaoUnico()
    {
        return $this->hasOne(User::class, 'id', 'gestor_aprovacao_id')->select(['id', 'nome', 'login', 'ativo']);
    }

    /** @return HasOne<User, $this> */
    public function QuemAprovouGestorUnico()
    {
        return $this->hasOne(User::class, 'id', 'user_aprovacao_gestor_unico_id')->select(['id', 'nome', 'login', 'ativo']);
    }

    /** @return HasOne<User, $this> */
    public function UserAprovacao()
    {
        return $this->hasOne(User::class, 'id', 'user_aprovacao_id');
    }

    /** @return HasOne<User, $this> */
    public function UserAprovacaoExtra()
    {
        return $this->hasOne(User::class, 'id', 'aprovacao_extra_id');
    }

    /** @return HasOne<User, $this> */
    public function AprovacaoExtra()
    {
        return $this->hasOne(User::class, 'id', 'aprovacao_extra_id');
    }

    /** @return HasOne<User, $this> */
    public function RhAprovacao()
    {
        return $this->hasOne(User::class, 'id', 'user_rh_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'transferencia_previstas_anexos', 'transferencia_prevista_id', 'arquivo_id');
    }
}
