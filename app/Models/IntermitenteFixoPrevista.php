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
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\IntermitenteFixoPrevista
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
 * @property string|null $data_modificacao
 * @property string|null $autorizado_por
 * @property string|null $motivos
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $user_aprovacao_id
 * @property Carbon|null $data_aprovacao
 * @property string|null $obs_aprovacao
 * @property string|null $status_aprovacao
 * @property int|null $empresa_id
 * @property int|null $gestor_id
 * @property bool|null $filial
 * @property int|null $centro_custo_filial_id
 * @property int|null $anterior_vaga_aberta_id
 * @property int|null $nova_vaga_aberta_id
 * @property int|null $area_etiqueta_id
 * @property int|null $rh_aprovacao_id
 * @property string|null $obs_rh
 * @property string|null $status_aprovacao_rh
 * @property Carbon|null $data_aprovacao_rh
 * @property bool $aprovado_via_script
 * @property int|null $quem_deletou_id
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 * @property-read AreaEtiqueta|null $AreaEtiqueta
 * @property-read Vaga|null $CargoAnterior
 * @property-read CentroCusto|null $CentroCusto
 * @property-read CentroCustoFilial|null $CentroCustoFilial
 * @property-read Cliente|null $Cliente
 * @property-read User|null $Colaborador
 * @property-read User|null $GestorAprovacao
 * @property-read Vaga|null $NovoCargo
 * @property-read User|null $QuemDeletou
 * @property-read User|null $RhAprovacao
 * @property-read User|null $Solicitante
 * @property-read User|null $UserAprovacao
 * @property-read User|null $UserCadastrou
 * @property-read VagasAbertas|null $VagaAbertaAnterior
 * @property-read VagasAbertas|null $VagaAbertaNova
 * @property-read mixed $novo_salario_format
 * @property-read mixed $salario_anterior_format
 *
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista query()
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereAnteriorVagaAbertaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereAprovadoViaScript($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereAreaEtiquetaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereAutorizadoPor($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereCargoAnteriorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereCentroCustoFilialId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereCentroCustoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereClienteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereColaboradorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereDataAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereDataAprovacaoRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereDataModificacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereFilial($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereGestorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereMotivos($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereNovaVagaAbertaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereNovoCargoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereNovoSalario($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereObsAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereObsRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereQuemDeletouId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereRhAprovacaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereSalarioAnterior($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereStatusAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereStatusAprovacaoRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereUserAprovacaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteFixoPrevista withoutTrashed()
 *
 * @property int|null $aprovacao_extra_id
 * @property string|null $status_aprovacao_extra
 * @property string|null $obs_aprovacao_extra
 * @property Carbon|null $data_aprovacao_extra
 * @property-read User|null $UserAprovacaoExtra
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read mixed $aprovacao_extra_nome
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntermitenteFixoPrevista whereAprovacaoExtraId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntermitenteFixoPrevista whereDataAprovacaoExtra($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntermitenteFixoPrevista whereObsAprovacaoExtra($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntermitenteFixoPrevista whereStatusAprovacaoExtra($value)
 *
 * @mixin \Eloquent
 */
class IntermitenteFixoPrevista extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory, TenantTrait, SoftDeletes;

    protected static $logName = 'IntermitenteFixoPrevista';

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
        'filial',
        'centro_custo_filial_id',
        'cargo_anterior_id',
        'salario_anterior',
        'novo_cargo_id',
        'novo_salario',
        'user_id',
        'motivos',
        'user_aprovacao_id',
        'data_aprovacao',
        'obs_aprovacao',
        'status_aprovacao',
        'empresa_id',
        'gestor_id',
        'anterior_vaga_aberta_id',
        'nova_vaga_aberta_id',
        'area_etiqueta_id',
        'rh_aprovacao_id',
        'obs_rh',
        'status_aprovacao_rh',
        'data_aprovacao_rh',
        'aprovado_via_script',
        'quem_deletou_id',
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
        'filial' => 'boolean',
        'centro_custo_filial_id' => 'int',
        'cargo_anterior_id' => 'int',
        'salario_anterior' => 'float',
        'novo_cargo_id' => 'int',
        'novo_salario' => 'float',
        'user_id' => 'int',
        'motivos' => 'string',
        'created_at' => 'datetime:d/m/Y à\s H:i:s',
        'updated_at' => 'datetime:d/m/Y à\s H:i:s',
        'user_aprovacao_id' => 'int',
        'data_aprovacao' => 'date:d/m/Y',
        'obs_aprovacao' => 'string',
        'status_aprovacao' => 'string',
        'empresa_id' => 'int',
        'gestor_id' => 'int',
        'anterior_vaga_aberta_id' => 'int',
        'nova_vaga_aberta_id' => 'int',
        'area_etiqueta_id' => 'int',
        'rh_aprovacao_id' => 'int',
        'obs_rh' => 'string',
        'status_aprovacao_rh' => 'string',
        'data_aprovacao_rh' => 'date:d/m/Y',
        'aprovado_via_script' => 'boolean',
        'quem_deletou_id' => 'int',
        'aprovacao_extra_id' => 'int',
        'status_aprovacao_extra' => 'string',
        'obs_aprovacao_extra' => 'string',
        'data_aprovacao_extra' => 'datetime:d/m/Y à\s H:i:s',
    ];

    const STATUS_APROVADO = 'aprovado';

    const STATUS_REPROVADO = 'reprovado';

    const LISTA_STATUS_APROVACAO = [
        self::STATUS_APROVADO,
        self::STATUS_REPROVADO,
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    protected $appends = ['salario_anterior_format', 'novo_salario_format', 'aprovacao_extra_nome'];

    public function getSalarioAnteriorFormatAttribute()
    {
        return number_format($this->attributes['salario_anterior'], 2, ',', '.');
    }

    public function getAprovacaoExtraNomeAttribute()
    {
        return $this->UserAprovacaoExtra ? $this->UserAprovacaoExtra->nome : '';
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

    /** @return HasOne<VagasAbertas, $this> */
    public function VagaAbertaAnterior()
    {
        return $this->hasOne(VagasAbertas::class, 'id', 'anterior_vaga_aberta_id');
    }

    /** @return HasOne<VagasAbertas, $this> */
    public function VagaAbertaNova()
    {
        return $this->hasOne(VagasAbertas::class, 'id', 'nova_vaga_aberta_id');
    }

    /** @return HasOne<User, $this> */
    public function Solicitante()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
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
    public function RhAprovacao()
    {
        return $this->hasOne(User::class, 'id', 'rh_aprovacao_id');
    }

    /** @return HasOne<User, $this> */
    public function UserAprovacaoExtra()
    {
        return $this->hasOne(User::class, 'id', 'aprovacao_extra_id');
    }

    /** @return HasOne<User, $this> */
    public function QuemDeletou()
    {
        return $this->hasOne(User::class, 'id', 'quem_deletou_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'intermitente_fixo_previstas_anexos', 'intermitente_fixo_prevista_id', 'arquivo_id');
    }

    /** @return HasOne<CentroCustoFilial, $this> */
    public function CentroCustoFilial()
    {
        return $this->hasOne(CentroCustoFilial::class, 'id', 'centro_custo_filial_id');
    }

    /** @return HasOne<AreaEtiqueta, $this> */
    public function AreaEtiqueta()
    {
        return $this->hasOne(AreaEtiqueta::class, 'id', 'area_etiqueta_id');
    }
}
