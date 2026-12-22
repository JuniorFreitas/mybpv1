<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\AvaliacaoAnualFeedback
 *
 * @property int $id
 * @property int $feedback_id
 * @property int $pergunta_id
 * @property int $nota
 * @property int $quantidade_avaliacao
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, AvaliacaoAnualFeedback> $AvaliacaoQuantidade
 * @property-read int|null $avaliacao_quantidade_count
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read FormularioAvaliacaoAnual|null $Pergunta
 * @property-read Topicos|null $Topicos
 * @property-read User|null $Usuario
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback query()
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback whereNota($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback wherePerguntaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback whereQuantidadeAvaliacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoAnualFeedback whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class AvaliacaoAnualFeedback extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'area';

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

    protected $fillable = [
        'feedback_id',
        'pergunta_id',
        'nota',
        'quantidade_avaliacao',
    ];

    protected $casts = [
        'feedback_id' => 'int',
        'pergunta_id' => 'int',
        'nota' => 'int',
        'quantidade_avaliacao' => 'int',
    ];

    protected $table = 'avaliacao_anual_feedbacks';

    /** @return HasOne<FormularioAvaliacaoAnual, $this> */
    public function Pergunta()
    {
        return $this->hasOne(FormularioAvaliacaoAnual::class, 'id', 'pergunta_id');
    }

    /** @return HasOne<Topicos, $this> */
    public function Topicos()
    {
        return $this->hasOne(Topicos::class, 'id', 'topicos_id');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasMany<AvaliacaoAnualFeedback, $this> */
    public function AvaliacaoQuantidade()
    {
        return $this->hasMany(AvaliacaoAnualFeedback::class, 'feedback_id', 'feedback_id');
    }

    /** @return HasOne<User, $this> */
    public function Usuario()
    {
        return $this->hasOne(User::class, 'id', 'gestor_id');
    }
}
