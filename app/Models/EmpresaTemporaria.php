<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\EmpresaTemporaria
 *
 * @property int $id
 * @property int $empresa_id
 * @property string $razao_social
 * @property array $dados
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $Empresa
 *
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria query()
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria whereDados($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria whereRazaoSocial($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaTemporaria whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class EmpresaTemporaria extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory, TenantTrait;

    protected static $logName = 'EmpresaTemporaria';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'empresa_id',
        'razao_social',
        'dados',
        'ativo',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'razao_social' => 'string',
        'dados' => 'array',
        'ativo' => 'boolean',
    ];

    /** @return HasOne<User, $this> */
    public function Empresa()
    {
        return $this->hasOne(User::class, 'id', 'empresa_id');
    }
}
