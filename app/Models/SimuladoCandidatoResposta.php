<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\SimuladoCandidatoResposta
 *
 * @property int $simulado_vaga_id
 * @property int|null $feedback_id
 * @property int $simulado_pergunta_id
 * @property int $simulado_resposta_id
 * @property-read Curriculo|null $Candidato
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read SimuladoPergunta|null $Perguntas
 * @property-read SimuladoResposta|null $Resposta
 * @property-read SimuladoCandidato|null $SimuladoCandidato
 * @property-read SimuladoVaga|null $SimuladoVaga
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|SimuladoCandidatoResposta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SimuladoCandidatoResposta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SimuladoCandidatoResposta query()
 * @method static \Illuminate\Database\Eloquent\Builder|SimuladoCandidatoResposta whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SimuladoCandidatoResposta whereSimuladoPerguntaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SimuladoCandidatoResposta whereSimuladoRespostaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SimuladoCandidatoResposta whereSimuladoVagaId($value)
 *
 * @mixin \Eloquent
 */
class SimuladoCandidatoResposta extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'SimuladoCandidatoResposta';

    protected static $logOnlyDirty = true;

    protected static $submitEmptyLogs = false;

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $primaryKey = 'simulado_vaga_id';

    protected $fillable = [
        'simulado_vaga_id',
        'feedback_id',
        'simulado_resposta_id',
        'simulado_pergunta_id',
    ];

    protected $casts = [
        'simulado_vaga_id' => 'int',
        'feedback_id' => 'int',
        'simulado_resposta_id' => 'int',
        'simulado_pergunta_id' => 'int',
    ];

    public $timestamps = false;

    /** @return HasOne<SimuladoVaga, $this> */
    public function SimuladoVaga()
    {
        return $this->hasOne(SimuladoVaga::class, 'id', 'simulado_vaga_id');
    }

    /** @return HasOne<SimuladoCandidato, $this> */
    public function SimuladoCandidato()
    {
        return $this->hasOne(SimuladoCandidato::class, 'curriculo_id', 'curriculo_id');
    }

    /** @return HasOne<Curriculo, $this> */
    public function Candidato()
    {
        return $this->hasOne(Curriculo::class, 'id', 'curriculo_id');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasOne<SimuladoPergunta, $this> */
    public function Perguntas()
    {
        return $this->hasOne(SimuladoPergunta::class, 'id', 'simulado_pergunta_id');
    }

    /** @return HasOne<SimuladoResposta, $this> */
    public function Resposta()
    {
        return $this->hasOne(SimuladoResposta::class, 'id', 'simulado_resposta_id');
    }
}
