<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $documento_para_assinatura_id
 * @property string $evento
 * @property array<array-key, mixed>|null $payload
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read DocumentoParaAssinatura $documentoParaAssinatura
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoAssinaturaEvento newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoAssinaturaEvento newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoAssinaturaEvento query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoAssinaturaEvento whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoAssinaturaEvento whereDocumentoParaAssinaturaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoAssinaturaEvento whereEvento($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoAssinaturaEvento whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoAssinaturaEvento wherePayload($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoAssinaturaEvento whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class DocumentoAssinaturaEvento extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'DocumentoAssinaturaEvento';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'documento_assinatura_eventos';

    public $timestamps = true;

    protected $fillable = [
        'documento_para_assinatura_id',
        'evento',
        'payload',
    ];

    protected $casts = [
        'id' => 'int',
        'documento_para_assinatura_id' => 'int',
        'payload' => 'array',
    ];

    const EVENTO_ENVIADO = 'enviado';

    const EVENTO_REENVIADO = 'reenviado';

    const EVENTO_VISUALIZADO = 'visualizado';

    const EVENTO_ASSINADO = 'assinado';

    const EVENTO_RECUSADO = 'recusado';

    const EVENTO_EXPIRADO = 'expirado';

    const EVENTO_CANCELADO = 'cancelado';

    const EVENTO_DOWNLOAD = 'download';

    const EVENTO_EXPORTADO = 'exportado';

    /** @return BelongsTo<DocumentoParaAssinatura, $this> */
    public function documentoParaAssinatura()
    {
        return $this->belongsTo(DocumentoParaAssinatura::class);
    }
}
