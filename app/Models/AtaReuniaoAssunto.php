<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\AtaReuniaoAssunto
 *
 * @property int $id
 * @property int $ata_reuniao_id
 * @property string $assunto
 * @property-read AtaReuniao|null $AtaReuniao
 *
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoAssunto newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoAssunto newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoAssunto query()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoAssunto whereAssunto($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoAssunto whereAtaReuniaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniaoAssunto whereId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class AtaReuniaoAssunto extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'AtaReuniaoAssunto';

    protected $fillable = [
        'ata_reuniao_id',
        'assunto',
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
}
