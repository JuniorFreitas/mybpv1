<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\JsonResponse;
use MasterTag\DataHora;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Avaliacao
 *
 * @property int $id
 * @property int $avaliacao_tipo_id
 * @property int $empresa_id
 * @property string $titulo
 * @property string|null $data_inicio_prazo
 * @property string|null $data_fim_prazo
 * @property string $status
 * @property bool $ativo
 * @property-read AvaliacaoTipo $AvaliacaoTipo
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao query()
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereAvaliacaoTipoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereDataFimPrazo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereDataInicioPrazo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereTitulo($value)
 *
 * @property bool $auto_avaliacao
 * @property mixed|null $fluxo
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereAutoAvaliacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereFluxo($value)
 *
 * @property int $ano_avaliacao Ano da avaliação
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereAnoAvaliacao($value)
 *
 * @property bool $tipo_pj
 * @property-read Collection<int, AvaliacaoFeedback> $AvaliacaoFeedbacks
 * @property-read int|null $avaliacao_feedbacks_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Avaliacao whereTipoPj($value)
 *
 * @mixin \Eloquent
 */
class Avaliacao extends Model
{
    use TenantTrait, LogsActivity, HasActivitylogOptions;

    protected static bool $logFillable = true;

    protected static string $logName = 'avaliacoes';

    protected static bool $logOnlyDirty = true;

