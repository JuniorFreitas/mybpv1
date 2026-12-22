<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\AtaReuniaoParticipante
 *
 * @property int $id
 * @property int $ata_reuniao_id
 * @property string|null $nome
 * @property int|null $user_id
 * @property string $funcao
 * @property-read AtaReuniao|null $AtaReuniao
 * @property-read User|null $User
 *
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoParticipante newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoParticipante newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoParticipante query()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoParticipante whereAtaReuniaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoParticipante whereFuncao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoParticipante whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoParticipante whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoParticipante whereUserId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class AtaReuniaoParticipante extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'AtaReuniaoParticipante';

    protected $fillable = [
        'ata_reuniao_id',
        'nome',
        'user_id',
        'funcao',
    ];

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    public $timestamps = false;

    /** @return HasOne<AtaReuniao, $this> */
    public function AtaReuniao()
    {
        return $this->hasOne(AtaReuniao::class, 'id', 'ata_reuniao_id');
    }

    /** @return HasOne<User, $this> */
    public function User()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
}
