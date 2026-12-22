<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\PlanejamentoDiario
 *
 * @property int $id
 * @property int $user_id
 * @property string $data
 * @property string|null $tarefas_agendadas
 * @property string|null $importante
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $empresa_id
 * @property mixed $0
 * @property mixed $1
 * @property-read Collection<int, PlanejamentoDiarioTarefas> $Tarefas
 * @property-read int|null $tarefas_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario query()
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario whereData($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario whereImportante($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario whereTarefasAgendadas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PlanejamentoDiario whereUserId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class PlanejamentoDiario extends Model
{
    use LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logName = 'PlanejamentoDiario';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'data',
        'user_id',
        'tarefas_agendadas',
        'importante',
        'empresa_id',
    ];

    protected $casts = [
        'tarefas_agendadas',
        'importante',
        'data' => 'string',
        'user_id' => 'int',
        'empresa_id' => 'int',
    ];

    public function getDataAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data
    public function setDataAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data'] = $data->dataInsert();
        }
    }

    /** @return HasMany<PlanejamentoDiarioTarefas, $this> */
    public function Tarefas()
    {
        return $this->hasMany(PlanejamentoDiarioTarefas::class, 'planejamento_id', 'id');
    }

    /** E2-17: busca por texto no que a tela mostra — tarefas agendadas, "importante" e as tarefas. */
    public function scopeBuscaTexto(Builder $query, string $termo): Builder
    {
        $like = '%'.$termo.'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('tarefas_agendadas', 'like', $like)
                ->orWhere('importante', 'like', $like)
                ->orWhereHas('Tarefas', fn (Builder $tarefa) => $tarefa->where('tarefa', 'like', $like));
        });
    }
}
