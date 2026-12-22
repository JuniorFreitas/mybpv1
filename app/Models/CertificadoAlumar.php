<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\CertificadoAlumar
 *
 * @property int $id
 * @property int|null $feedback_id
 * @property int $cliente_id
 * @property bool $nacional
 * @property int|null $empresa_treinamento_trinta_tres_id
 * @property int|null $empresa_treinamento_trinta_cinco_id
 * @property int|null $instrutor_trinta_tres_id
 * @property int|null $instrutor_trinta_cinco_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Cliente|null $Cliente
 * @property-read EmpresaTreinamento|null $EmpresaTreinamentoTrintaCinco
 * @property-read EmpresaTreinamento|null $EmpresaTreinamentoTrintaTres
 * @property-read EmpresaTreinamento|null $EmpresaTrintaCinco
 * @property-read EmpresaTreinamento|null $EmpresaTrintaTres
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read Instrutor|null $InstrutorTrintaCinco
 * @property-read Instrutor|null $InstrutorTrintaTres
 * @property-read Treinamento|null $Treinamento
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar query()
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereClienteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereEmpresaTreinamentoTrintaCincoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereEmpresaTreinamentoTrintaTresId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereInstrutorTrintaCincoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereInstrutorTrintaTresId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereNacional($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CertificadoAlumar whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class CertificadoAlumar extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;

    protected static $logName = 'certificado_alumar';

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

    protected $table = 'certificado_alumar';

    protected $fillable = [
        'id',
        'feedback_id',
        'cliente_id',
        'nacional',
        'empresa_treinamento_trinta_tres_id',
        'empresa_treinamento_trinta_cinco_id',
        'instrutor_trinta_tres_id',
        'instrutor_trinta_cinco_id',
    ];

    protected $casts = [
        'id' => 'int',
        'feedback_id' => 'int',
        'cliente_id' => 'int',
        'nacional' => 'boolean',
        'empresa_treinamento_trinta_tres_id' => 'int',
        'empresa_treinamento_trinta_cinco_id' => 'int',
        'instrutor_trinta_tres_id' => 'int',
        'instrutor_trinta_cinco_id' => 'int',
    ];

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasOne<Treinamento, $this> */
    public function Treinamento()
    {
        return $this->hasOne(Treinamento::class, 'feedback_id', 'feedback_id');
    }

    /** @return HasOne<EmpresaTreinamento, $this> */
    public function EmpresaTreinamentoTrintaTres()
    {
        return $this->hasOne(EmpresaTreinamento::class, 'id', 'empresa_treinamento_trinta_tres_id');
    }

    /** @return HasOne<EmpresaTreinamento, $this> */
    public function EmpresaTreinamentoTrintaCinco()
    {
        return $this->hasOne(EmpresaTreinamento::class, 'id', 'empresa_treinamento_trinta_cinco_id');
    }

    /** @return HasOne<Cliente, $this> */
    public function Cliente()
    {
        return $this->hasOne(Cliente::class, 'id', 'cliente_id');
    }

    /** @return HasOne<Instrutor, $this> */
    public function InstrutorTrintaTres()
    {
        return $this->hasOne(Instrutor::class, 'id', 'instrutor_trinta_tres_id');
    }

    /** @return HasOne<Instrutor, $this> */
    public function InstrutorTrintaCinco()
    {
        return $this->hasOne(Instrutor::class, 'id', 'instrutor_trinta_cinco_id');
    }

    /** @return HasOne<EmpresaTreinamento, $this> */
    public function EmpresaTrintaTres()
    {
        return $this->hasOne(EmpresaTreinamento::class, 'id', 'empresa_treinamento_trinta_tres_id');
    }

    /** @return HasOne<EmpresaTreinamento, $this> */
    public function EmpresaTrintaCinco()
    {
        return $this->hasOne(EmpresaTreinamento::class, 'id', 'empresa_treinamento_trinta_cinco_id');
    }
}
