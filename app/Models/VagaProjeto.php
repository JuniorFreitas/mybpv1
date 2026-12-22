<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\VagaProjeto
 *
 * @property int $id
 * @property int $empresa_id
 * @property int $projeto_id
 * @property int $vaga_aberta_id
 * @property int $qnt_total
 * @property int $qnt_preenchida
 * @property-read Collection<int, FeedbackCurriculo> $Feedbacks
 * @property-read int|null $feedbacks_count
 * @property-read Projeto|null $Projeto
 * @property-read VagasAbertas|null $VagaAberta
 * @property-read mixed $tem_vaga
 * @property-read Collection<int, PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|VagaProjeto newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|VagaProjeto newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|VagaProjeto query()
 * @method static \Illuminate\Database\Eloquent\Builder|VagaProjeto whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagaProjeto whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagaProjeto whereProjetoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagaProjeto whereQntPreenchida($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagaProjeto whereQntTotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VagaProjeto whereVagaAbertaId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class VagaProjeto extends Model
{
    use HasFactory, HasApiTokens, LogsActivity, HasActivitylogOptions, TenantTrait;

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'vaga_projetos';

    protected $fillable = [
        'projeto_id',
        'vaga_aberta_id',
        'qnt_total',
        'qnt_preenchida',
        'empresa_id',
    ];

    protected $casts = [
        'projeto_id' => 'int',
        'vaga_aberta_id' => 'int',
        'qnt_total' => 'int',
        'qnt_preenchida' => 'int',
        'empresa_id' => 'int',
    ];

    protected $appends = ['tem_vaga'];

    public function getTemVagaAttribute()
    {
        return $this->qnt_total >= $this->qnt_preenchida;
    }

    public $timestamps = false;

    /** @return HasOne<Projeto, $this> */
    public function Projeto()
    {
        return $this->hasOne(Projeto::class, 'id', 'projeto_id');
    }

    /** @return HasOne<VagasAbertas, $this> */
    public function VagaAberta()
    {
        return $this->hasOne(VagasAbertas::class, 'id', 'vaga_aberta_id');
    }

    /** @return HasMany<FeedbackCurriculo, $this> */
    public function Feedbacks()
    {
        return $this->hasMany(FeedbackCurriculo::class, 'vaga_projeto_id', 'id');
    }
}
