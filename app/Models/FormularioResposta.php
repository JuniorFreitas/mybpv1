<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\FormularioResposta
 *
 * @property int $id
 * @property int $formulario_id
 * @property int $user_id
 * @property array $respostas
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Formulario|null $Formulario
 * @property-read User|null $Usuario
 *
 * @method static \Illuminate\Database\Eloquent\Builder|FormularioResposta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FormularioResposta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FormularioResposta query()
 * @method static \Illuminate\Database\Eloquent\Builder|FormularioResposta whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FormularioResposta whereFormularioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FormularioResposta whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FormularioResposta whereRespostas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FormularioResposta whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FormularioResposta whereUserId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class FormularioResposta extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'FormularioResposta';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'user_id',
        'formulario_id',
        'respostas',
    ];

    protected $casts = [
        'id' => 'int',
        'user_id' => 'int',
        'formulario_id' => 'int',
        'respostas' => 'array',
    ];

    /** @return HasOne<Formulario, $this> */
    public function Formulario()
    {
        return $this->hasOne(Formulario::class, 'id', 'formulario_id');
    }

    /** @return HasOne<User, $this> */
    public function Usuario()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
}
