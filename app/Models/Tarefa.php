<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Tarefa
 *
 * @property int $id
 * @property int $lista_id
 * @property int $user_id
 * @property int|null $quem_deletou_id
 * @property string $titulo
 * @property string|null $descricao
 * @property int $ordem
 * @property Carbon|null $datahora_inicio
 * @property Carbon|null $datahora_entrega
 * @property string|null $lembrete
 * @property bool $concluido
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 * @property-read Collection<int, ChecklistsTarefa> $Checklists
 * @property-read int|null $checklists_count
 * @property-read ListaTarefa|null $Lista
 * @property-read Collection<int, LogWeekly> $Logs
 * @property-read int|null $logs_count
 * @property-read Collection<int, User> $Membros
 * @property-read int|null $membros_count
 * @property-read User|null $Usuario
 * @property-read User|null $QuemDeletou
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read mixed $data_hora_entrega_formatada
 * @property-read mixed $data_hora_inicio_formatada
 * @property-read mixed $em_atraso
 * @property-read mixed $lembrete_text
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa query()
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereConcluido($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereDatahoraEntrega($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereDatahoraInicio($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereDescricao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereLembrete($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereListaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereOrdem($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereTitulo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tarefa whereUserId($value)
 *
 * @mixin \Eloquent
 */
class Tarefa extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'Tarefa';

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

    protected $table = 'tarefas';

    protected $fillable = [
        'lista_id',
        'titulo',
        'descricao',
        'datahora_inicio',
        'datahora_entrega',
        'lembrete',
        'ordem',
        'concluido',
        'user_id',
        'quem_deletou_id',
    ];

    protected $casts = [
        'id' => 'int',
        'lista_id' => 'int',
        'user_id' => 'int',
        'quem_deletou_id' => 'int',
        'titulo' => 'string',
        'descricao' => 'string',
        'ordem' => 'int',
        'datahora_inicio' => 'datetime:d/m/Y à\s H:i',
        'datahora_entrega' => 'datetime:d/m/Y à\s H:i',
        'lembrete' => 'string',
        'concluido' => 'boolean',
        'created_at' => 'datetime:d/m/Y à\s H:i:s',
        'updated_at' => 'datetime:d/m/Y à\s H:i:s',
        'deleted_at' => 'datetime:d/m/Y à\s H:i:s',
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    protected $with = [];

    protected $appends = [
        'emAtraso',
        'lembreteText',
    ];

    public $timestamps = true;

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->user_id = auth()->user()->id;
        });

        static::deleting(function (Tarefa $model) {
            if ($model->isForceDeleting()) {
                return;
            }
            $userId = (int) auth()->id();
            if (! $userId) {
                return;
            }
            $model->quem_deletou_id = $userId;
            $model->saveQuietly();
        });
    }

    public function getDeletedAtBrAttribute(): ?string
    {
        return $this->deleted_at?->format('d/m/Y \à\s H:i');
    }

    /** @return HasOne<ListaTarefa, $this> */
    public function Lista()
    {
        return $this->hasOne(ListaTarefa::class, 'id', 'lista_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function Membros()
    {
        return $this->belongsToMany(User::class, 'membros_tarefa', 'tarefa_id', 'user_id')
            ->select(['users.id', 'users.nome']);
    }

    /** @return HasMany<ChecklistsTarefa, $this> */
    public function Checklists()
    {
        return $this->hasMany(ChecklistsTarefa::class, 'tarefa_id', 'id')->orderBy('ordem');
    }

    /** @return HasOne<User, $this> */
    public function Usuario()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function QuemDeletou()
    {
        return $this->belongsTo(User::class, 'quem_deletou_id', 'id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'tarefa_anexos', 'tarefa_id', 'arquivo_id');
    }

    /** @return HasMany<LogWeekly, $this> */
    public function Logs()
    {
        return $this->hasMany(LogWeekly::class, 'tarefa_id', 'id')
            ->with('Usuario:id,nome')
            ->orderByDesc('created_at');
    }

    /** @return HasMany<TarefaComentario, $this> */
    public function Comentarios()
    {
        return $this->hasMany(TarefaComentario::class, 'tarefa_id', 'id')
            ->orderByDesc('created_at');
    }

    /** @return HasMany<TarefaComentario, $this> */
    public function ComentariosBloqueio()
    {
        return $this->hasMany(TarefaComentario::class, 'tarefa_id', 'id')
            ->where('tipo', TarefaComentario::TIPO_BLOQUEIO);
    }

    public function getDataHoraInicioFormatadaAttribute()
    {
        if ($this->datahora_inicio) {
            $datahora = new DataHora($this->datahora_inicio);

            return $datahora->dataCompleta().' às '.$datahora->horaCompleta();
        }

        return null;

    }

    public function setLembreteAttribute($value)
    {
        if ($value === null || $value === '' || $value === 'null') {
            $this->attributes['lembrete'] = null;

            return;
        }

        $entregaRaw = $this->attributes['datahora_entrega'] ?? null;
        if ($entregaRaw instanceof DateTimeInterface) {
            $entregaRaw = $entregaRaw->format('Y-m-d H:i:s');
        } elseif (is_string($entregaRaw) && $entregaRaw !== '') {
            $convertida = DataHora::converterDatePicker($entregaRaw) ?: $entregaRaw;
            $entregaRaw = $convertida;
        } else {
            $this->attributes['lembrete'] = null;

            return;
        }

        $dataLembrete = new DataHora($entregaRaw);
        $dataLembrete->setSegundo(0);

        switch ((string) $value) {
            case '5m':
                $dataLembrete->subtrairMinuto(5);
                $this->attributes['lembrete'] = $dataLembrete->dataHoraInsert();
                break;
            case '10m':
                $dataLembrete->subtrairMinuto(10);
                $this->attributes['lembrete'] = $dataLembrete->dataHoraInsert();
                break;
            case '15m':
                $dataLembrete->subtrairMinuto(15);
                $this->attributes['lembrete'] = $dataLembrete->dataHoraInsert();
                break;
            case '1H':
                $dataLembrete->subtrairHora(1);
                $this->attributes['lembrete'] = $dataLembrete->dataHoraInsert();
                break;
            case '2H':
                $dataLembrete->subtrairHora(2);
                $this->attributes['lembrete'] = $dataLembrete->dataHoraInsert();
                break;
            case '1d':
                $dataLembrete->subtrairDia(1);
                $this->attributes['lembrete'] = $dataLembrete->dataHoraInsert();
                break;
            case '2d':
                $dataLembrete->subtrairDia(2);
                $this->attributes['lembrete'] = $dataLembrete->dataHoraInsert();
                break;
            default:
                $this->attributes['lembrete'] = null;
                break;
        }
    }

    public function getLembreteTextAttribute()
    {
        $lembreteRaw = $this->attributes['lembrete'] ?? null;
        $entregaRaw = $this->attributes['datahora_entrega'] ?? null;
        if (! $lembreteRaw || ! $entregaRaw) {
            return null;
        }

        if ($entregaRaw instanceof DateTimeInterface) {
            $entregaRaw = $entregaRaw->format('Y-m-d H:i:s');
        }
        if ($lembreteRaw instanceof DateTimeInterface) {
            $lembreteRaw = $lembreteRaw->format('Y-m-d H:i:s');
        }

        $lembrete = new DataHora($lembreteRaw);
        $lembrete->setSegundo(0);

        $map = [
            '5m' => 5,
            '10m' => 10,
            '15m' => 15,
        ];
        foreach ($map as $code => $minutos) {
            $dataLembrete = new DataHora($entregaRaw);
            $dataLembrete->setSegundo(0);
            $dataLembrete->subtrairMinuto($minutos);
            if ($dataLembrete->toTimeStamp() === $lembrete->toTimeStamp()) {
                return $code;
            }
        }

        $dataLembrete = new DataHora($entregaRaw);
        $dataLembrete->setSegundo(0);
        $dataLembrete->subtrairHora(1);
        if ($dataLembrete->toTimeStamp() === $lembrete->toTimeStamp()) {
            return '1H';
        }

        $dataLembrete = new DataHora($entregaRaw);
        $dataLembrete->setSegundo(0);
        $dataLembrete->subtrairHora(2);
        if ($dataLembrete->toTimeStamp() === $lembrete->toTimeStamp()) {
            return '2H';
        }

        $dataLembrete = new DataHora($entregaRaw);
        $dataLembrete->setSegundo(0);
        $dataLembrete->subtrairDia(1);
        if ($dataLembrete->toTimeStamp() === $lembrete->toTimeStamp()) {
            return '1d';
        }

        $dataLembrete = new DataHora($entregaRaw);
        $dataLembrete->setSegundo(0);
        $dataLembrete->subtrairDia(2);
        if ($dataLembrete->toTimeStamp() === $lembrete->toTimeStamp()) {
            return '2d';
        }

        return null;
    }

    public function getDataHoraEntregaFormatadaAttribute()
    {
        if ($this->datahora_entrega) {
            $datahora = new DataHora($this->datahora_entrega);

            // return $datahora->dataCompleta() . ' às ' . $datahora->horaCompleta();
            return $datahora->dataCompleta().' às '.$datahora->hora().':'.$datahora->minuto();
        }

        return null;
    }

    public function getEmAtrasoAttribute()
    {
        if (! empty($this->concluido)) {
            return false;
        }

        $entregaRaw = $this->attributes['datahora_entrega'] ?? null;
        if (! $entregaRaw) {
            return false;
        }
        if ($entregaRaw instanceof DateTimeInterface) {
            $entregaRaw = $entregaRaw->format('Y-m-d H:i:s');
        }

        $agora = new DataHora;
        $dataDeEntrega = new DataHora($entregaRaw);

        return (int) $agora->toTimeStamp() > (int) $dataDeEntrega->toTimeStamp();
    }
}
