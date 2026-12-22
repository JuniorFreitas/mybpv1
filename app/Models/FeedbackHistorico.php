<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\FeedbackHistorico
 *
 * @property int $id
 * @property int $feedback_id
 * @property string $situacao
 * @property string $descricao
 * @property string $compromisso
 * @property string $data
 * @property int $user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read FeedbackCurriculo $Feedback
 * @property-read User $UsuarioRelator
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static Builder|FeedbackHistorico newModelQuery()
 * @method static Builder|FeedbackHistorico newQuery()
 * @method static Builder|FeedbackHistorico query()
 * @method static Builder|FeedbackHistorico whereCompromisso($value)
 * @method static Builder|FeedbackHistorico whereCreatedAt($value)
 * @method static Builder|FeedbackHistorico whereData($value)
 * @method static Builder|FeedbackHistorico whereDescricao($value)
 * @method static Builder|FeedbackHistorico whereFeedbackId($value)
 * @method static Builder|FeedbackHistorico whereId($value)
 * @method static Builder|FeedbackHistorico whereSituacao($value)
 * @method static Builder|FeedbackHistorico whereUpdatedAt($value)
 * @method static Builder|FeedbackHistorico whereUserId($value)
 *
 * @mixin \Eloquent
 */
class FeedbackHistorico extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'feedback_historico';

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
        'situacao',
        'descricao',
        'compromisso',
        'data',
        'user_id',
    ];

    protected $casts = [
        'id' => 'int',
        'feedback_id' => 'int',
        'situacao' => 'string',
        'descricao' => 'string',
        'compromisso' => 'string',
        'data' => 'string',
        'user_id' => 'int',
    ];

    public function setDataAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['data'] = $data->dataInsert();
        } else {
            $this->attributes['data'] = null;
        }
    }

    // Acessor ->entrevista
    public function getDataAttribute($value)
    {
        $data = new DataHora($this->attributes['data']);

        return $data->dataCompleta();
    }

    /** @return BelongsTo<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->belongsTo(FeedbackCurriculo::class, 'feedback_id');
    }

    /** @return BelongsTo<User, $this> */
    public function UsuarioRelator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->user_id = auth()->id();
        });
    }
}
