<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\NpsRespostaItem
 *
 * @property int $id
 * @property int $nps_resposta_id
 * @property int $nps_pergunta_id
 * @property int $nota
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read NpsPergunta $npsPergunta
 * @property-read NpsResposta $npsResposta
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsRespostaItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsRespostaItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsRespostaItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsRespostaItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsRespostaItem whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsRespostaItem whereNota($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsRespostaItem whereNpsPerguntaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsRespostaItem whereNpsRespostaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NpsRespostaItem whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class NpsRespostaItem extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'NpsRespostaItem';

    protected $table = 'nps_resposta_itens';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'nps_resposta_id',
        'nps_pergunta_id',
        'nota',
    ];

    protected $casts = [
        'nps_resposta_id' => 'integer',
        'nps_pergunta_id' => 'integer',
        'nota' => 'integer',
    ];

    /** @return BelongsTo<NpsResposta, $this> */
    public function npsResposta()
    {
        return $this->belongsTo(NpsResposta::class, 'nps_resposta_id');
    }

    /** @return BelongsTo<NpsPergunta, $this> */
    public function npsPergunta()
    {
        return $this->belongsTo(NpsPergunta::class, 'nps_pergunta_id');
    }
}
