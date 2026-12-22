<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\CartaOferta
 *
 * @property int $id
 * @property string|null $token
 * @property int|null $empresa_id
 * @property int|null $curriculo_id
 * @property int|null $feedback_id
 * @property int|null $vagas_abertas_id
 * @property int|null $vaga_projeto_id
 * @property int|null $arquivo_id
 * @property string $status
 * @property string $local
 * @property array|null $logs
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read Arquivo|null $anexo
 * @property-read Curriculo|null $curriculo
 * @property-read Cliente|null $empresa
 * @property-read FeedbackCurriculo|null $feedback
 * @property-read mixed $log
 * @property-read mixed $ultima_atualizacao
 * @property-read VagasAbertas|null $vagaAberta
 * @property-read VagaProjeto|null $vagaProjeto
 *
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta query()
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereArquivoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereCurriculoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereLocal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereLogs($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereVagaProjetoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CartaOferta whereVagasAbertasId($value)
 *
 * @mixin \Eloquent
 */
class CartaOferta extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logFillable = true;

    protected static $logName = 'CartaOferta';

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

    protected $table = 'curriculo_carta_oferta';

    protected $fillable = [
        'token',
        'public_id',
        'empresa_id',
        'user_id',
        'curriculo_id',
        'feedback_id',
        'vagas_abertas_id',
        'vaga_projeto_id',
        'arquivo_id',
        'proposta_arquivo_id',
        'proposta_hash',
        'status',
        'local',
        'setor',
        'salario',
        'data_inicio',
        'acesso_codigo_hash',
        'acesso_codigo_expira_em',
        'acesso_codigo_usado_em',
        'logs',
    ];

    protected $casts = [
        'id' => 'int',
        'token' => 'string',
        'public_id' => 'string',
        'empresa_id' => 'int',
        'user_id' => 'int',
        'curriculo_id' => 'int',
        'feedback_id' => 'int',
        'vagas_abertas_id' => 'int',
        'vaga_projeto_id' => 'int',
        'arquivo_id' => 'int',
        'proposta_arquivo_id' => 'int',
        'proposta_hash' => 'string',
        'status' => 'string',
        'local' => 'string',
        'setor' => 'string',
        'salario' => 'string',
        'data_inicio' => 'date',
        'acesso_codigo_hash' => 'string',
        'acesso_codigo_expira_em' => 'datetime',
        'acesso_codigo_usado_em' => 'datetime',
        'logs' => 'json',
    ];

    protected $hidden = [
        'acesso_codigo_hash',
        'logs',
    ];

    protected $appends = [
        'ultima_atualizacao',
        'data_inicio_br',
    ];

    public function getUltimaAtualizacaoAttribute()
    {
        return (new DataHora($this->updated_at))->dataHoraCompleta();
    }

    public function getDataInicioBrAttribute()
    {
        if (! $this->data_inicio) {
            return null;
        }

        return (new DataHora($this->data_inicio))->dataCompleta();
    }

    const STATUS_PENDENTE_ANEXO = 'Pendente Anexo';

    const STATUS_AGUARDANDO_RH = 'Aguardando RH';

    const STATUS_ACEITO_RH = 'Aceito pelo RH';

    const STATUS_RECUSADO_RH = 'Recusado pelo RH';

    const STATUS_EXPIRADO = 'Expirado';

    const STATUS_RECUSADO_CANDIDATO = 'Recusado pelo candidato';

    const LOCAL_MYBP = 'MyBPIN';

    const LOCAL_SGI = 'SGI';

    const STATUS = [
        self::STATUS_PENDENTE_ANEXO,
        self::STATUS_AGUARDANDO_RH,
        self::STATUS_ACEITO_RH,
        self::STATUS_RECUSADO_RH,
        self::STATUS_RECUSADO_CANDIDATO,
        self::STATUS_EXPIRADO,
    ];

    public function getLogAttribute($value)
    {
        return json_decode($value, 1);
    }

    /** @return HasOne<Cliente, $this> */
    public function empresa()
    {
        return $this->hasOne(Cliente::class, 'id', 'empresa_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return HasOne<Curriculo, $this> */
    public function curriculo()
    {
        return $this->hasOne(Curriculo::class, 'id', 'curriculo_id');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasOne<VagasAbertas, $this> */
    public function vagaAberta()
    {
        return $this->hasOne(VagasAbertas::class, 'id', 'vagas_abertas_id');
    }

    /** @return HasOne<VagaProjeto, $this> */
    public function vagaProjeto()
    {
        return $this->hasOne(VagaProjeto::class, 'id', 'vaga_projeto_id');
    }

    /** @return HasOne<CartaOfertaAceite, $this> */
    public function aceite()
    {
        return $this->hasOne(CartaOfertaAceite::class, 'carta_oferta_id');
    }

    /** @return HasOne<Arquivo, $this> */
    public function anexo()
    {
        return $this->hasOne(Arquivo::class, 'id', 'arquivo_id');
    }

    public static function checklistArquivo($empresa_apelido): string
    {
        return rtrim((string) config('filesystems.aws_url'), '/').'/'.self::checklistStorageKey($empresa_apelido);
    }

    public static function checklistStorageKey(string $empresaApelido): string
    {
        $apelido = preg_replace('/[^a-zA-Z0-9_\-]/', '', $empresaApelido) ?: 'empresa';

        return "public/checklist_{$apelido}.pdf";
    }
}
