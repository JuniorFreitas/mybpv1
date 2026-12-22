<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\ItensCloud
 *
 * @property int $id
 * @property int $cloud_id
 * @property int|null $arquivo_id
 * @property string $label
 * @property string $tipo
 * @property int|null $pertence
 * @property int $quem_criou
 * @property bool $aprovado
 * @property int|null $quem_aprovou
 * @property Carbon|null $data_aprovacao
 * @property bool $revisado
 * @property int|null $quem_revisou
 * @property Carbon|null $data_revisao
 * @property int|null $quem_editou
 * @property int|null $quem_excluiu
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property bool $movido
 * @property int|null $quem_moveu
 * @property Carbon|null $data_movido
 * @property int|null $pertence_anterior
 * @property-read User|null $Aprovou
 * @property-read Arquivo|null $Arquivo
 * @property-read Cloud|null $Cloud
 * @property-read User|null $Criou
 * @property-read User|null $Editou
 * @property-read User|null $Excluiu
 * @property-read Collection<int, ItensCloud> $Itens
 * @property-read int|null $itens_count
 * @property-read User|null $Moveu
 * @property-read Collection<int, GrupoCloud> $Permissoes
 * @property-read int|null $permissoes_count
 * @property-read ItensCloud|null $Pertence
 * @property-read ItensCloud|null $PertenceAntes
 * @property-read User|null $Revisou
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read mixed $tem_permissao
 *
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud query()
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereAprovado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereArquivoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereCloudId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereDataAprovacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereDataMovido($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereDataRevisao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereLabel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereMovido($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud wherePertence($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud wherePertenceAnterior($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereQuemAprovou($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereQuemCriou($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereQuemEditou($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereQuemExcluiu($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereQuemMoveu($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereQuemRevisou($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereRevisado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereTipo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|ItensCloud withoutTrashed()
 *
 * @mixin \Eloquent
 */
class ItensCloud extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'itens_cloud';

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

    protected $table = 'itens_cloud';

    protected $fillable = [
        'cloud_id',
        'arquivo_id',
        'label',
        'tipo',
        'pertence',
        'quem_criou',
        'aprovado',
        'quem_aprovou',
        'data_aprovacao',
        'revisado',
        'quem_revisou',
        'data_revisao',
        'quem_editou',
        'quem_excluiu',
        'movido',
        'quem_moveu',
        'data_movido',
        'pertence_anterior',
    ];

    protected $casts = [
        'id' => 'int',
        'cloud_id' => 'int',
        'arquivo_id' => 'int',
        'label' => 'string',
        'tipo' => 'string',
        'pertence' => 'int', // pertence a qual pasta
        'quem_criou' => 'int',
        'aprovado' => 'boolean',
        'quem_aprovou' => 'int',
        'data_aprovacao' => 'date:d/m/Y \\à\\s H:m\\h',
        'revisado' => 'boolean',
        'quem_revisou' => 'int',
        'data_revisao' => 'date:d/m/Y \\à\\s H:m\\h',
        'quem_editou' => 'int',
        'quem_excluiu' => 'int',
        'created_at' => 'date:d/m/Y \\à\\s H:m\\h',
        'updated_at' => 'date:d/m/Y \\à\\s H:m\\h',
        'movido' => 'boolean',
        'quem_moveu' => 'int',
        'data_movido' => 'date:d/m/Y \\à\\s H:m\\h',
        'pertence_anterior' => 'int',
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    //    //Acessor ->created
    //    public function getCreatedAtAttribute($value)
    //    {
    //        $data = new DataHora($this->attributes['created_at']);
    //        return $data->dataCompleta() . ' ' . $data->hora() . ':' . $data->minuto() . 'h';
    //    }
    //
    //    //Acessor ->updated
    //    public function getUpdatedAtAttribute($value)
    //    {
    //        $data = new DataHora($this->attributes['updated_at']);
    //        return $data->dataCompleta() . ' ' . $data->hora() . ':' . $data->minuto() . 'h';
    //    }

    /** @return HasOne<Cloud, $this> */
    public function Cloud()
    {
        return $this->hasOne(Cloud::class, 'id', 'cloud_id');
    }

    /** @return HasMany<ItensCloud, $this> */
    public function Itens()
    {
        return $this->hasMany(ItensCloud::class, 'pertence', 'id');
    }

    /** @return HasOne<ItensCloud, $this> */
    public function Pertence()
    {
        return $this->hasOne(ItensCloud::class, 'id', 'pertence');
    }

    /** @return HasOne<ItensCloud, $this> */
    public function PertenceAntes()
    {
        return $this->hasOne(ItensCloud::class, 'id', 'pertence_anterior');
    }

    /** @return HasOne<User, $this> */
    public function Criou()
    {
        return $this->hasOne(User::class, 'id', 'quem_criou');
    }

    /** @return HasOne<User, $this> */
    public function Editou()
    {
        return $this->hasOne(User::class, 'id', 'quem_editou');
    }

    /** @return HasOne<User, $this> */
    public function Aprovou()
    {
        return $this->hasOne(User::class, 'id', 'quem_aprovou');
    }

    /** @return HasOne<User, $this> */
    public function Revisou()
    {
        return $this->hasOne(User::class, 'id', 'quem_revisou');
    }

    /** @return HasOne<User, $this> */
    public function Moveu()
    {
        return $this->hasOne(User::class, 'id', 'quem_moveu');
    }

    /** @return HasOne<User, $this> */
    public function Excluiu()
    {
        return $this->hasOne(User::class, 'id', 'quem_excluiu');
    }

    /** @return BelongsToMany<GrupoCloud, $this> */
    public function Permissoes()
    {
        return $this->belongsToMany(GrupoCloud::class, 'permissoes_itens_clouds', 'item_id', 'grupo_cloud_id');
    }

    public function getTemPermissaoAttribute()
    {
        return $this->Permissoes()->whereIn('grupo_cloud_id', [auth()->user()->GrupoCloud->id])->count() > 0 ? true : false;
    }

    /**
     * Garante que o grupo Administradores da empresa do Cloud tenha permissão neste item.
     */
    public function garantirPermissaoAdministradores(): void
    {
        $empresaId = $this->relationLoaded('Cloud')
            ? $this->Cloud?->empresa_id
            : ($this->Cloud()->value('empresa_id') ?? auth()->user()?->empresa_id);

        if (! $empresaId) {
            $empresaId = auth()->user()?->empresa_id;
        }

        $grupoAdminId = GrupoCloud::idAdministradores($empresaId);
        if (! $grupoAdminId) {
            return;
        }

        $this->Permissoes()->syncWithoutDetaching([$grupoAdminId]);
    }

    /**
     * Monta a lista de permissões sempre incluindo o grupo Administradores.
     *
     * @param  iterable<int|string>  $grupoIds
     * @return array<int>
     */
    public static function permissoesComAdministradores(iterable $grupoIds = [], ?int $empresaId = null): array
    {
        $empresaId = $empresaId ?? auth()->user()?->empresa_id;
        $adminId = GrupoCloud::idAdministradores($empresaId);

        $ids = collect($grupoIds)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($adminId) {
            $ids->prepend($adminId);
        }

        return $ids->unique()->values()->all();
    }

    /** @return HasOne<Arquivo, $this> */
    public function Arquivo()
    {
        return $this->hasOne(Arquivo::class, 'id', 'arquivo_id');
    }

    public function recursivo($permissoes)
    {
        $listaItens = $this->wherePertence($this->id)->select('id', 'pertence')->get();

        foreach ($listaItens as $outroItem) {
            $outroItem->Permissoes()->sync($permissoes);
            $outroItem->recursivo($permissoes);
        }

    }

    public function deleteRecursivo()
    {
        ItensCloud::wherePertence($this->id)->get()
            ->each(function (ItensCloud $item) {
                $item->update(['quem_excluiu' => auth()->id()]);
                $item->delete();
                $item->deleteRecursivo();
            });
    }
}
