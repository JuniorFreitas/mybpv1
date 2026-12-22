<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Examesesmt
 *
 * @property int $id
 * @property int|null $feedback_id
 * @property int $exame_funcionario_id
 * @property int $empresa_id
 * @property bool $exame_realizado
 * @property array|null $resultado
 * @property string|null $data_realizacao
 * @property string|null $data_vencimento
 * @property bool $vencido
 * @property bool $atual
 * @property int $user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 * @property-read User|null $Empresa
 * @property-read Collection<int, ExameFuncionario> $ExameFuncionario
 * @property-read int|null $exame_funcionario_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt query()
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereAtual($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereDataRealizacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereDataVencimento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereExameFuncionarioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereExameRealizado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereResultado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Examesesmt whereVencido($value)
 *
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class Examesesmt extends Model
{
    use LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logName = 'Examesesmt';

    protected $table = 'examesesmts';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'exame_funcionario_id',
        'empresa_id',
        'exame_realizado',
        'resultado',
        'data_realizacao',
        'data_vencimento',
        'vencido',
        'atual',
        'user_id',
        'feedback_id',
    ];

    protected $casts = [
        'id' => 'int',
        'exame_funcionario_id' => 'int',
        'empresa_id' => 'int',
        'exame_realizado' => 'boolean',
        'resultado' => 'json',
        'data_realizacao' => 'string',
        'data_vencimento' => 'string',
        'vencido' => 'boolean',
        'atual' => 'boolean',
        'user_id' => 'int',
        'feedback_id' => 'int',
    ];

    // Modificador ->data_realizacao
    public function setDataRealizacaoAttribute($value)
    {
        if ($value === null || $value === '') {
            $this->attributes['data_realizacao'] = null;

            return;
        }

        $data = new DataHora($value);
        $this->attributes['data_realizacao'] = $data->dataInsert();
    }

    public function getDataRealizacaoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_realizacao']);

            return $data->dataCompleta();
        }
    }

    public function getDataRealizacaoBrAttribute(): ?string
    {
        $valor = $this->attributes['data_realizacao'] ?? null;

        return $valor ? (new DataHora($valor))->dataCompleta() : null;
    }

    // Modificador ->data_vencimento
    public function setDataVencimentoAttribute($value)
    {
        if ($value === null || $value === '') {
            $this->attributes['data_vencimento'] = null;

            return;
        }

        $data = new DataHora($value);
        $this->attributes['data_vencimento'] = $data->dataInsert();
    }

    public function getDataVencimentoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_vencimento']);

            return $data->dataCompleta();
        }
    }

    public function getDataVencimentoBrAttribute(): ?string
    {
        $valor = $this->attributes['data_vencimento'] ?? null;

        return $valor ? (new DataHora($valor))->dataCompleta() : null;
    }

    /** @return HasOne<User, $this> */
    public function Empresa()
    {
        return $this->hasOne(User::class, 'id', 'empresa_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'controle_exame_sesmt_anexos', 'examesesmt_id', 'arquivo_id');
    }

    /** @return HasMany<ExameFuncionario, $this> */
    public function ExameFuncionario()
    {
        return $this->hasMany(ExameFuncionario::class, 'id', 'exame_funcionario_id');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->user_id = auth()->id() ?? $model->user_id;
        });

        static::updating(function ($model) {
            $model->user_id = auth()->id() ?? $model->user_id;
        });
    }
}
