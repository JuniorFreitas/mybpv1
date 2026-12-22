<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\ExameFuncionario
 *
 * @property int $id
 * @property int $empresa_id
 * @property int $formulario_id
 * @property int $feedback_id
 * @property array $respostas
 * @property int $empresa_exame_id
 * @property int $user_encaminhou_id
 * @property string $token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool|null $pcmso
 * @property int|null $pcmso_id
 * @property int|null $exame_tipo_id
 * @property Carbon|null $encaminhamento_data
 * @property-read EmpresaExame|null $EmpresaExame
 * @property-read ExameTipo|null $ExameTipo
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read Formulario|null $Formulario
 * @property-read Pcmso|null $PcmsoDados
 * @property-read User|null $QuemEncaminhou
 * @property-read Examesesmt|null $Sesmt
 *
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario query()
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereEmpresaExameId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereEncaminhamentoData($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereExameTipoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereFormularioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario wherePcmso($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario wherePcmsoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereRespostas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameFuncionario whereUserEncaminhouId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class ExameFuncionario extends Model
{
    use LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logName = 'ExameFuncionario';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    const TABELA = 'exame_funcionarios';

    protected $table = self::TABELA;

    protected $fillable = [
        'empresa_id',
        'formulario_id',
        'feedback_id',
        'respostas',
        'empresa_exame_id',
        'user_encaminhou_id',
        'token',
        'pcmso',
        'pcmso_id',
        'exame_tipo_id',
        'encaminhamento_data',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'formulario_id' => 'int',
        'feedback_id' => 'int',
        'respostas' => 'array',
        'empresa_exame_id' => 'int',
        'user_encaminhou_id' => 'int',
        'token' => 'string',
        'created_at' => 'datetime:d/m/Y à\s H:i\h',
        'updated_at' => 'datetime:d/m/Y à\s H:i\h',
        'pcmso' => 'boolean',
        'pcmso_id' => 'int',
        'exame_tipo_id' => 'int',
        'encaminhamento_data' => 'date:d/m/Y',
    ];

    public function getEncaminhamentoDataAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['encaminhamento_data']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->encaminhamento_data
    public function setEncaminhamentoDataAttribute($value)
    {
        $this->attributes['encaminhamento_data'] = null;
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['encaminhamento_data'] = $data->dataInsert();
        }
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    /** @return HasOne<Formulario, $this> */
    public function Formulario()
    {
        return $this->hasOne(Formulario::class, 'id', 'formulario_id');
    }

    /** @return HasOne<EmpresaExame, $this> */
    public function EmpresaExame()
    {
        return $this->hasOne(EmpresaExame::class, 'id', 'empresa_exame_id');
    }

    /** @return HasOne<Examesesmt, $this> */
    public function Sesmt()
    {
        return $this->hasOne(Examesesmt::class, 'exame_funcionario_id', 'id');
    }

    /** @return HasOne<User, $this> */
    public function QuemEncaminhou()
    {
        return $this->hasOne(User::class, 'id', 'user_encaminhou_id');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasOne<Pcmso, $this> */
    public function PcmsoDados()
    {
        return $this->hasOne(Pcmso::class, 'id', 'pcmso_id');
    }

    /** @return HasOne<ExameTipo, $this> */
    public function ExameTipo()
    {
        return $this->hasOne(ExameTipo::class, 'id', 'exame_tipo_id');
    }

    //    public function Colaborador()
    //    {
    //        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id')->with('Curriculo');
    //    }

    // Scopo de ClienteID (Empresa)
    protected static function booted()
    {
        static::creating(function ($model) {
            $model->user_encaminhou_id = auth()->id() ?? $model->user_encaminhou_id;
        });

        static::updating(function ($model) {
            $model->user_encaminhou_id = $model->user_encaminhou_id ?? auth()->id();
        });
    }
}
