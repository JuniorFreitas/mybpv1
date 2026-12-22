<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Ciclo/campanha NPS: período com nome para exibir o modal e consolidar resultados.
 *
 * @property int $id
 * @property string $nome
 * @property Carbon $data_inicio
 * @property Carbon $data_fim
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read string $label
 * @property-read Collection<int, NpsResposta> $respostas
 * @property-read int|null $respostas_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo whereDataFim($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo whereDataInicio($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsCiclo whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class NpsCiclo extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'NpsCiclo';

    protected $table = 'nps_ciclos';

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
        'data_inicio',
        'data_fim',
        'ativo',
    ];

    protected $casts = [
        'data_inicio' => 'date',
        'data_fim' => 'date',
        'ativo' => 'boolean',
    ];

    /**
     * Ciclo que está vigente hoje (hoje entre data_inicio e data_fim e ativo).
     */
    public static function cicloVigente(): ?self
    {
        $hoje = now()->toDateString();

        return static::query()
            ->where('ativo', true)
            ->where('data_inicio', '<=', $hoje)
            ->where('data_fim', '>=', $hoje)
            ->orderByDesc('data_inicio')
            ->first();
    }

    /** @return HasMany<NpsResposta, $this> */
    public function respostas()
    {
        return $this->hasMany(NpsResposta::class, 'nps_ciclo_id');
    }

    /**
     * Label para selects (nome + período).
     */
    public function getLabelAttribute(): string
    {
        return $this->nome.' ('.$this->data_inicio->format('d/m/Y').' a '.$this->data_fim->format('d/m/Y').')';
    }
}
