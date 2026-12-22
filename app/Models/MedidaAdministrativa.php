<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Support\RuntimePublicId;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\MedidaAdministrativa
 *
 * @property int $id
 * @property int $feedback_id
 * @property int $user_id
 * @property string|null $solicitante
 * @property string $tipo
 * @property string|null $definicao
 * @property string|null $motivo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $causa
 * @property string $data_solicitacao
 * @property string|null $data_retorno
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read User|null $Usuario
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read mixed $tipo_medida
 *
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa query()
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereCausa($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereDataRetorno($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereDataSolicitacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereDefinicao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereMotivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereSolicitante($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereTipo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedidaAdministrativa whereUserId($value)
 *
 * @property int|null $quem_deletou_id
 * @property Carbon|null $deleted_at
 * @property-read User|null $QuemDeletou
 * @property-read DocumentoParaAssinatura|null $documentoParaAssinatura
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MedidaAdministrativa onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MedidaAdministrativa whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MedidaAdministrativa whereQuemDeletouId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MedidaAdministrativa withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MedidaAdministrativa withoutTrashed()
 *
 * @mixin \Eloquent
 */
class MedidaAdministrativa extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions, SoftDeletes;

    protected static $logFillable = true;

    protected static $logName = 'MedidaAdministrativa';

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

    protected $fillable = [
        'feedback_id',
        'user_id',
        'solicitante',
        'tipo',
        'definicao',
        'motivo',
        'causa',
        'data_solicitacao',
        'data_retorno',
        'quem_deletou_id',
    ];

    protected $casts = [
        'feedback_id' => 'int',
        'user_id' => 'int',
        'solicitante' => 'string',
        'tipo' => 'string',
        'definicao' => 'string',
        'motivo' => 'string',
        'causa' => 'string',
        'data_solicitacao' => 'string',
        'data_retorno' => 'string',
        'quem_deletou_id' => 'int',
        'created_at' => 'date:d/m/Y',
    ];

    protected $appends = ['public_id'];

    public function getPublicIdAttribute(): ?string
    {
        $id = (int) ($this->attributes['id'] ?? 0);
        if ($id <= 0) {
            return null;
        }

        return RuntimePublicId::encode($id);
    }

    const TIPOS = [
        'Re-orientação',
        'Advertência Verbal',
        'Advertência Escrita',
        'Suspensão de 1 dia',
        'Suspensão de 2 ou 3 dias',
        'Suspensão acima de 3 dias',
        'Desligamento',
    ];

    const CAUSAS = [
        'Comportamentos Contrários aos Valores',
        'Inadequação no desempenho das funções',
        'Desrespeito às normas de SSMA',
        'Descumprimento dos procedimentos internos',
        'Insubordinação',
        'Desidia',
        'Sob efeito ou uso de drogas',
        'Negociação administrativa e comercial sem consentimento',
        'Violação de segredos estratégicos',
        'Abandono de emprego',
        'Abandono do local de serviço',
        'Aceitação de vantagens oferecidas por terceiros',
        'Outros comportamentos contrários ao contrato',
    ];

    const DEFINICAO = [
        'DESIDIA',
        'INSUBORDINAÇÃO',
        'MAU PROCEDIMENTO',
    ];

    public function getTipoMedidaAttribute($value)
    {
        switch ($this->attributes['tipo']) {
            case 'Re-orientação':
                return 'orientado';
            case 'Advertência Verbal':
            case 'Advertência Escrita':
                return 'advertido';
            default:
                return 'suspenso';
        }
    }

    public function getDataSolicitacaoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_solicitacao']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_fim
    public function setDataSolicitacaoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_solicitacao'] = $data->dataInsert();
        }
    }

    public function getDataRetornoAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['data_retorno']);

            return $data->dataCompleta();
        }

        return null;
    }

    // Modificador ->data_fim
    public function setDataRetornoAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['data_retorno'] = $data->dataInsert();
        }
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasOne<User, $this> */
    public function Usuario()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'medida_evidencia', 'medida_id', 'arquivo_id');
    }

    /** @return HasOne<User, $this> */
    public function QuemDeletou()
    {
        return $this->hasOne(User::class, 'id', 'quem_deletou_id');
    }

    /**
     * Documento para assinatura digital vinculado a esta medida (carta advertência, etc.).
     *
     * @return MorphOne<DocumentoParaAssinatura, $this>
     */
    public function documentoParaAssinatura()
    {
        return $this->morphOne(DocumentoParaAssinatura::class, 'documentable');
    }
}