    protected static bool $submitEmptyLogs = false;

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->descricao = '';
    }

    protected $table = 'avaliacoes';

    protected $fillable = [
        'titulo',
        'ano_avaliacao',
        'avaliacao_tipo_id',
        'data_inicio_prazo',
        'data_fim_prazo',
        'empresa_id',
        'status',
        'ativo',
        'auto_avaliacao',
        'fluxo',
        'tipo_pj',
        'mostrar_notas_avaliador_final',
    ];

    protected $casts = [
        'id' => 'int',
        'avaliacao_tipo_id' => 'int',
        'titulo' => 'string',
        'ano_avaliacao' => 'int',
        'data_inicio_prazo' => 'string',
        'data_fim_prazo' => 'string',
        'empresa_id' => 'int',
        'status' => 'string',
        'ativo' => 'boolean',
        'auto_avaliacao' => 'boolean',
        'fluxo' => 'json',
        'tipo_pj' => 'boolean',
        'mostrar_notas_avaliador_final' => 'boolean',
    ];

    public $timestamps = false;

    const STATUS_AGUARDANDO_INICIO = 'Aguardando Inicio';

    const STATUS_ABERTA = 'Aberta';

    const STATUS_ENCERRADA = 'Encerrada';

    /** Filtro de listagem (não é status persistido). */
    const FILTRO_PRORROGADA = 'Prorrogada';

    /** Filtros de andamento dos feedbacks (origem Avaliador). */
    const FILTRO_JA_TEVE_AVALIACAO = 'ja_teve_avaliacao';

    const FILTRO_FALTA_AVALIAR = 'falta_avaliar';

    const LISTA_STATUS = [
        self::STATUS_AGUARDANDO_INICIO,
        self::STATUS_ABERTA,
        self::STATUS_ENCERRADA,
    ];

    const LISTA_STATUS_FILTRO = [
        self::STATUS_AGUARDANDO_INICIO,
        self::STATUS_ABERTA,
        self::STATUS_ENCERRADA,
        self::FILTRO_PRORROGADA,
    ];

    const LISTA_ANDAMENTO_FILTRO = [
        self::FILTRO_JA_TEVE_AVALIACAO => 'Já teve avaliação',
        self::FILTRO_FALTA_AVALIAR => 'Falta avaliar',
    ];

    /** @return BelongsTo<AvaliacaoTipo, $this> */
    public function AvaliacaoTipo()
    {
        return $this->belongsTo(AvaliacaoTipo::class, 'avaliacao_tipo_id', 'id');
    }

    /** @return HasMany<AvaliacaoFeedback, $this> */
    public function AvaliacaoFeedbacks()
    {
        return $this->hasMany(AvaliacaoFeedback::class, 'avaliacao_id', 'id');
    }

    /** @return HasMany<AvaliacaoProrrogacao, $this> */
    public function Prorrogacoes()
    {
        return $this->hasMany(AvaliacaoProrrogacao::class, 'avaliacao_id', 'id')->orderByDesc('id');
    }

    /** @return HasOne<AvaliacaoProrrogacao, $this> */
    public function UltimaProrrogacao()
    {
        return $this->hasOne(AvaliacaoProrrogacao::class, 'avaliacao_id', 'id')->latestOfMany();
    }

    /**
     * Data fim exibida na listagem/exportação: prioriza a última prorrogação.
     */
    public function dataFimExibida(): ?string
    {
        $ultima = $this->relationLoaded('UltimaProrrogacao')
            ? $this->UltimaProrrogacao
            : $this->UltimaProrrogacao()->first();

        if ($ultima && ! empty($ultima->data_fim_prazo_nova_br)) {
            return $ultima->data_fim_prazo_nova_br;
        }

        return $this->data_fim_prazo ?: null;
    }

    // Acessor ->data_inicio
    public function getDataInicioPrazoAttribute($value)
    {
        if ($value) {
            return (new DataHora($this->attributes['data_inicio_prazo']))->dataCompleta();
        }
    }

    // Modificador ->data_inicio
    public function setDataInicioPrazoAttribute($value)
    {
        if ($value) {
            $this->attributes['data_inicio_prazo'] = (new DataHora($value.' 00:00:00'))->dataHoraInsert();
        }
    }

    // Acessor ->data_fim
    public function getDataFimPrazoAttribute($value)
    {
        if ($value) {
            return (new DataHora($this->attributes['data_fim_prazo']))->dataCompleta();
        }
    }

    // Modificador ->data_fim
    public function setDataFimPrazoAttribute($value)
    {
        if ($value) {
            $this->attributes['data_fim_prazo'] = (new DataHora($value.' 23:59:59'))->dataHoraInsert();
        }
    }

    /**
     * @return Repository|JsonResponse|mixed|string
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function listaTodasAvaliacoesAgrupadaAno($empresaId)
    {
        $empresaId = $this->getEmpresaId($empresaId);
        $cache_key = "lista_av_grp_ano_{$empresaId}";

        //        cache()->forget($cache_key);

        if (! $empresaId) {
            return response()->json(['msg' => 'Empresa não informada'], 400);
        }

        if (is_null(cache()->get($cache_key))) {
            $todasAvaliacoesAgrupadaAno = Avaliacao::select([
                'id',
                'avaliacao_tipo_id',
                'empresa_id',
                'titulo',
                'ano_avaliacao',
                'data_inicio_prazo',
                'data_fim_prazo',
                'status',
                'ativo',
                'auto_avaliacao',
                'tipo_pj',
            ])->with('AvaliacaoTipo')
                ->get()
                ->groupBy('ano_avaliacao');

            cache()->put($cache_key,
                collect($todasAvaliacoesAgrupadaAno
                ), now()->addDays(7));
        }

        return cache()->get($cache_key);

    }

    private function getEmpresaId($empresaId): ?int
    {
        return ! auth()->check() ? $empresaId : auth()->user()->empresa_id;
    }

    public static function fluxoAvaliacao($avaliacao_id)
    {
        $avaliacao = (new self)::select(['id', 'auto_avaliacao', 'fluxo'])->where('id', $avaliacao_id)->firstOrFail();

        return collect($avaliacao->fluxo)->map(function ($item) {
            $avaliador_tipo = $item['principal'] ? ' (Avaliador Final)' : '';

            return [
                'id' => $item['id'],
                'label' => $item['label'].$avaliador_tipo,
                'principal' => $item['principal'],
            ];
        })->when($avaliacao->auto_avaliacao, function ($collection) {
            return $collection->prepend(['id' => 0, 'label' => 'Auto Avaliação', 'principal' => false]);
        });

    }

    /**
     * @throws \Exception
     */
    public function forgetsCache($empresaId): void
    {
        $cache_key = "lista_av_grp_ano_{$empresaId}";
        cache()->forget($cache_key);
        $this->listaTodasAvaliacoesAgrupadaAno($empresaId);
    }

    protected static function booted(): void
    {
        static::created(function ($model) {
            (new self)->forgetsCache($model->empresa_id);
        });

        static::updated(function ($model) {
            (new self)->forgetsCache($model->empresa_id);
        });
    }
}
