<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Afastamento
 *
 * @property int $id
 * @property int $feedback_id
 * @property int $cadastrado_id
 * @property string $motivo
 * @property string $data_inicio
 * @property string $data_fim
 * @property string|null $observacao
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read mixed $periodo
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento query()
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento whereCadastradoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento whereDataFim($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento whereDataInicio($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento whereMotivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento whereObservacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Afastamento whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Afastamento extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'afastamento';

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

    protected $table = 'afastamentos';

    protected $fillable = [
        'feedback_id',
        'cadastrado_id',
        'motivo',
        'data_inicio',
        'data_fim',
        'observacao',
        'periodo',
    ];

    protected $casts = [
        'feedback_id' => 'int',
        'cadastrado_id' => 'int',
        'motivo' => 'string',
        'data_inicio' => 'string',
        'data_fim' => 'string',
        'observacao' => 'string',
    ];

    protected $appends = ['periodo'];

    public function getPeriodoAttribute()
    {
        $dataInicio = (new DataHora($this->data_inicio))->dataCompleta();
        $dataFim = (new DataHora($this->data_fim))->dataCompleta();

        return "{$dataInicio} até {$dataFim}";
    }

    public function getDataInicioBrAttribute(): ?string
    {
        return empty($this->data_inicio) ? null : (new DataHora($this->data_inicio))->dataCompleta();
    }

    public function getDataFimBrAttribute(): ?string
    {
        return empty($this->data_fim) ? null : (new DataHora($this->data_fim))->dataCompleta();
    }

    /**
     * Recebe "dd/mm/aaaa até dd/mm/aaaa" (formato do front) e grava data_inicio/data_fim.
     * Precisa existir para que o evento creating/updating não sobrescreva as datas com a data atual.
     */
    public function setPeriodoAttribute(string $valor): void
    {
        [$inicio, $fim] = array_map('trim', explode(' até ', $valor, 2));

        $this->attributes['data_inicio'] = (new DataHora($inicio))->dataInsert();
        $this->attributes['data_fim'] = (new DataHora($fim))->dataInsert();
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'afastamento_anexos', 'afastamento_id', 'arquivo_id');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->cadastrado_id) && auth()->check()) {
                $model->cadastrado_id = auth()->id();
            }
            if ((empty($model->attributes['data_inicio']) || empty($model->attributes['data_fim'])) && ! empty($model['periodo'])) {
                $periodo = explode(' até ', (string) $model['periodo']);
                if (count($periodo) === 2) {
                    $model->data_inicio = (new DataHora(trim($periodo[0])))->dataInsert();
                    $model->data_fim = (new DataHora(trim($periodo[1])))->dataInsert();
                }
            }
        });

        static::updating(function ($model) {
            if ((empty($model->attributes['data_inicio']) || empty($model->attributes['data_fim'])) && ! empty($model['periodo'])) {
                $periodo = explode(' até ', (string) $model['periodo']);
                if (count($periodo) === 2) {
                    $model->data_inicio = (new DataHora(trim($periodo[0])))->dataInsert();
                    $model->data_fim = (new DataHora(trim($periodo[1])))->dataInsert();
                }
            }
        });
    }
}
