<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\UsuarioDependente
 *
 * @property int $id
 * @property int $user_id
 * @property string $tipo
 * @property string|null $outro_tipo
 * @property string $nome
 * @property string|null $cpf
 * @property Carbon|null $nascimento
 * @property string|null $observacao
 *
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente query()
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente whereCpf($value)
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente whereNascimento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente whereObservacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente whereOutroTipo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente whereTipo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|UsuarioDependente whereUserId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class UsuarioDependente extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'UsuarioDependente';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'tipo',
        'outro_tipo',
        'nome',
        'cpf',
        'nascimento',
        'observacao',
    ];

    protected $casts = [
        'id' => 'int',
        'user_id' => 'int',
        'tipo' => 'string',
        'outro_tipo' => 'string',
        'nome' => 'string',
        'cpf' => 'string',
        'nascimento' => 'date:d/m/Y',
        'observacao' => 'string',
    ];

    const TIPO_CONJUGE = 'conjuge';

    const TIPO_FILHO = 'filho';

    const TIPO_OUTRO = 'outro';

    public const TIPOS_DEPENDENTES = ['conjuge' => 'Cônjuge', 'filho' => 'Filho', 'outro' => 'Outro'];

    // Acessor ->nascimento
    public function getNascimentoAttribute($value)
    {
        $data = new DataHora($this->attributes['nascimento']);

        return is_null($this->attributes['nascimento']) ? null : $data->dataCompleta();
    }

    // Modificador ->nascimento
    public function setNascimentoAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['nascimento'] = is_null($value) ? null : $data->dataInsert();
    }
}
