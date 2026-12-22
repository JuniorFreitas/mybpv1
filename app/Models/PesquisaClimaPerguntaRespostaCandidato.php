<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\PesquisaClimaPerguntaRespostaCandidato
 *
 * @property int $id
 * @property int $feedback_id
 * @property int $pergunta_id
 * @property int|null $resposta_id
 * @property string|null $respostadigitada
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $cliente_id
 * @property-read Cliente|null $Cliente
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read PesquisaClimaPergunta|null $Pergunta
 * @property-read PesquisaClimaPerguntaResposta|null $Resposta
 *
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato query()
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato whereClienteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato wherePerguntaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato whereRespostaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato whereRespostadigitada($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PesquisaClimaPerguntaRespostaCandidato whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class PesquisaClimaPerguntaRespostaCandidato extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'PesquisaClimaPerguntaRespostaCandidato';

    protected $fillable = [
        'feedback_id',
        'cliente_id',
        'pergunta_id',
        'resposta_id',
        'respostadigitada',
    ];

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $casts = [
        'feedback_id' => 'int',
        'pergunta_id' => 'int',
    ];

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasOne<PesquisaClimaPergunta, $this> */
    public function Pergunta()
    {
        return $this->hasOne(PesquisaClimaPergunta::class, 'id', 'pergunta_id');
    }

    /** @return HasOne<PesquisaClimaPerguntaResposta, $this> */
    public function Resposta()
    {
        return $this->hasOne(PesquisaClimaPerguntaResposta::class, 'id', 'resposta_id');
    }

    /** @return HasOne<Cliente, $this> */
    public function Cliente()
    {
        return $this->hasOne(Cliente::class, 'id', 'cliente_id');
    }
}
