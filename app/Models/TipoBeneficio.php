<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Scopes\ScopeClientesEmpresa;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\TipoBeneficio
 *
 * @property int $id
 * @property string $nome
 * @property int|null $cliente_id
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $empresa_id
 * @property-read User|null $Empresa
 *
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio query()
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio whereClienteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TipoBeneficio whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class TipoBeneficio extends Model
{
    use LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logName = 'TipoBeneficio';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'nome',
        'empresa_id',
        'ativo',
    ];

    protected $casts = [
        'nome' => 'string',
        'empresa_id' => 'int',
        'ativo' => 'boolean',
    ];

    protected $table = 'tipo_beneficios';

    /** @return HasOne<User, $this> */
    public function Empresa()
    {
        return $this->hasOne(User::class, 'id', 'empresa_id');
    }

    //    //Scopo de ClienteID (Empresa)
    //    protected static function booted()
    //    {
    //        static::addGlobalScope(new ScopeClientesEmpresa);
    //    }
}
