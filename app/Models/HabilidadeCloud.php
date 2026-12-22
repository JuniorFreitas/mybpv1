<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\HabilidadeCloud
 *
 * @property int $id
 * @property string $nome
 * @property-read Collection<int, GrupoCloud> $grupo
 * @property-read int|null $grupo_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|HabilidadeCloud newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|HabilidadeCloud newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|HabilidadeCloud query()
 * @method static \Illuminate\Database\Eloquent\Builder|HabilidadeCloud whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HabilidadeCloud whereNome($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class HabilidadeCloud extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'HabilidadeCloud';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'nome',
    ];

    public function usesTimestamps(): bool
    {
        return false;
    }

    /** @return BelongsToMany<GrupoCloud, $this> */
    public function grupo()
    {
        return $this->belongsToMany(GrupoCloud::class, 'grupo_habilidade_cloud');
    }
}
