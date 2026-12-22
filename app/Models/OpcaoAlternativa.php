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
 * App\Models\OpcaoAlternativa
 *
 * @property int $id
 * @property int $alternativa_id
 * @property string $label
 * @property bool $selecionado
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|OpcaoAlternativa newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|OpcaoAlternativa newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|OpcaoAlternativa query()
 * @method static \Illuminate\Database\Eloquent\Builder|OpcaoAlternativa whereAlternativaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|OpcaoAlternativa whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|OpcaoAlternativa whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|OpcaoAlternativa whereLabel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|OpcaoAlternativa whereSelecionado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|OpcaoAlternativa whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class OpcaoAlternativa extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'OpcaoAlternativa';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'alternativa_id',
        'label',
        'selecionado',
    ];

    protected $casts = [
        'alternativa_id' => 'int',
        'label' => 'string',
        'selecionado' => 'boolean',
    ];
}
