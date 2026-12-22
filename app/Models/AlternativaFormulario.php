<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\AlternativaFormulario
 *
 * @property int $id
 * @property int|null $empresa_id
 * @property string $nome
 * @property string $tipo
 * @property-read Collection<int, RespostaAlternativas> $Opcoes
 * @property-read int|null $opcoes_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|AlternativaFormulario newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AlternativaFormulario newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AlternativaFormulario query()
 * @method static \Illuminate\Database\Eloquent\Builder|AlternativaFormulario whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AlternativaFormulario whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AlternativaFormulario whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AlternativaFormulario whereTipo($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class AlternativaFormulario extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'AlternativaFormulario';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'alternativa_formularios';

    protected $fillable = ['nome', 'tipo'];

    protected $casts = ['id' => 'int', 'nome' => 'string', 'tipo' => 'string'];

    public $timestamps = false;

    /** @return HasMany<RespostaAlternativas, $this> */
    public function Opcoes()
    {
        return $this->hasMany(RespostaAlternativas::class, 'alternativa_id', 'id')->orderBy('ordem');
    }
}
// \AlternativaFormulario::create(['nome' => 'teste', 'tipo' => 'text']);
