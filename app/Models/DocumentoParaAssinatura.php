<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string|null $token
 * @property int $empresa_id
 * @property string $tipo_documento
 * @property string $documentable_type
 * @property int $documentable_id
 * @property int|null $arquivo_id
 * @property int|null $arquivo_assinado_id
 * @property string|null $hash_sha256
 * @property string $status
 * @property Carbon|null $data_expiracao
 * @property int|null $solicitante_id
 * @property string $ordem_assinatura
 * @property Carbon|null $consentimento_ultimo_em
 * @property int|null $consentimento_ultimo_signatario_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read Arquivo|null $arquivo
 * @property-read Arquivo|null $arquivoAssinado
 * @property-read Model|\Eloquent $documentable
 * @property-read Cliente $empresa
 * @property-read Collection<int, DocumentoAssinaturaEvento> $eventos
 * @property-read int|null $eventos_count
 * @property-read Collection<int, DocumentoAssinaturaSignatario> $signatarios
 * @property-read int|null $signatarios_count
 * @property-read User|null $solicitante
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura porIdOuToken($idOrToken)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereArquivoAssinadoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereArquivoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereConsentimentoUltimoEm($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereConsentimentoUltimoSignatarioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereDataExpiracao($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereDocumentableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereDocumentableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereHashSha256($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereOrdemAssinatura($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereSolicitanteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereTipoDocumento($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentoParaAssinatura whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class DocumentoParaAssinatura extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory, TenantTrait;

    protected static $logName = 'DocumentoParaAssinatura';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'documento_para_assinatura';

    protected $fillable = [
        'empresa_id',
        'token',
        'tipo_documento',
        'documentable_type',
        'documentable_id',
        'arquivo_id',
        'arquivo_assinado_id',
        'hash_sha256',
        'status',
        'data_expiracao',
        'solicitante_id',
        'ordem_assinatura',
        'consentimento_ultimo_em',
        'consentimento_ultimo_signatario_id',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'arquivo_id' => 'int',
        'arquivo_assinado_id' => 'int',
        'solicitante_id' => 'int',
        'documentable_id' => 'int',
        'data_expiracao' => 'datetime',
        'consentimento_ultimo_em' => 'datetime',
        'consentimento_ultimo_signatario_id' => 'int',
    ];

    const STATUS_RASCUNHO = 'rascunho';

    const STATUS_ENVIADO = 'enviado';

    const STATUS_EM_ASSINATURA = 'em_assinatura';

    const STATUS_CONCLUIDO = 'concluido';

    const STATUS_EXPIRADO = 'expirado';

    const STATUS_CANCELADO = 'cancelado';

    const ORDEM_SEQUENCIAL = 'sequencial';

    const ORDEM_PARALELO = 'paralelo';

    const TIPOS_DOCUMENTO = [
        'contrato_legal',
        'contrato_trabalho',
        'carta_oferta',
        'termo_demissao',
        'ficha_encaminhamento',
        'termo_confidencialidade',
        'opcao_vale_transporte',
        'acordo_compensacao_horas',
        'termo_salario_familia',
        'declaracao_dependentes_ir',
        'medida_administrativa',
        'documento_demissao',
    ];

    /** Labels para exibição (e-mail, auditoria, etc.). */
    public static function labelTipoDocumento(string $tipo): string
    {
        $labels = [
            'contrato_legal' => 'Contrato (Documentos Legais)',
            'contrato_trabalho' => 'Contrato de Trabalho',
            'carta_oferta' => 'Carta Oferta',
            'termo_demissao' => 'Termo de Demissão',
            'ficha_encaminhamento' => 'Ficha de Encaminhamento',
            'termo_confidencialidade' => 'Termo de Confidencialidade',
            'opcao_vale_transporte' => 'Opção Vale Transporte',
            'acordo_compensacao_horas' => 'Acordo de Compensação de Horas',
            'termo_salario_familia' => 'Termo Salário Família',
            'declaracao_dependentes_ir' => 'Declaração Dependentes IR',
            'medida_administrativa' => 'Medida Administrativa',
            'documento_demissao' => 'Documento de Demissão (Aviso Prévio)',
        ];

        return $labels[$tipo] ?? $tipo;
    }

    /** @return BelongsTo<Cliente, $this> */
    public function empresa()
    {
        return $this->belongsTo(Cliente::class, 'empresa_id');
    }

    /** @return MorphTo<Model, $this> */
    public function documentable()
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Arquivo, $this> */
    public function arquivo()
    {
        return $this->belongsTo(Arquivo::class);
    }

    /**
     * PDF com marca d'água "ASSINADO DIGITALMENTE" (gerado ao concluir).
     *
     * @return BelongsTo<Arquivo, $this>
     */
    public function arquivoAssinado()
    {
        return $this->belongsTo(Arquivo::class, 'arquivo_assinado_id');
    }

    /** @return BelongsTo<User, $this> */
    public function solicitante()
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }

    /** @return HasMany<DocumentoAssinaturaSignatario, $this> */
    public function signatarios()
    {
        return $this->hasMany(DocumentoAssinaturaSignatario::class, 'documento_para_assinatura_id')->orderBy('ordem');
    }

    /** @return HasMany<DocumentoAssinaturaEvento, $this> */
    public function eventos()
    {
        return $this->hasMany(DocumentoAssinaturaEvento::class, 'documento_para_assinatura_id')->orderBy('created_at');
    }

    public function scopePorIdOuToken($query, $idOrToken)
    {
        if ($idOrToken === null || $idOrToken === '') {
            return $query->whereRaw('1 = 0');
        }
        if (is_numeric($idOrToken)) {
            return $query->where('id', (int) $idOrToken);
        }

        return $query->where('token', $idOrToken);
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function (self $model) {
            if (empty($model->token)) {
                $model->token = Str::random(32);
            }
        });
    }
}
