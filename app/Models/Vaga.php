<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Vaga
 *
 * @property int $id
 * @property int|null $categoria_id
 * @property string $nome
 * @property bool $ativo
 * @property int|null $empresa_id
 * @property-read CategoriaVagas|null $Categoria
 * @property-read User|null $Empresa
 * @property-read Collection<int, Etapas> $EtapaStatus
 * @property-read int|null $etapa_status_count
 * @property-read Collection<int, SimuladoVaga> $SimuladoVaga
 * @property-read int|null $simulado_vaga_count
 * @property-read VagasAbertas|null $VagaAberta
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Vaga newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Vaga newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Vaga query()
 * @method static \Illuminate\Database\Eloquent\Builder|Vaga whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Vaga whereCategoriaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Vaga whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Vaga whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Vaga whereNome($value)
 *
 * @mixin \Eloquent
 */
class Vaga extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logFillable = true;

    protected static $logName = 'vaga';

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

    protected $table = 'vagas';

    protected $fillable = ['categoria_id', 'nome', 'ativo', 'empresa_id', 'cbo_id'];

    protected $casts = ['id' => 'int', 'categoria_id' => 'int', 'nome' => 'string', 'ativo' => 'boolean', 'empresa_id' => 'int', 'cbo_id' => 'int'];

    public function usesTimestamps()
    {
        return false;
    }

    /** @return HasOne<CategoriaVagas, $this> */
    public function Categoria()
    {
        return $this->hasOne(CategoriaVagas::class, 'id', 'categoria_id');
    }

    /** @return HasMany<SimuladoVaga, $this> */
    public function SimuladoVaga()
    {
        return $this->hasMany(SimuladoVaga::class, 'vaga_id', 'id');
    }

    /** @return HasMany<Etapas, $this> */
    public function EtapaStatus()
    {
        return $this->hasMany(Etapas::class, 'vaga_id', 'id')->orderByDesc('updated_at');
    }

    /** @return HasOne<User, $this> */
    public function Empresa()
    {
        return $this->hasOne(User::class, 'id', 'empresa_id');
    }

    /** @return HasOne<VagasAbertas, $this> */
    public function VagaAberta()
    {
        return $this->hasOne(VagasAbertas::class, 'vaga_id', 'id');
    }

    /** @return BelongsToMany<Vencimento, $this> */
    public function Vencimentos()
    {
        return $this->belongsToMany(Vencimento::class, 'vagas_vencimentos', 'vaga_id', 'vencimento_id')->withTimestamps();
    }

    /** @return BelongsTo<Cbo, $this> */
    public function Cbo()
    {
        return $this->belongsTo(Cbo::class, 'cbo_id');
    }
}
