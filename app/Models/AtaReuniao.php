<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\AtaReuniao
 *
 * @property int $id
 * @property int $quem_cadastrou Usuario da sessão
 * @property string $local
 * @property string $data_inicio
 * @property string $data_fim
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $empresa_id
 * @property int|null $area_etiqueta_id
 * @property int|null $centro_custo_id
 * @property-read Collection<int, AtaReuniaoAcao> $Acoes
 * @property-read int|null $acoes_count
 * @property-read AreaEtiqueta|null $Area
 * @property-read Collection<int, AtaReuniaoAssunto> $Assuntos
 * @property-read int|null $assuntos_count
 * @property-read CentroCusto|null $CentroCusto
 * @property-read Collection<int, AtaReuniaoParticipante> $Participantes
 * @property-read int|null $participantes_count
 * @property-read User|null $QuemCadastrou
 * @property-read Collection<int, AtaReuniaoTipo> $Tipos
 * @property-read int|null $tipos_count
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao query()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao vinculados()
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereAreaEtiquetaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereCentroCustoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereDataFim($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereDataInicio($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereLocal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereQuemCadastrou($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AtaReuniao whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class AtaReuniao extends Model
{
    use LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logFillable = true;

    protected static $logName = 'atareuniao';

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
        'id',
        'quem_cadastrou',
        'local',
        'data_inicio',
        'data_fim',
        'empresa_id',
        'area_etiqueta_id',
        'centro_custo_id',
    ];

    protected $casts = [
        'quem_cadastrou' => 'int',
        'local' => 'string',
        'data_inicio' => 'string',
        'data_fim' => 'string',
        'empresa_id' => 'int',
        'area_etiqueta_id' => 'int',
        'centro_custo_id' => 'int',
    ];

    /**
     * Scope a query para mostrar apenas cihs vinculados ao user autenticado.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeVinculados($query)
    {
        return $query->where('quem_cadastrou', auth()->user()->id);
    }

    // Acessor ->data_inicio
    public function getDataInicioAttribute($value)
    {
        $data = new DataHora($this->attributes['data_inicio']);

        return $data->dataCompleta().' às '.$data->hora().':'.$data->minuto();
    }

    // Acessor ->data_fim
    public function getDataFimAttribute($value)
    {
        $data = new DataHora($this->attributes['data_fim']);

        return $data->dataCompleta().' às '.$data->hora().':'.$data->minuto();
    }

    //    //Modificador ->data_inicio
    //    public function setDataInicioAttribute($value)
    //    {
    //        if ($value) {
    //            $this->attributes['data_inicio'] = (new DataHora())->dataHoraInsert();
    //        }
    //    }
    //
    //    //Modificador ->data_fim
    //    public function setDataFimAttribute($value)
    //    {
    //        if ($value) {
    //            $this->attributes['data_fim'] = (new DataHora())->dataHoraInsert();
    //        }
    //    }

    /** @return HasOne<User, $this> */
    public function QuemCadastrou()
    {
        return $this->hasOne(User::class, 'id', 'quem_cadastrou');
    }

    /** @return HasMany<AtaReuniaoAssunto, $this> */
    public function Assuntos()
    {
        return $this->hasMany(AtaReuniaoAssunto::class, 'ata_reuniao_id', 'id');
    }

    /** @return HasMany<AtaReuniaoTipo, $this> */
    public function Tipos()
    {
        return $this->hasMany(AtaReuniaoTipo::class, 'ata_reuniao_id', 'id');
    }

    /** @return HasMany<AtaReuniaoAcao, $this> */
    public function Acoes()
    {
        return $this->hasMany(AtaReuniaoAcao::class, 'ata_reuniao_id', 'id');
    }

    /** @return HasMany<AtaReuniaoParticipante, $this> */
    public function Participantes()
    {
        return $this->hasMany(AtaReuniaoParticipante::class, 'ata_reuniao_id', 'id');
    }

    /** @return HasOne<AreaEtiqueta, $this> */
    public function Area()
    {
        return $this->hasOne(AreaEtiqueta::class, 'id', 'area_etiqueta_id');
    }

    /** @return HasOne<CentroCusto, $this> */
    public function CentroCusto()
    {
        return $this->hasOne(CentroCusto::class, 'id', 'centro_custo_id');
    }

    /** E2-17: busca por texto no que a tela mostra — local, assuntos e nome dos participantes. */
    public function scopeBuscaTexto(Builder $query, string $termo): Builder
    {
        $like = '%'.$termo.'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('local', 'like', $like)
                ->orWhereHas('Assuntos', fn (Builder $assunto) => $assunto->where('assunto', 'like', $like))
                ->orWhereHas('Participantes', fn (Builder $participante) => $participante->where('nome', 'like', $like));
        });
    }
}
