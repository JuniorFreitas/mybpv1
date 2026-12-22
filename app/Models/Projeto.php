<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Projeto
 *
 * @property int $id
 * @property string $nome
 * @property int $qnt_total
 * @property int $qnt_total_restante
 * @property int $preenchidas
 * @property int $empresa_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, VagaProjeto> $VagasProjeto
 * @property-read int|null $vagas_projeto_count
 * @property-read mixed $tem_vaga
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto query()
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto wherePreenchidas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto whereQntTotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto whereQntTotalRestante($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Projeto whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class Projeto extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory, TenantTrait;

    protected static $logName = 'Projeto';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'projetos';

    protected $fillable = [
        'nome',
        'qnt_total',
        'qnt_total_restante',
        'preenchidas',
        'empresa_id',
    ];

    protected $casts = [
        'nome' => 'string',
        'qnt_total' => 'int',
        'qnt_total_restante' => 'int',
        'preenchidas' => 'int',
        'empresa_id' => 'int',
    ];

    protected $appends = ['tem_vaga'];

    public function getTemVagaAttribute()
    {
        return $this->qnt_total >= $this->preenchidas;
    }

    /** @return HasMany<VagaProjeto, $this> */
    public function VagasProjeto()
    {
        return $this->hasMany(VagaProjeto::class, 'projeto_id');
    }
}
