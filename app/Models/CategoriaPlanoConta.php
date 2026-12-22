<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\CategoriaPlanoConta
 *
 * @property int $id
 * @property string $descricao
 * @property bool $ativo
 * @property int $empresa_id
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|CategoriaPlanoConta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CategoriaPlanoConta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CategoriaPlanoConta query()
 * @method static \Illuminate\Database\Eloquent\Builder|CategoriaPlanoConta whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CategoriaPlanoConta whereDescricao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CategoriaPlanoConta whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CategoriaPlanoConta whereId($value)
 *
 * @mixin \Eloquent
 */
class CategoriaPlanoConta extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions, TenantTrait;

    protected static $logFillable = true;

    protected static $logName = 'CategoriaPlanoConta';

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

    protected $table = 'categoria_plano_contas';

    protected $fillable = [
        'descricao',
        'ativo',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'descricao' => 'string',
        'ativo' => 'boolean',
    ];

    public $timestamps = false;
}
