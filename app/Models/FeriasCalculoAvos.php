<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\FeriasCalculoAvos
 *
 * @property int $id
 * @property int $empresa_id
 * @property int $admissao_id
 * @property int $periodo_aquisitivo_id
 * @property float $total_avos
 * @property array|null $historico
 * @property bool $atualizado_via_script
 * @property Carbon $ultima_atualizacao
 * @property-read Admissao|null $Admissao
 * @property-read User|null $Empresa
 * @property-read PeriodoAquisitivo|null $PeriodoAquisitivo
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-write mixed $ultima_atualiazao
 *
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos query()
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos whereAdmissaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos whereAtualizadoViaScript($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos whereHistorico($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos wherePeriodoAquisitivoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos whereTotalAvos($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeriasCalculoAvos whereUltimaAtualizacao($value)
 *
 * @mixin \Eloquent
 */
class FeriasCalculoAvos extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logFillable = true;

    protected static $logName = 'ferias_calculo_avos';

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

    protected $table = 'ferias_calculo_avos';

    public $timestamps = false;

    protected $fillable = [
        'admissao_id',
        'empresa_id',
        'periodo_aquisitivo_id',
        'total_avos',
        'historico',
        'atualizado_via_script',
        'ultima_atualizacao',
    ];

    protected $casts = [
        'id' => 'int',
        'admissao_id' => 'int',
        'empresa_id' => 'int',
        'periodo_aquisitivo_id' => 'int',
        'total_avos' => 'float',
        'historico' => 'json',
        'atualizado_via_script' => 'boolean',
        'ultima_atualizacao' => 'date:d/m/Y',
    ];

    public function setUltimaAtualiazaoAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['ultima_atualizacao'] = $data->dataInsert();
    }

    /** @return HasOne<User, $this> */
    public function Empresa()
    {
        return $this->hasOne(User::class, 'id', 'empresa_id');
    }

    /** @return HasOne<PeriodoAquisitivo, $this> */
    public function PeriodoAquisitivo()
    {
        return $this->hasOne(PeriodoAquisitivo::class, 'id', 'periodo_aquisitivo_id');
    }

    /** @return HasOne<Admissao, $this> */
    public function Admissao()
    {
        return $this->hasOne(Admissao::class, 'id', 'admissao_id');
    }

    // O cálculo dos avos segue a CLT e está em App\Domain\Ferias\CalculoAvosClt
    // (gravação: App\Infrastructure\Ferias\AtualizadorAvosFerias).
}
