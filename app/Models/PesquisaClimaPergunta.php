<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\PesquisaClimaPergunta
 *
 * @property int $id
 * @property int $tipo_id
 * @property string $pergunta
 * @property bool $ativo
 * @property-read Collection<int, PesquisaClimaPerguntaRespostaCandidato> $PerguntaResposta
 * @property-read int|null $pergunta_resposta_count
 * @property-read Collection<int, PesquisaClimaPerguntaResposta> $Resposta
 * @property-read int|null $resposta_count
 * @property-read PesquisaClimaTipo|null $Tipo
 *
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPergunta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPergunta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPergunta query()
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPergunta whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPergunta whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPergunta wherePergunta($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPergunta whereTipoId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class PesquisaClimaPergunta extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'PesquisaClimaPergunta';

    protected $fillable = [
        'tipo_id',
        'pergunta',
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

    protected $casts = [
        'tipo_id' => 'int',
        'pergunta' => 'string',
        'ativo' => 'boolean',
    ];

    /** @return HasOne<PesquisaClimaTipo, $this> */
    public function Tipo()
    {
        return $this->hasOne(PesquisaClimaTipo::class, 'id', 'tipo_id');
    }

    /** @return HasMany<PesquisaClimaPerguntaResposta, $this> */
    public function Resposta()
    {
        return $this->hasMany(PesquisaClimaPerguntaResposta::class, 'pergunta_id', 'id');
    }

    /** @return HasMany<PesquisaClimaPerguntaRespostaCandidato, $this> */
    public function PerguntaResposta()
    {
        return $this->hasMany(PesquisaClimaPerguntaRespostaCandidato::class, 'pergunta_id', 'id');
    }
}
