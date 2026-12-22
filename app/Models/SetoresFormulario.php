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
 * App\Models\SetoresFormulario
 *
 * @property int $id
 * @property int|null $empresa_id
 * @property string $nome
 * @property-read Collection<int, AlternativaFormulario> $Alternativas
 * @property-read int|null $alternativas_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|SetoresFormulario newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SetoresFormulario newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SetoresFormulario query()
 * @method static \Illuminate\Database\Eloquent\Builder|SetoresFormulario whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SetoresFormulario whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SetoresFormulario whereNome($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class SetoresFormulario extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'SetoresFormulario';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'setores_formularios';

    protected $fillable = ['nome'];

    protected $casts = ['id' => 'int', 'nome' => 'string'];

    public function usesTimestamps(): bool
    {
        return false;
    }

    /** @return BelongsToMany<AlternativaFormulario, $this> */
    public function Alternativas()
    {
        return $this->belongsToMany(AlternativaFormulario::class, 'setor_alternativas', 'setor_id', 'alternativa_id')
            ->withPivot([
                'obrigatorio',
                'min',
                'max',
                'ordem',
                'class_especial',
            ])->orderBy('ordem');
    }
}
