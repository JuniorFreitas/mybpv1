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
 * App\Models\ExameRisco
 *
 * @property int $id
 * @property int $empresa_id
 * @property int|null $risco_tipo
 * @property string $label
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ExameRiscoTipo|null $Tipo
 *
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco query()
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco whereLabel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco whereRiscoTipo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExameRisco whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class ExameRisco extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'ExameRisco';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'empresa_id',
        'risco_tipo',
        'label',
        'ativo',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'risco_tipo' => 'int',
        'label' => 'string',
        'ativo' => 'boolean',
    ];

    /** @return HasOne<ExameRiscoTipo, $this> */
    public function Tipo()
    {
        return $this->hasOne(ExameRiscoTipo::class, 'id', 'risco_tipo');
    }
}
