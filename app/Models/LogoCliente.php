<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\LogoCliente
 *
 * @property int $id
 * @property string $nome
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Arquivo> $Fotos
 * @property-read int|null $fotos_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|LogoCliente newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LogoCliente newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LogoCliente query()
 * @method static \Illuminate\Database\Eloquent\Builder|LogoCliente whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LogoCliente whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LogoCliente whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LogoCliente whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class LogoCliente extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'LogoCliente';

    protected $table = 'cliente_logo_sites';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Fotos()
    {
        return $this->belongsToMany(Arquivo::class, 'cliente_logo_foto', 'cliente_id', 'arquivo_id')->withPivot(['ordem'])->orderBy('ordem');
    }
}
