<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\CurriculoQualificacao
 *
 * @property int $id
 * @property int $curriculo_id
 * @property string $nome
 * @property string $instituicao
 * @property string $mes_conclusao
 * @property int $ano_conclusao
 * @property-read Curriculo|null $Curriculo
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|CurriculoQualificacao newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CurriculoQualificacao newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CurriculoQualificacao query()
 * @method static \Illuminate\Database\Eloquent\Builder|CurriculoQualificacao whereAnoConclusao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CurriculoQualificacao whereCurriculoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CurriculoQualificacao whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CurriculoQualificacao whereInstituicao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CurriculoQualificacao whereMesConclusao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CurriculoQualificacao whereNome($value)
 *
 * @mixin \Eloquent
 */
class CurriculoQualificacao extends Model
{
    use HasFactory,LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'curriculo_qualificacao';

    protected static $logOnlyDirty = true;

    protected static $submitEmptyLogs = false;

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'curriculo_qualificacoes';

    public $timestamps = false;

    protected $fillable = [
        'nome',
        'curriculo_id',
        'instituicao',
        'mes_conclusao',
        'ano_conclusao',
    ];

    protected $casts = [
        'id' => 'int',
        'nome' => 'string',
        'curriculo_id' => 'int',
        'instituicao' => 'string',
        'mes_conclusao' => 'string',
        'ano_conclusao' => 'int',
    ];

    /** @return HasOne<Curriculo, $this> */
    public function Curriculo()
    {
        return $this->hasOne(Curriculo::class, 'id', 'curriculo');
    }
}
