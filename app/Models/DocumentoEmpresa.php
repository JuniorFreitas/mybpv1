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
 * App\Models\DocumentoEmpresa
 *
 * @property int $id
 * @property int $empresa_id
 * @property int|null $contrato_id
 * @property bool $tipo_empresa
 * @property array $documentos_empresa
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Arquivo> $Anexo
 * @property-read int|null $anexo_count
 * @property-read DocumentoContratos|null $Contrato
 * @property-read Cliente|null $Empresa
 *
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa query()
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa whereContratoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa whereDocumentosEmpresa($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa whereTipoEmpresa($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentoEmpresa whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class DocumentoEmpresa extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory, TenantTrait;

    protected static $logName = 'DocumentoEmpresa';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'documento_empresas';

    protected $fillable = [
        'documentos_empresa',
        'empresa_id',
        'contrato_id',
        'tipo_empresa',
        'ativo',
    ];

    protected $casts = [
        'documentos_empresa' => 'json',
        'empresa_id' => 'int',
        'contrato_id' => 'int',
        'tipo_empresa' => 'boolean',
        'ativo' => 'boolean',
    ];

    public function getDocumentosEmpresaAttribute($value)
    {
        return json_decode($value);
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexo()
    {
        return $this->belongsToMany(Arquivo::class, 'documento_legais_empresas_anexos', 'id', 'arquivo_id');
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
