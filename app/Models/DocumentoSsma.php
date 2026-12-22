<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\DocumentoSsma
 *
 * @property int $id
 * @property int $empresa_id
 * @property int|null $contrato_id
 * @property bool $tipo_ssma
 * @property array $documentos_ssma
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Arquivo> $Anexo
 * @property-read int|null $anexo_count
 * @property-read DocumentoContratos|null $Contrato
 * @property-read Cliente|null $Empresa
 *
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma query()
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma whereContratoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma whereDocumentosSsma($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma whereTipoSsma($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoSsma whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class DocumentoSsma extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory, TenantTrait;

    protected static $logName = 'DocumentoSsma';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'documento_ssmas';

    protected $fillable = [
        'documentos_ssma',
        'empresa_id',
        'contrato_id',
        'tipo_ssma',
        'ativo',
    ];

    protected $casts = [
        'documentos_ssma' => 'json',
        'empresa_id' => 'int',
        'contrato_id' => 'int',
        'tipo_ssma' => 'boolean',
        'ativo' => 'boolean',
    ];

    public function getDocumentosSsmaAttribute($value)
    {
        return json_decode($value);
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexo()
    {
        return $this->belongsToMany(Arquivo::class, 'documento_legais_ssmas_anexos', 'id', 'arquivo_id');

    }

    /** @return HasOne<Cliente, $this> */
    public function Empresa()
    {
        return $this->hasOne(Cliente::class, 'id', 'empresa_id');
    }

    /** @return HasOne<DocumentoContratos, $this> */
    public function Contrato()
    {
        return $this->hasOne(DocumentoContratos::class, 'id', 'contrato_id');
    }
}
