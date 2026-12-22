<?php

namespace App\Models;

use App\Jobs\JobBoasVindasClinica;
use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\EmpresaExame
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $empresa_id
 * @property string $nome
 * @property array $dados
 * @property bool $ativo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $Empresa
 * @property-read User|null $Usuario
 *
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame query()
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame whereAtivo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame whereDados($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmpresaExame whereUserId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class EmpresaExame extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory, TenantTrait;

    protected static $logName = 'EmpresaExame';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    const TABELA = 'empresa_exames';

    protected $table = self::TABELA;

    protected $fillable = [
        'user_id',
        'empresa_id',
        'nome',
        'dados',
        'ativo',
    ];

    protected $casts = [
        'id' => 'int',
        'user_id' => 'int',
        'empresa_id' => 'int',
        'nome' => 'string',
        'dados' => 'array',
        'ativo' => 'boolean',
    ];

    /** @return HasOne<User, $this> */
    public function Empresa()
    {
        return $this->hasOne(User::class, 'id', 'empresa_id');
    }

    /** @return HasOne<User, $this> */
    public function Usuario()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    protected static function booted()
    {

        static::creating(function ($model) {
            $password = Str::random(8);
            $grupo = Papel::whereEmpresaId($model->empresa_id)->Clinica()->first();
            $user = User::create([
                'nome' => $model->nome,
                'login' => $model->dados['email'],
                'tipo' => User::CLINICA_EXAME,
                'password' => bcrypt($password),
                'grupo_id' => $grupo->id,
                'temp' => false,
                'empresa_id' => $model->empresa_id,
                'ativo' => $model->ativo,
            ]);

            $model->setAttribute('user_id', $user->id);

            $dadosEmail = [
                'nome' => $model->nome,
                'email' => $model->dados['email'],
                'senha' => $password,
                'empresa_id' => $model->empresa_id,
            ];
            //            JobBoasVindasClinica::dispatch($dadosEmail);
        });

    }
}
