<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\NpsResposta
 *
 * @property int $id
 * @property int $user_id
 * @property int $empresa_id
 * @property int|null $nps_ciclo_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, NpsRespostaItem> $itens
 * @property-read NpsCiclo|null $npsCiclo
 * @property-read User $User
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read int|null $itens_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsResposta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsResposta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsResposta query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsResposta whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsResposta whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsResposta whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsResposta whereNpsCicloId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsResposta whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsResposta whereUserId($value)
 *
 * @mixin \Eloquent
 */
class NpsResposta extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'NpsResposta';

    protected $table = 'nps_respostas';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'user_id',
        'empresa_id',
        'nps_ciclo_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'empresa_id' => 'integer',
        'nps_ciclo_id' => 'integer',
    ];

    /** @return BelongsTo<User, $this> */
    public function User()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<NpsCiclo, $this> */
    public function npsCiclo()
    {
        return $this->belongsTo(NpsCiclo::class, 'nps_ciclo_id');
    }

    /** @return HasMany<NpsRespostaItem, $this> */
    public function itens()
    {
        return $this->hasMany(NpsRespostaItem::class, 'nps_resposta_id');
    }
}
