<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\FeedbackPreadmissao
 *
 * @property int $id
 * @property int $feedback_id
 * @property int $user_finalizou_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read FeedbackCurriculo $Feedback
 * @property-read User $UserFinalizou
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackPreadmissao newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackPreadmissao newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackPreadmissao query()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackPreadmissao whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackPreadmissao whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackPreadmissao whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackPreadmissao whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackPreadmissao whereUserFinalizouId($value)
 *
 * @mixin \Eloquent
 */
class FeedbackPreadmissao extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'feedback_preadmissao';

    protected static $logOnlyDirty = true;

    protected static $submitEmptyLogs = false;

    protected $table = 'feedback_preadmissao';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'feedback_id',
        'user_finalizou_id',
    ];

    protected $casts = [
        'id' => 'int',
        'feedback_id' => 'int',
        'user_finalizou_id' => 'int',
    ];

    /** @return BelongsTo<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->belongsTo(FeedbackCurriculo::class, 'feedback_id');
    }

    /** @return BelongsTo<User, $this> */
    public function UserFinalizou()
    {
        return $this->belongsTo(User::class, 'user_finalizou_id');
    }
}
