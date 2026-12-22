<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\MetasFeedback
 *
 * @property int $id
 * @property int $feedback_id
 * @property string $nome
 * @property string $descricao
 * @property Carbon $data_inicio
 * @property Carbon $data_fim
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read FeedbackCurriculo|null $Feedback
 *
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback query()
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback whereDataFim($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback whereDataInicio($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback whereDescricao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MetasFeedback whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class MetasFeedback extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'MetasFeedback';

    protected $fillable = [
        'feedback_id',
        'nome',
        'descricao',
        'data_inicio',
        'data_fim',
    ];

    protected $casts = [
        'feedback_id' => 'int',
        'nome' => 'string',
        'descricao' => 'string',
        'data_inicio' => 'date:d/m/Y',
        'data_fim' => 'date:d/m/Y',
    ];

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'metas_feedbacks';

    // Acessor ->data_fim
    public function getDataFimAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_fim']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_fim
    public function setDataFimAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_fim'] = $data->dataInsert();
        }
    }

    // Acessor ->data_inicio
    public function getDataInicioAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_inicio']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_inicio
    public function setDataInicioAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_inicio'] = $data->dataInsert();
        }
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }
}
