<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\VagasAbertas
 *
 * @property int $id
 * @property int $vaga_id
 * @property string|null $titulo
 * @property string|null $descricao
 * @property int|null $municipio_id
 * @property bool $ativo
 * @property bool $ativo_sistema
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $empresa_id
 * @property-read Vaga|null $Cargo
 * @property-read Cliente|null $Empresa
 * @property-read Municipio|null $Municipio
 * @property-read Collection<int, VagaProjeto> $Projetos
 * @property-read int|null $projetos_count
 * @property-read Collection<int, SimuladoVaga> $Simulados
 * @property-read int|null $simulados_count
 * @property-read Collection<int, SimuladoVaga> $SimuladosAtivos
 * @property-read int|null $simulados_ativos_count
 * @property-read Vaga|null $Vaga
 * @property-read Vaga|null $VagaSelecionada
 * @property-read Collection<int, PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas query()
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereAtivoSistema($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereDescricao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereMunicipioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereTitulo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagasAbertas whereVagaId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class VagasAbertas extends Model
{
    use HasApiTokens, TenantTrait, LogsActivity, HasActivitylogOptions;

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'vaga_id',
        'titulo',
        'descricao',
        'municipio_id',
        'empresa_id',
        'ativo',
        'ativo_sistema',
    ];

    protected $casts = [
        'vaga_id' => 'int',
        'titulo' => 'string',
        'descricao' => 'string',
        'municipio_id' => 'int',
        'empresa_id' => 'int',
        'ativo' => 'boolean',
        'ativo_sistema' => 'boolean',
    ];

    /** @return HasOne<Cliente, $this> */
    public function Empresa()
    {
        return $this->hasOne(Cliente::class, 'id', 'empresa_id');
    }

    /** @return HasOne<Vaga, $this> */
    public function Vaga()
    {
        return $this->hasOne(Vaga::class, 'id', 'vaga_id');
    }

    /** @return HasOne<Vaga, $this> */
    public function Cargo()
    {
        return $this->hasOne(Vaga::class, 'id', 'vaga_id');
    }

    /** @return HasOne<Vaga, $this> */
    public function VagaSelecionada()
    {
        return $this->hasOne(Vaga::class, 'id', 'vaga_id');
    }

    /** @return HasOne<Municipio, $this> */
    public function Municipio()
    {
        return $this->hasOne(Municipio::class, 'id', 'municipio_id');
    }

    /** @return HasMany<SimuladoVaga, $this> */
    public function Simulados()
    {
        return $this->hasMany(SimuladoVaga::class, 'vagas_abertas_id', 'id');
    }

    /** @return HasMany<SimuladoVaga, $this> */
    public function SimuladosAtivos()
    {
        return $this->hasMany(SimuladoVaga::class, 'vaga_aberta_id', 'id')->whereAtivo(true);
    }

    /** @return HasMany<VagaProjeto, $this> */
    public function Projetos()
    {
        return $this->hasMany(VagaProjeto::class, 'vaga_aberta_id', 'id');
    }
}
