<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\AvaliacaoNoventaVencimento
 *
 * @property int $id
 * @property int $feedback_id
 * @property string|null $prazo_dez_inicial
 * @property string|null $prazo_cinco_inicial
 * @property string|null $prazo_dia_inicial
 * @property string|null $prazo_dez_final
 * @property string|null $prazo_cinco_final
 * @property string|null $prazo_dia_final
 * @property-read FeedbackCurriculo|null $FeedbackCurriculo
 *
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento query()
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento wherePrazoCincoFinal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento wherePrazoCincoInicial($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento wherePrazoDezFinal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento wherePrazoDezInicial($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento wherePrazoDiaFinal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AvaliacaoNoventaVencimento wherePrazoDiaInicial($value)
 *
 * @property string|null $token_avaliacao Token único para acesso público à avaliação
 * @property string|null $token_expiracao Data de expiração do token
 * @property int $avaliacao_realizada Indica se a avaliação já foi realizada via token
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read Collection<int, AvaliacaoNoventaFeedbackQuantidade> $qntFeedback
 * @property-read int|null $qnt_feedback_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AvaliacaoNoventaVencimento whereAvaliacaoRealizada($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AvaliacaoNoventaVencimento whereTokenAvaliacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AvaliacaoNoventaVencimento whereTokenExpiracao($value)
 *
 * @mixin \Eloquent
 */
class AvaliacaoNoventaVencimento extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'AvaliacaoNoventaVencimento';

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
        'prazo_dez_inicial',
        'prazo_cinco_inicial',
        'prazo_dia_inicial',
        'prazo_dez_final',
        'prazo_cinco_final',
        'prazo_dia_final',
        'token_avaliacao',
        'token_expiracao',
        'avaliacao_realizada',
    ];

    protected $casts = [
        'feedback_id' => 'int',
        'prazo_dez_inicial' => 'string',
        'prazo_cinco_inicial' => 'string',
        'prazo_dia_inicial' => 'string',
        'prazo_dez_final' => 'string',
        'prazo_cinco_final' => 'string',
        'prazo_dia_final' => 'string',
    ];

    public $timestamps = false;

    public function setPrazoDezInicialAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['prazo_dez_inicial'] = $data->dataInsert();
    }

    public function getPrazoDezInicialAttribute($value)
    {
        $data = new DataHora($this->attributes['prazo_dez_inicial']);

        return $data->dataCompleta();
    }

    public function setPrazoCincoInicialAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['prazo_cinco_inicial'] = $data->dataInsert();
    }

    public function getPrazoCincoInicialAttribute($value)
    {
        $data = new DataHora($this->attributes['prazo_cinco_inicial']);

        return $data->dataCompleta();
    }

    public function setPrazoDiaInicialAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['prazo_dia_inicial'] = $data->dataInsert();
    }

    public function getPrazoDiaInicialAttribute($value)
    {
        $data = new DataHora($this->attributes['prazo_dia_inicial']);

        return $data->dataCompleta();
    }

    public function setPrazoDezFinalAttribute($value)
    {
        if ($value != null) {
            $data = new DataHora($value);
            $this->attributes['prazo_dez_final'] = $data->dataInsert();
        } else {
            $this->attributes['prazo_dez_final'] = null;
        }
    }

    public function getPrazoDezFinalAttribute($value)
    {
        if ($value != null) {
            $data = new DataHora($this->attributes['prazo_dez_final']);

            return $data->dataCompleta();
        } else {
            $this->attributes['prazo_dez_final'] = null;
        }
    }

    public function setPrazoCincoFinalAttribute($value)
    {
        if ($value != null) {
            $data = new DataHora($value);
            $this->attributes['prazo_cinco_final'] = $data->dataInsert();
        } else {
            $this->attributes['prazo_cinco_final'] = null;
        }
    }

    public function getPrazoCincoFinalAttribute($value)
    {
        if ($value != null) {
            $data = new DataHora($this->attributes['prazo_cinco_final']);

            return $data->dataCompleta();
        } else {
            $this->attributes['prazo_cinco_final'] = null;
        }
    }

    public function setPrazoDiaFinalAttribute($value)
    {
        if ($value != null) {
            $data = new DataHora($value);
            $this->attributes['prazo_dia_final'] = $data->dataInsert();
        } else {
            $this->attributes['prazo_dia_final'] = null;
        }
    }

    public function getPrazoDiaFinalAttribute($value)
    {
        if ($value != null) {
            $data = new DataHora($this->attributes['prazo_dia_final']);

            return $data->dataCompleta();
        } else {
            $this->attributes['prazo_dia_final'] = null;
        }
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function FeedbackCurriculo()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasMany<AvaliacaoNoventaFeedbackQuantidade, $this> */
    public function qntFeedback()
    {
        return $this->hasMany(AvaliacaoNoventaFeedbackQuantidade::class, 'feedback_id', 'feedback_id');
    }
}
