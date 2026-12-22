<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Exame
 *
 * @property int $id
 * @property int $empresa_id
 * @property int|null $exame_tipo_id
 * @property string $label
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Exame newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Exame newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Exame query()
 * @method static \Illuminate\Database\Eloquent\Builder|Exame whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Exame whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Exame whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Exame whereExameTipoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Exame whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Exame whereLabel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Exame whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class Exame extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'Exame';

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
        'exame_tipo_id',
        'label',
        'ativo',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'exame_tipo_id' => 'int',
        'label' => 'string',
        'ativo' => 'boolean',
    ];
}
