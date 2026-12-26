<?php

namespace App\Models;

use App\Classes\ZapNotificacao;
use App\Domain\Whatsapp\Enums\TipoMensagemWhatsapp;
use App\Domain\Whatsapp\Services\WhatsappCurriculoTelefoneResolver;
use App\Domain\Whatsapp\Services\WhatsappMessageFactory;
use App\Domain\Whatsapp\Services\WhatsappNotificationGateService;
use App\Jobs\Entrevista\JobEnvioDocumento;
use App\Jobs\Entrevista\ResultadoIntegrado\JobEncaminhamentoExame;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;
use App\Models\Concerns\HasActivitylogOptions;

/**
 * App\Models\ResultadoIntegrado
 *
 * @property int $id
 * @property int|null $feedback_id
 * @property bool $documentos_entregue
 * @property string|null $documentos_entregue_data
 * @property bool $encaminhado_exame
 * @property string|null $encaminhado_exame_data
 * @property int|null $pcmso_id
 * @property int|null $empresa_exame_id
 * @property bool $encaminhado_treinamento
 * @property string|null $encaminhado_treinamento_data
 * @property bool|null $excessao
 * @property string|null $autorizado_por
 * @property int $usuario_id
 * @property string $responsavel_envio
 * @property string|null $obs
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int|null $formulario_id
 * @property-read \App\Models\Admissao|null $Admissao
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Arquivo> $Anexo
 * @property-read int|null $anexo_count
 * @property-read \App\Models\CertificadoAlumar|null $Certificado
 * @property-read \App\Models\Curriculo|null $Curriculo
 * @property-read \App\Models\FeedbackCurriculo|null $Feedback
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Arquivo> $FotoTres
 * @property-read int|null $foto_tres_count
 * @property-read \App\Models\Pcmso|null $Pcmso
 * @property-read \App\Models\Treinamento|null $Treinamento
 * @property-read \App\Models\User|null $Usuario
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\ParecerRh|null $parecerRh
 * @property-read \App\Models\ParecerRota|null $parecerRota
 * @property-read \App\Models\ParecerEntrevistaTecnica|null $parecerTecnica
 * @property-read \App\Models\ParecerTestePratico|null $parecerTeste
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado query()
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereAutorizadoPor($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereDocumentosEntregue($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereDocumentosEntregueData($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereEmpresaExameId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereEncaminhadoExame($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereEncaminhadoExameData($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereEncaminhadoTreinamento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereEncaminhadoTreinamentoData($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereExcessao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereFormularioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereObs($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado wherePcmsoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereResponsavelEnvio($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ResultadoIntegrado whereUsuarioId($value)
 * @mixin \Eloquent
 */
class ResultadoIntegrado extends Model
{
    use HasFactory, LogsActivity, HasActivitylogOptions;

    protected static $logFillable = true;
    protected static $logName = 'resultado_integrado';
    protected static $logOnlyDirty = true;
    protected static $submitEmptyLogs = false;

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = "";
    }

    protected $fillable = [
        'feedback_id',
        'formulario_id',
        'curriculo_id',
        "documentos_entregue",
        "documentos_entregue_data",
        "encaminhado_exame",
        "encaminhado_exame_data",
        "pcmso_id",
        "empresa_exame_id",
        "centro_custo_id",
        "filial",
        "centro_custo_filial_id",
        "encaminhado_treinamento",
        "encaminhado_treinamento_data",
        "excessao",
        "autorizado_por",
        "usuario_id",
        "responsavel_envio",
        "obs",
    ];

    protected $casts = [
        'id' => 'int',
        'feedback_id' => 'int',
        'formulario_id' => 'int',
        'curriculo_id' => 'int',
        "documentos_entregue" => 'boolean',
        "documentos_entregue_data" => 'string',
        "encaminhado_exame" => 'boolean',
        "encaminhado_exame_data" => 'string',
        "pcmso_id" => 'int',
        "empresa_exame_id" => 'int',
        "centro_custo_id" => 'int',
        "filial" => 'boolean',
        "centro_custo_filial_id" => 'int',
        "encaminhado_treinamento" => 'boolean',
        "encaminhado_treinamento_data" => 'string',
        "excessao" => 'boolean',
        "autorizado_por" => 'string',
        "usuario_id" => 'int',
        "responsavel_envio" => 'string',
        "obs" => 'string',
        'public_id' => 'string',
        'acesso_codigo_hash' => 'string',
        'acesso_codigo_expira_em' => 'datetime',
        'acesso_codigo_usado_em' => 'datetime',
    ];

    protected $hidden = [
        'acesso_codigo_hash',
    ];

    //Acessor ->documentos_entregue_data
