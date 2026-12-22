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
 * App\Models\BeneficioFeedback
 *
 * @property int $beneficio_id
 * @property int $feedback_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Beneficio|null $Beneficio
 * @property-read FeedbackCurriculo|null $Feedback
 *
 * @method static \Illuminate\Database\Eloquent\Builder|BeneficioFeedback newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|BeneficioFeedback newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|BeneficioFeedback query()
 * @method static \Illuminate\Database\Eloquent\Builder|BeneficioFeedback whereBeneficioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|BeneficioFeedback whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|BeneficioFeedback whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|BeneficioFeedback whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class BeneficioFeedback extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'BeneficioFeedback';

    protected $fillable = [
        'feedback_id',
        'beneficio_id',
    ];

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'beneficio_feedbacks';

    protected $casts = [
        'feedback_id' => 'int',
        'beneficio_id' => 'int',
    ];

    // Acessor ->created_at
    public function getCreatedAtAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['created_at']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->created_at
    public function setCreatedAtAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['created_at'] = $data->dataInsert();
        }
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasOne<Beneficio, $this> */
    public function Beneficio()
    {
        return $this->hasOne(Beneficio::class, 'id', 'beneficio_id');
    }
}
