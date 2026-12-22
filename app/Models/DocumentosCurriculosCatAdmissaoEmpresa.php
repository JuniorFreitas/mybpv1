<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\DocumentosCurriculosCatAdmissaoEmpresa
 *
 * @property int $id
 * @property int $empresa_id
 * @property int|null $categoria_id
 * @property string $label
 * @property string|null $metodo
 * @property string|null $descricao
 * @property string $tipo
 * @property string|null $url_arquivo
 * @property mixed|null $configuracoes
 * @property int $ordem
 * @property bool $ativo
 *
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa query()
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereCategoriaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereConfiguracoes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereDescricao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereLabel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereMetodo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereOrdem($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereTipo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DocumentosCurriculosCatAdmissaoEmpresa whereUrlArquivo($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class DocumentosCurriculosCatAdmissaoEmpresa extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'DocumentosCurriculosCatAdmissaoEmpresa';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'documentos_curriculos_cat_adm_empresa';

    public $timestamps = false;

    protected $fillable = [
        'empresa_id',
        'label',
        'ativo',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'label' => 'string',
        'ativo' => 'boolean',
    ];

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentosCurriculosAdmissaoEmpresa::class, 'categoria_id');
    }
}
