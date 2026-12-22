<?php

namespace App\Models;

use App\Events\WeeklyReport\LogWeeklyEvent;
use App\Models\Concerns\HasActivitylogOptions;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\LogWeekly
 *
 * @property int $id
 * @property int $quadro_id
 * @property int|null $tarefa_id
 * @property int $user_id
 * @property string $descricao
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Quadro|null $Quadro
 * @property-read User|null $Usuario
 *
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly query()
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly whereDescricao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly whereQuadroId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly whereTarefaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LogWeekly whereUserId($value)
 *
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
class LogWeekly extends Model
{
    use LogsActivity, HasActivitylogOptions, HasFactory;

    protected static $logName = 'LogWeekly';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $table = 'log_weekly';

    protected $fillable = [
        'quadro_id',
        'tarefa_id',
        'user_id',
        'descricao',
    ];

    protected $casts = [
        'id' => 'int',
        'quadro_id' => 'int',
        'tarefa_id' => 'int',
        'user_id' => 'int',
        'descricao' => 'string',
        'created_at' => 'datetime:d/m/Y à\s H:i:s',
        'updated_at' => 'datetime:d/m/Y à\s H:i:s',
    ];

    protected $with = [];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->user_id = auth()->user()->id;
        });

        static::created(function ($model) {
            Event::dispatch(new LogWeeklyEvent($model));
        });
    }

    /** @return HasOne<Quadro, $this> */
    public function Quadro()
    {
        return $this->hasOne(Quadro::class, 'id', 'quadro_id');
    }

    /** @return HasOne<User, $this> */
    public function Usuario()
    {
        return $this->hasOne(User::class, 'id', 'user_id')->select(['users.id', 'users.nome']);
    }
}
