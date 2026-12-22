<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\IntermitenteTipo
 *
 * @property int $id
 * @property string $label
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $empresa_id
 *
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteTipo newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteTipo newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteTipo query()
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteTipo whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteTipo whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteTipo whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteTipo whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteTipo whereLabel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|IntermitenteTipo whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class IntermitenteTipo extends Model
{
    use LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logName = 'IntermitenteTipo';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = ['label', 'ativo', 'empresa_id'];

    protected $casts = ['label' => 'string', 'ativo' => 'boolean', 'empresa_id' => 'int'];
}
