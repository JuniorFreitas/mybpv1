<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Scopes\ScopeClientesEmpresa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\PesquisaClimaCliente
 *
 * @property int $tipo_id
 * @property int $cliente_id
 * @property-read Cliente|null $Cliente
 * @property-read PesquisaClimaTipo|null $Tipo
 *
 * @method static Builder|PesquisaClimaCliente newModelQuery()
 * @method static Builder|PesquisaClimaCliente newQuery()
 * @method static Builder|PesquisaClimaCliente query()
 * @method static Builder|PesquisaClimaCliente whereClienteId($value)
 * @method static Builder|PesquisaClimaCliente whereTipoId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class PesquisaClimaCliente extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'PesquisaClimaCliente';

    protected $fillable = [
        'tipo_id',
        'cliente_id',
    ];

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    public $timestamps = false;

    protected $casts = [
        'tipo_id' => 'int',
        'cliente_id' => 'int',
    ];

    /** @return HasOne<PesquisaClimaTipo, $this> */
    public function Tipo()
    {
        return $this->hasOne(PesquisaClimaTipo::class, 'id', 'tipo_id');
    }

    /** @return HasOne<Cliente, $this> */
    public function Cliente()
    {
        return $this->hasOne(Cliente::class, 'id', 'cliente_id');
    }

    protected static function booted()
    {
        static::addGlobalScope(new ScopeClientesEmpresa);
    }
}
