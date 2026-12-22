<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\CarteiraAssinatura
 *
 * @property int $id
 * @property int $empresa_id
 * @property int|null $arquivo_id
 * @property string $nome
 * @property string $tipo
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Arquivo> $Anexos
 * @property-read int|null $anexos_count
 * @property-read Arquivo|null $Arquivo
 * @property-read Cliente $Empresa
 *
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura query()
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura whereArquivoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura whereTipo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CarteiraAssinatura whereUpdatedAt($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class CarteiraAssinatura extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory, TenantTrait;

    protected static $logName = 'CarteiraAssinatura';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'empresa_id',
        'arquivo_id',
        'nome',
        'tipo',
        'padrao_treinamento_id',
        'ativo',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'arquivo_id' => 'int',
        'nome' => 'string',
        'tipo' => 'string',
        'padrao_treinamento_id' => 'int',
        'ativo' => 'boolean',
    ];

    const TIPO_GERENTE_OU_RH = 'Gerente/Rh';

    const TIPO_SESMT = 'Técnico de Segurança';

    const TIPOS = [
        self::TIPO_GERENTE_OU_RH,
        self::TIPO_SESMT,
    ];

    /** @return BelongsTo<Arquivo, $this> */
    public function Arquivo()
    {
        return $this->belongsTo(Arquivo::class);
    }

    /** @return BelongsTo<Cliente, $this> */
    public function Empresa()
    {
        return $this->belongsTo(Cliente::class, 'empresa_id');
    }

    /** @return BelongsTo<PadraoTreinamento, $this> */
    public function PadraoTreinamento()
    {
        return $this->belongsTo(PadraoTreinamento::class, 'padrao_treinamento_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexos()
    {
        return $this->belongsToMany(Arquivo::class, 'carteira_assinaturas_anexos', 'carteira_assinatura_id', 'arquivo_id');
    }

    public function AssinaturaSesmt()
    {
        $assinatura = $this->whereTipo(self::TIPO_SESMT)->first();
        //        $assinatura->
    }

    public function AssinaturaGerente()
    {
        return $this->whereTipo(self::TIPO_GERENTE_OU_RH)->with('Anexos')->first();
    }
}