//    public function getDocumentosEntregueDataAttribute($value)
//    {
//        $data = new DataHora($this->attributes['documentos_entregue_data']);
//        return $data->dataCompleta();
//    }

    public function getExcessaoAttribute($value)
    {
        return is_null($value) ? "" : (bool)$this->attributes['excessao'];
    }

    //Modificador ->documentos_entregue_data
    public function setDocumentosEntregueDataAttribute($value)
    {
        if (!is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['documentos_entregue_data'] = $data->dataInsert();
        } else {
            $this->attributes['documentos_entregue_data'] = null;
        }
    }

    //Modificador ->encaminhado_exame_data
    public function setEncaminhadoExameDataAttribute($value)
    {
        if (!is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['encaminhado_exame_data'] = $data->dataInsert();
        } else {
            $this->attributes['encaminhado_exame_data'] = null;
        }
    }

    //Modificador ->encaminhado_treinamento_data
    public function setEncaminhadoTreinamentoDataAttribute($value)
    {
        if (!is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['encaminhado_treinamento_data'] = $data->dataInsert();
        } else {
            $this->attributes['encaminhado_treinamento_data'] = null;
        }
    }

    //Modificador ->documentos_entregue_data
    public function getDocumentosEntregueDataAttribute($value)
    {
        if (!is_null($value)) {
            $data = new DataHora($this->attributes['documentos_entregue_data']);
            return $data->dataCompleta();
        }
    }

    //Modificador ->encaminhado_exame_data
    public function getEncaminhadoExameDataAttribute($value)
    {
        if (!is_null($value)) {
            $data = new DataHora($this->attributes['encaminhado_exame_data']);
            return $data->dataCompleta();
        }
    }

    //Modificador ->encaminhado_exame_data
    public function getEncaminhadoTreinamentoDataAttribute($value)
    {
        if (!is_null($value)) {
            $data = new DataHora($this->attributes['encaminhado_treinamento_data']);
            return $data->dataCompleta();
        }
    }

    //Modificador ->created_at
    public function getCreatedAtAttribute($value)
    {
        if (!is_null($value)) {
            $data = new DataHora($this->attributes['created_at']);
            return $data->dataCompleta() . ' às ' . $data->hora() . ':' . $data->minuto() . 'h';
        }
    }

    public function Pcmso()
    {
        return $this->belongsTo(Pcmso::class, 'pcmso_id');
    }

    public function Admissao()
    {
        return $this->hasOne(Admissao::class, 'feedback_id', 'feedback_id');
    }

    public function Curriculo()
    {
        return $this->hasOne(Curriculo::class, 'id', 'curriculo_id');
    }

    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    public function parecerRh()
    {
        return $this->hasOne(ParecerRh::class, 'feedback_id', 'feedback_id');
    }

    public function parecerTecnica()
    {
        return $this->hasOne(ParecerEntrevistaTecnica::class, 'feedback_id', 'feedback_id');
    }

    public function parecerRota()
    {
        return $this->hasOne(ParecerRota::class, 'feedback_id', 'feedback_id');
    }

    public function parecerTeste()
    {
        return $this->hasOne(ParecerTestePratico::class, 'feedback_id', 'feedback_id');
    }

    public function Treinamento()
    {
        return $this->hasOne(Treinamento::class, 'feedback_id', 'feedback_id');
    }

    public function Usuario()
    {
        return $this->hasOne(User::class, 'id', 'usuario_id');
    }

    public function Anexo()
    {
        return $this->belongsToMany(Arquivo::class, 'foto_admissaos', 'feedback_id', 'arquivo_id');
    }

    public function FotoTres()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->withPivot(['tipo'])->whereTipo('foto3x4');
    }

    public function Certificado()
    {
        return $this->hasOne(CertificadoAlumar::class, 'feedback_id', 'feedback_id');
    }

    public static function Notificacao(FeedbackCurriculo $feedback, User $user, $dados, $empresaExame, $tipo_pcmso)
    {
        $telWhatsapp = app(WhatsappCurriculoTelefoneResolver::class)
            ->resolverPrincipalWhatsapp((int) $feedback->curriculo_id);
        $urlDocumento = app(\App\Services\Preadmissao\DocumentosPreAdmissaoAcessoService::class)
            ->urlPublica((int) $feedback->empresa_id, (int) $feedback->curriculo_id, $user->Empresa->apelido);
        $indiceWhatsapp = 0;
        $gate = app(WhatsappNotificationGateService::class);
        $empresaId = (int) $user->empresa_id;

        if ($dados['documentos_entregue']) {
            if ($gate->podeEnviar(TipoMensagemWhatsapp::AdmissaoDocumentos, $empresaId) && $telWhatsapp && $dados['envia_whatsapp_documentos']) {
                $mensagem = app(WhatsappMessageFactory::class)->render(
                    TipoMensagemWhatsapp::AdmissaoDocumentos,
                    (int) $user->empresa_id,
                    [
                        'nome_destinatario' => $feedback->Curriculo->nome,
                        'url_documentos' => $urlDocumento,
                        'observacao' => '',
                    ]
                );
                (new ZapNotificacao())->enviar([
                    'enviado_id' => $feedback->curriculo_id,
                    'telefone' => $telWhatsapp->sonumero,
                    'mensagem' => $mensagem,
                    '_whatsapp_meta' => ZapNotificacao::meta(
                        TipoMensagemWhatsapp::AdmissaoDocumentos,
                        (int) $user->empresa_id,
                    ),
                ], ZapNotificacao::calcularDelayFila($indiceWhatsapp));
                $indiceWhatsapp++;
            }
            if ($dados['envia_email_documentos']) {
                JobEnvioDocumento::dispatch([
                    'nome' => $feedback->Curriculo->nome,
                    'email' => $feedback->Curriculo->email,
                    'empresa_id' => $feedback->empresa_id,
                    'url_documento' => $urlDocumento,
                    'observacao' => isset($dados['obs']) ?: '',
                ]);
            }
        }

        if ($dados['encaminhado_exame']) {
            $diaUtilService = app(\App\Domain\Calendario\DiaUtilBrasilService::class);
            $dataRealizacao = $diaUtilService->resolverDataRealizacaoExame($dados['encaminhado_exame_data'] ?? null);
            $prazoExame = $diaUtilService->formatarPrazoExameWhatsapp($dados['encaminhado_exame_data'] ?? null);

            if ($gate->podeEnviar(TipoMensagemWhatsapp::AdmissaoExame, $empresaId) && $telWhatsapp && $dados['envia_whatsapp_exame'] && !is_null($empresaExame)) {
                $mensagem = app(WhatsappMessageFactory::class)->render(
                    TipoMensagemWhatsapp::AdmissaoExame,
                    (int) $user->empresa_id,
                    [
                        'nome_destinatario' => $feedback->Curriculo->nome,
                        'clinica_nome' => $empresaExame->nome,
                        'clinica_endereco' => $empresaExame->dados['endereco']['endereco_completo'] ?? '',
                        'clinica_telefone' => $empresaExame->dados['telefone'] ?? '',
                        'data_realizacao' => $dataRealizacao ?? 'Não informado',
                        'prazo_exame' => $prazoExame,
                    ]
                );

                (new ZapNotificacao())->enviar([
                    'enviado_id' => $feedback->curriculo_id,
                    'telefone' => $telWhatsapp->sonumero,
                    'mensagem' => $mensagem,
                    '_whatsapp_meta' => ZapNotificacao::meta(
                        TipoMensagemWhatsapp::AdmissaoExame,
                        (int) $user->empresa_id,
                    ),
                ], ZapNotificacao::calcularDelayFila($indiceWhatsapp));
            }
            if ($dados['envia_email_exame'] && !is_null($tipo_pcmso) && !is_null($empresaExame)) {
                JobEncaminhamentoExame::dispatch([
                    'colaborador' => $feedback->Curriculo,
                    'cargo' => $feedback->VagaAberta->Vaga->nome,
                    'clinica' => $empresaExame,
                    'tipo_pcmso' => $tipo_pcmso,
                    'empresa_id' => $feedback->empresa_id,
                    'data_realizacao' => $dataRealizacao,
                ]);
            }
        }
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->usuario_id = auth()->id();
        });

        static::updating(function ($model) {
            $model->usuario_id = auth()->id();
        });
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where($field ?? $this->getRouteKeyName(), $value)
            ->whereHas('Feedback', fn ($q) => $q->where('feedback_curriculos.empresa_id', (int) auth()->user()->empresa_id))
            ->firstOrFail();
    }
}
