<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\EtapaTipo
 *
 * @property int $id
 * @property int $cliente_id
 * @property string $nome
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Cliente|null $Cliente
 *
 * @method static \Illuminate\Database\Eloquent\Builder|EtapaTipo newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EtapaTipo newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EtapaTipo query()
 * @method static \Illuminate\Database\Eloquent\Builder|EtapaTipo whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EtapaTipo whereClienteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EtapaTipo whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EtapaTipo whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EtapaTipo whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EtapaTipo whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class EtapaTipo extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'EtapaTipo';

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
        'cliente_id',
        'ativo',
    ];

    protected $casts = [
        'nome' => 'string',
        'cliente_id' => 'int',
        'ativo' => 'boolean',
    ];

    /** @return HasOne<Cliente, $this> */
    public function Cliente()
    {
        return $this->hasOne(Cliente::class, 'id', 'cliente_id');
    }
}
