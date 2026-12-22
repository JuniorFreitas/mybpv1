<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\ClienteAreaEtiqueta
 *
 * @property int $cliente_id
 * @property int $area_etiqueta_id
 * @property string|null $numero_supervisor
 * @property mixed $0
 * @property mixed $1
 * @property mixed $2
 *
 * @method static \Illuminate\Database\Eloquent\Builder|ClienteAreaEtiqueta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ClienteAreaEtiqueta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ClienteAreaEtiqueta query()
 * @method static \Illuminate\Database\Eloquent\Builder|ClienteAreaEtiqueta whereAreaEtiquetaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ClienteAreaEtiqueta whereClienteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ClienteAreaEtiqueta whereNumeroSupervisor($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class ClienteAreaEtiqueta extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'ClienteAreaEtiqueta';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'cliente_area_etiquetas';

    protected $casts = ['cliente_id', 'area_etiqueta_id', 'numero_supervisor'];
}
