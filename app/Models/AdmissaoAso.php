<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Services\ControleExames\AsoPeriodicidadeService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\AdmissaoAso
 *
 * @property int $id
 * @property int $empresa_id
 * @property int|null $admissao_id
 * @property int|null $user_alterou_id
 * @property string $data_aso
 * @property string $data_vencimento
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Admissao|null $Admissao
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read mixed $data_vencimento_formatada
 *
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso query()
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso whereAdmissaoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso whereDataAso($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso whereDataVencimento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissaoAso whereUserAlterouId($value)
 *
 * @mixin \Eloquent
 */
class AdmissaoAso extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'admissao_aso';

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
        'empresa_id',
        'admissao_id',
        'user_alterou_id',
        'data_aso',
        'data_vencimento',
        'ativo',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'admissao_id' => 'int',
        'user_alterou_id' => 'int',
        'data_aso' => 'string',
        'data_vencimento' => 'string',
        'ativo' => 'boolean',
    ];

    protected $appends = [
        'data_vencimento_formatada',
    ];

    public function getDataVencimentoFormatadaAttribute($value)
    {
        return (new DataHora($this->data_vencimento))->dataCompleta();
    }

    // Acessor ->data_aso
    public function getDataAsoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_aso']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_aso
    public function setDataAsoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_aso'] = $data->dataInsert();
        }
    }

    /** @return HasOne<Admissao, $this> */
    public function Admissao()
    {
        return $this->hasOne(Admissao::class, 'id', 'admissao_id');
    }

    /**
     * Cria ou atualiza Admissao ASO
     *
     * @return void
     */
    public static function criarAtualizar($admissao_id, $empresa_id, $data_aso)
    {
        $ultimoAso = AdmissaoAso::withoutGlobalScopes()->whereAdmissaoId($admissao_id);
        $vencimento = app(AsoPeriodicidadeService::class)
            ->calcularDataVencimentoAdmissional($data_aso, (int) $empresa_id);

        $dados = [
            'admissao_id' => $admissao_id,
            'data_aso' => $data_aso,
            'data_vencimento' => (new DataHora($vencimento))->dataInsert(),
            'empresa_id' => $empresa_id,
            'ativo' => true,
        ];

        if ($ultimoAso->count() == 0) {
            $ultimoAso->create($dados);
        } else {
            $ultimoAso->update([
                'ativo' => false,
                'user_alterou_id' => auth()->id(),
            ]);

            $ultimoAso->create($dados);
        }
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->empresa_id = auth()->check() ? auth()->user()->empresa_id : $model->empresa_id;
            $model->data_vencimento = self::resolverDataVencimento($model);
        });

        static::updating(function ($model) {
            $model->empresa_id = auth()->check() ? auth()->user()->empresa_id : $model->empresa_id;
            $model->data_vencimento = self::resolverDataVencimento($model);
        });
    }

    private static function resolverDataVencimento(self $model): string
    {
        $dataBase = $model->attributes['data_aso'] ?? null;
        $empresaId = (int) ($model->empresa_id ?: 0);
        if (! $dataBase || ! $empresaId) {
            return (new DataHora)->dataInsert();
        }

        $vencimento = app(AsoPeriodicidadeService::class)
            ->calcularDataVencimentoAdmissional($dataBase, $empresaId);

        return (new DataHora($vencimento))->dataInsert();
    }
}
