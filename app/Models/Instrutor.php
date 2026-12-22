<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Instrutor
 *
 * @property int $id
 * @property string $nome
 * @property int|null $arquivo_id
 * @property string|null $assinatura
 * @property string|null $cargo
 * @property string|null $registro
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $empresa_id
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor query()
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereArquivoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereAssinatura($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereCargo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereRegistro($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Instrutor whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class Instrutor extends Model
{
    use HasFactory, TenantTrait, LogsActivity, HasActivitylogOptions;

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'instrutores';

    protected $fillable = ['id', 'nome', 'cargo', 'registro', 'arquivo_id', 'assinatura', 'ativo', 'empresa_id'];

    protected $casts = [
        'id' => 'int',
        'nome' => 'string',
        'cargo' => 'string',
        'registro' => 'string',
        'arquivo_id' => 'int',
        'assinatura' => 'string',
        'ativo' => 'boolean',
        'empresa_id' => 'int',
    ];

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'instrutor_anexos', 'instrutor_id', 'arquivo_id');
    }
}
