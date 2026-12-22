<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\PesquisaClimaPerguntaResposta
 *
 * @property int $id
 * @property int $pergunta_id
 * @property string $resposta
 * @property int $ativo
 * @property-read Collection<int, PesquisaClimaPerguntaRespostaCandidato> $PerguntaResposta
 * @property-read int|null $pergunta_resposta_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaResposta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaResposta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaResposta query()
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaResposta whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaResposta whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaResposta wherePerguntaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaResposta whereResposta($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class PesquisaClimaPerguntaResposta extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'PesquisaClimaPerguntaResposta';

    protected $fillable = [
        'pergunta_id',
        'resposta',
        'ativo',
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

    /** @return HasMany<PesquisaClimaPerguntaRespostaCandidato, $this> */
    public function PerguntaResposta()
    {
        return $this->hasMany(PesquisaClimaPerguntaRespostaCandidato::class, 'resposta_id', 'id');
    }
}
