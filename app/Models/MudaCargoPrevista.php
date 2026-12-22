<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\MudaCargoPrevista
 *
 * @property int $id
 * @property int|null $cliente_id
 * @property int $colaborador_id
 * @property int $centro_custo_id
 * @property int|null $cargo_anterior_id
 * @property float|null $salario_anterior
 * @property int|null $novo_cargo_id
 * @property float|null $novo_salario
 * @property int|null $user_id
 * @property string|null $autorizado_por
 * @property string|null $obs
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $user_aprovacao_id
 * @property Carbon|null $data_aprovacao
 * @property string|null $obs_aprovacao
 * @property string|null $status_aprovacao
 * @property int|null $empresa_id
 * @property int|null $gestor_id
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 * @property-read Vaga|null $CargoAnterior
 * @property-read CentroCusto|null $CentroCusto
 * @property-read Cliente|null $Cliente
 * @property-read User|null $Colaborador
 * @property-read User|null $GestorAprovacao
 * @property-read Vaga|null $NovoCargo
 * @property-read User|null $UserAprovacao
 * @property-read User|null $UserCadastrou
 * @property-read mixed $novo_salario_format
 * @property-read mixed $salario_anterior_format
 *
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista query()
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereAutorizadoPor($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereCargoAnteriorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereCentroCustoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereClienteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereColaboradorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereDataAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereGestorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereNovoCargoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereNovoSalario($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereObs($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereObsAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereSalarioAnterior($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereStatusAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereUserAprovacaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MudaCargoPrevista whereUserId($value)
 *
 * @property int|null $aprovacao_extra_id
 * @property string|null $status_aprovacao_extra
 * @property string|null $obs_aprovacao_extra
 * @property Carbon|null $data_aprovacao_extra
 * @property-read User|null $AprovacaoExtra
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MudaCargoPrevista whereAprovacaoExtraId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MudaCargoPrevista whereDataAprovacaoExtra($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MudaCargoPrevista whereObsAprovacaoExtra($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MudaCargoPrevista whereStatusAprovacaoExtra($value)
 *
 * @mixin \Eloquent
 */
class MudaCargoPrevista extends Model
{
    use LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logName = 'MudaCargoPrevista';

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
        'cargo_anterior_id',
        'salario_anterior',
        'novo_cargo_id',
        'novo_salario',
        'user_id',
        'obs',
        'user_aprovacao_id',
        'data_aprovacao',
        'obs_aprovacao',
        'status_aprovacao',
        'empresa_id',
        'gestor_id',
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
        'cargo_anterior_id' => 'int',
        'salario_anterior' => 'float',
        'novo_cargo_id' => 'int',
        'novo_salario' => 'float',
        'user_id' => 'int',
        'obs' => 'string',
        'created_at' => 'datetime:d/m/Y à\s H:i:s',
        'updated_at' => 'datetime:d/m/Y à\s H:i:s',
        'user_aprovacao_id' => 'int',
        'data_aprovacao' => 'date:d/m/Y',
        'obs_aprovacao' => 'string',
        'status_aprovacao' => 'string',
        'empresa_id' => 'int',
        'gestor_id' => 'int',
        'aprovacao_extra_id' => 'int',
        'status_aprovacao_extra' => 'string',
        'obs_aprovacao_extra' => 'string',
        'data_aprovacao_extra' => 'datetime:d/m/Y à\s H:i:s',
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    protected $appends = ['salario_anterior_format', 'novo_salario_format'];

    public function getSalarioAnteriorFormatAttribute()
    {
        return number_format($this->attributes['salario_anterior'], 2, ',', '.');
    }

    public function setSalarioAnteriorAttribute($value)
    {
        $this->attributes['salario_anterior'] = Sistema::DinheiroInsert($value);
    }

    public function getNovoSalarioFormatAttribute()
    {
        return number_format($this->attributes['novo_salario'], 2, ',', '.');
    }

    public function setNovoSalarioAttribute($value)
    {
        $this->attributes['novo_salario'] = Sistema::DinheiroInsert($value);
    }

    /** @return HasOne<Cliente, $this> */
    public function Cliente()
    {
        return $this->hasOne(Cliente::class, 'id', 'cliente_id');
    }

    /** @return HasOne<User, $this> */
    public function Colaborador()
    {
        return $this->hasOne(User::class, 'id', 'colaborador_id');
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

    /** @return HasOne<Vaga, $this> */
    public function CargoAnterior()
    {
        return $this->hasOne(Vaga::class, 'id', 'cargo_anterior_id');
    }

    /** @return HasOne<Vaga, $this> */
    public function NovoCargo()
    {
        return $this->hasOne(Vaga::class, 'id', 'novo_cargo_id');
    }

    /** @return HasOne<User, $this> */
    public function GestorAprovacao()
    {
        return $this->hasOne(User::class, 'id', 'gestor_id');
    }

    /** @return HasOne<User, $this> */
    public function UserAprovacao()
    {
        return $this->hasOne(User::class, 'id', 'user_aprovacao_id');
    }

    /** @return HasOne<User, $this> */
    public function AprovacaoExtra()
    {
        return $this->hasOne(User::class, 'id', 'aprovacao_extra_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'muda_cargo_previstas_anexos', 'muda_cargo_prevista_id', 'arquivo_id');
    }
}
