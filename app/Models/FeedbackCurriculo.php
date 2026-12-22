<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Scopes\ScopeOrderFeedback;
use App\Tenant\Traits\TenantTrait;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\FeedbackCurriculo
 *
 * @property int $curriculo_id
 * @property int $id
 * @property string|null $selecionado
 * @property int|null $vaga_id
 * @property int|null $usuario_entrevista_marcado
 * @property int|null $cliente_id
 * @property bool|null $contato_realizado
 * @property bool|null $interesse
 * @property string|null $data_entrevista
 * @property string|null $local_entrevista
 * @property int|null $telefone_id
 * @property string|null $obs
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $status
 * @property bool|null $envia_mail_provas
 * @property string|null $data_envia_mail_provas
 * @property int|null $user_envia_mail_provas
 * @property bool|null $envia_mail_proxima_etapa
 * @property string|null $data_envia_mail_proxima_etapa
 * @property int|null $user_envia_mail_proxima_etapa
 * @property bool|null $envia_mail_desclassificacao
 * @property string|null $data_envia_mail_desclassificacao
 * @property int|null $user_envia_mail_desclassificacao
 * @property bool|null $envia_whatsapp
 * @property string|null $data_envia_whatsapp
 * @property int|null $user_envia_whatsapp
 * @property int|null $empresa_id
 * @property int|null $vagas_abertas_id
 * @property int|null $vaga_projeto_id
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Arquivo> $AcordoHora
 * @property-read int|null $acordo_hora_count
 * @property-read Admissao|null $Admissao
 * @property-read Collection<int, Afastamento> $Afastamentos
 * @property-read int|null $afastamentos_count
 * @property-read Collection<int, Arquivo> $ArquivamentoDossie
 * @property-read int|null $arquivamento_dossie_count
 * @property-read Collection<int, Arquivo> $ArquivamentoEletronico
 * @property-read int|null $arquivamento_eletronico_count
 * @property-read AvaliacaoNoventaVencimento|null $AvaliacaoNoventaVencimento
 * @property-read Collection<int, Arquivo> $AvisoFerias
 * @property-read int|null $aviso_ferias_count
 * @property-read UsuarioConta|null $BancoConta
 * @property-read Collection<int, Arquivo> $BookRescisao
 * @property-read int|null $book_rescisao_count
 * @property-read Collection<int, Arquivo> $CartoesPonto
 * @property-read int|null $cartoes_ponto_count
 * @property-read Collection<int, Arquivo> $CertificadoTreinSeg
 * @property-read int|null $certificado_trein_seg_count
 * @property-read Collection<int, CertificadoNr> $CertificadosNr
 * @property-read int|null $certificados_nr_count
 * @property-read Collection<int, Arquivo> $ChaveFgts
 * @property-read int|null $chave_fgts_count
 * @property-read Collection<int, Cih> $Cih
 * @property-read int|null $cih_count
 * @property-read ClassificacaoRescisaoCurriculo|null $ClassificacaoRescisao
 * @property-read Cliente|null $Cliente
 * @property-read Collection<int, Arquivo> $ComprovanteDevCtp
 * @property-read int|null $comprovante_dev_ctp_count
 * @property-read Collection<int, Arquivo> $ComprovanteDevolucaoCtps
 * @property-read int|null $comprovante_devolucao_ctps_count
 * @property-read Collection<int, Arquivo> $ComprovantePagamento
 * @property-read int|null $comprovante_pagamento_count
 * @property-read Collection<int, Arquivo> $ContraChequeMensais
 * @property-read int|null $contra_cheque_mensais_count
 * @property-read Collection<int, Arquivo> $ContratoTrabalhoAssinado
 * @property-read int|null $contrato_trabalho_assinado_count
 * @property-read Collection<int, Arquivo> $ControleAsos
 * @property-read int|null $controle_asos_count
 * @property-read Curriculo|null $Curriculo
 * @property-read Collection<int, CursoFormacaoRH> $CursosFormacoes
 * @property-read int|null $cursos_formacoes_count
 * @property-read Collection<int, Arquivo> $DeclaracaoDependentesImposto
 * @property-read int|null $declaracao_dependentes_imposto_count
 * @property-read Demissao|null $Demissao
 * @property-read Collection<int, Arquivo> $DocChecklist
 * @property-read int|null $doc_checklist_count
 * @property-read Collection<int, Arquivo> $DocSelecao
 * @property-read int|null $doc_selecao_count
 * @property-read Cliente|null $Empresa
 * @property-read EntrevistaDesligamento|null $EntrevistaDesligamento
 * @property-read Collection<int, Etapas> $EtapaStatus
 * @property-read int|null $etapa_status_count
 * @property-read ExameTreinamento|null $Exame
 * @property-read Collection<int, Arquivo> $ExameDemissional
 * @property-read int|null $exame_demissional_count
 * @property-read ExameFuncionario|null $ExamesFuncionario
 * @property-read Collection<int, Arquivo> $FichaEntregaEpi
 * @property-read int|null $ficha_entrega_epi_count
 * @property-read Collection<int, Arquivo> $FichaRegistrada
 * @property-read int|null $ficha_registrada_count
 * @property-read Collection<int, Arquivo> $GuiaSeguroDesemprego
 * @property-read int|null $guia_seguro_desemprego_count
 * @property-read Collection<int, MedidaAdministrativa> $MedidasAdministrativas
 * @property-read int|null $medidas_administrativas_count
 * @property-read MotivoRescisaoCurriculo|null $MotivoRescisao
 * @property-read Collection<int, Arquivo> $NadaConstaFichaEpi
 * @property-read int|null $nada_consta_ficha_epi_count
 * @property-read Collection<int, Arquivo> $OrdemServicoAssinada
 * @property-read int|null $ordem_servico_assinada_count
 * @property-read Collection<int, Arquivo> $PlanoSaudeAssinado
 * @property-read int|null $plano_saude_assinado_count
 * @property-read Collection<int, Arquivo> $PppAssinado
 * @property-read int|null $ppp_assinado_count
 * @property-read User|null $QuemMarcou
 * @property-read ResultadoIntegrado|null $ResultadoIntegrado
 * @property-read Collection<int, Arquivo> $SalarioFamiliaAssinado
 * @property-read int|null $salario_familia_assinado_count
 * @property-read Collection<int, Examesesmt> $Sesmt
 * @property-read int|null $sesmt_count
 * @property-read Collection<int, SimuladoCandidato> $Simulados
 * @property-read int|null $simulados_count
 * @property-read TelefoneCurriculo|null $TelPrincipal
 * @property-read Collection<int, Arquivo> $TermoConfiabilidade
 * @property-read int|null $termo_confiabilidade_count
 * @property-read Collection<int, Arquivo> $TermoRescisao
 * @property-read int|null $termo_rescisao_count
 * @property-read TipoAvisoCurriculo|null $TipoAviso
 * @property-read Treinamento|null $Treinamento
 * @property-read Examesesmt|null $UltimoAso
 * @property-read VagasAbertas|null $VagaAberta
 * @property-read VagaProjetoFeedback|null $VagaProjeto
 * @property-read Vaga|null $VagaSelecionada
 * @property-read Collection<int, Arquivo> $ValeTransporteAssinado
 * @property-read int|null $vale_transporte_assinado_count
 * @property-read Vinculo|null $Vinculo
 * @property-read NotificacaoWhats|null $WhatsAppNotificacao
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read EntrevistaRh|null $entrevistaRh
 * @property-read GestorRh|null $gestorRh
 * @property mixed $datalido
 * @property-read mixed $f_c_token
 * @property-read mixed $vaga_aberta_municipio
 * @property-read IndividualRh|null $individualRh
 * @property-read ParecerRh|null $parecerRh
 * @property-read ParecerRota|null $parecerRota
 * @property-read ParecerEntrevistaTecnica|null $parecerTecnica
 * @property-read ParecerTestePratico|null $parecerTeste
 *
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo admitidos()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo demitidos()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo query()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereClienteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereContatoRealizado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereCurriculoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereDataEntrevista($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereDataEnviaMailDesclassificacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereDataEnviaMailProvas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereDataEnviaMailProximaEtapa($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereDataEnviaWhatsapp($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereEmpresaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereEnviaMailDesclassificacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereEnviaMailProvas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereEnviaMailProximaEtapa($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereEnviaWhatsapp($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereInteresse($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereLocalEntrevista($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereObs($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereSelecionado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereTelefoneId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereUserEnviaMailDesclassificacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereUserEnviaMailProvas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereUserEnviaMailProximaEtapa($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereUserEnviaWhatsapp($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereUsuarioEntrevistaMarcado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereVagaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereVagaProjetoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo whereVagasAbertasId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo withoutTrashed()
 *
 * @property-read Examesesmt|null $AsoAdmissional
 * @property-read TelefoneCurriculo|null $telCadPrincipal
 *
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo filtrarPorCnpjECentroCusto($request)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo filtrarPorNome($dados)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo filtrarPorTipoExame($dados)
 * @method static \Illuminate\Database\Eloquent\Builder|FeedbackCurriculo filtrarPorUltimoAso($dados)
 *
 * @mixin \Eloquent
 */
class FeedbackCurriculo extends Model
{
    use LogsActivity, HasActivitylogOptions, TenantTrait, SoftDeletes;

    protected static $logFillable = true;

    protected static $logName = 'Feedback';

    protected static $logOnlyDirty = true;

    protected static $submitEmptyLogs = false;

    public function getDescriptionForEvent(string $eventName)
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    public function usesTimestamps()
    {
        return false;
    }

    const TABELA = 'feedback_curriculos';

    protected $table = self::TABELA;

    protected $fillable = [
        'curriculo_id',
        'selecionado',
        'vaga_id',
        'usuario_entrevista_marcado',
        'cliente_id',
        'contato_realizado',
        'interesse',
        'data_entrevista',
        'local_entrevista',
        'telefone_id',
        'obs',
        'status',
        'envia_mail_provas',
        'data_envia_mail_provas',
        'user_envia_mail_provas',
        'envia_mail_proxima_etapa',
        'data_envia_mail_proxima_etapa',
        'user_envia_mail_proxima_etapa',
        'envia_mail_desclassificacao',
        'data_envia_mail_desclassificacao',
        'user_envia_mail_desclassificacao',
        'envia_whatsapp',
        'data_envia_whatsapp',
        'user_envia_whatsapp',
        'vagas_abertas_id',
        'vaga_projeto_id',
        'empresa_id',
    ];

    protected $casts = [
        'id' => 'int',
        'curriculo_id' => 'int',
        'selecionado' => 'string',
        'vaga_id' => 'int',
        'usuario_entrevista_marcado' => 'int',
        'cliente_id' => 'int',
        'contato_realizado' => 'boolean',
        'interesse' => 'boolean',
        'data_entrevista' => 'string',
        'local_entrevista' => 'string',
        'telefone_id' => 'int',
        'obs' => 'string',
        'status' => 'string',
        'envia_mail_provas' => 'boolean',
        'data_envia_mail_provas' => 'string',
        'user_envia_mail_provas' => 'int',
        'envia_mail_proxima_etapa' => 'boolean',
        'data_envia_mail_proxima_etapa' => 'string',
        'user_envia_mail_proxima_etapa' => 'int',
        'envia_mail_desclassificacao' => 'boolean',
        'data_envia_mail_desclassificacao' => 'string',
        'user_envia_mail_desclassificacao' => 'int',
        'envia_whatsapp' => 'boolean',
        'data_envia_whatsapp' => 'string',
        'user_envia_whatsapp' => 'int',
        'vagas_abertas_id' => 'int',
        'vaga_projeto_id' => 'int',
        'empresa_id' => 'int',
    ];

    protected $appends = ['vaga_aberta_municipio', 'fc_token'];

    const RELACIONAMENTOS_DOCS = [
        'DocSelecao',
        'DocChecklist',
        'FichaRegistrada',
        'AutodeclaracaoEtnicoRacial',
        'ContratoTrabalhoAssinado',
        'TermoConfiabilidade',
        'ValeTransporteAssinado',
        'AcordoHora',
        'SalarioFamiliaAssinado',
        'DeclaracaoDependentesImposto',
        'ComprovanteDevCtp',
        'OrdemServicoAssinada',
        'CertificadoTreinSeg',
        'FichaEntregaEpi',
        'ContraChequeMensais',
        'CartoesPonto',
        'AvisoFerias',
        'ControleAsos',
        'BookRescisao',
        'TermoRescisao',
        'GuiaSeguroDesemprego',
        'ChaveFgts',
        'ComprovantePagamento',
        'ExameDemissional',
        'NadaConstaFichaEpi',
        'ComprovanteDevolucaoCtps',
        'PppAssinado',
        'PlanoSaudeAssinado',
        'ArquivamentoEletronico',
        'ArquivamentoDossie',
    ];

    public function getFCTokenAttribute()
    {
        return \Crypt::encrypt($this->id);
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    // Modificador ->datalido
    public function setDatalidoAttribute($value)
    {
        $data = new DataHora($value);
        $this->attributes['datalido'] = $data->dataHoraInsert();
    }

    // Acessor ->datalido
    public function getDatalidoAttribute($value)
    {
        $data = new DataHora($this->attributes['datalido']);

        return $data->dataCompleta();
    }

    // Modificador ->updated_at
    public function setUpdatedAtAttribute($value)
    {
        if (! is_null($value)) {
            $this->attributes['updated_at'] = (new DataHora)->dataHoraInsert();
        } else {
            $this->attributes['updated_at'] = null;
        }
    }

    private function formatDate($value, $field)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes[$field]);

            return $data->dataCompleta().' às '.$data->hora().':'.$data->minuto();
        } else {
            $this->attributes[$field] = null;
        }
    }

    // Acessor ->updated_at
    public function getUpdatedAtAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['updated_at']);

            return $data->dataCompleta().' às '.$data->hora().':'.$data->minuto();
        } else {
            $this->attributes['updated_at'] = null;
        }
    }

    // Modificador ->entrevista
    public function setDataEntrevistaAttribute($value)
    {
        if (! is_null($value)) {
            $newTime = explode(' às ', $value);
            $newDH = $newTime[0].' '.$newTime[1];
            $data = new DataHora($newDH);
            $this->attributes['data_entrevista'] = $data->dataHoraInsert();
        } else {
            $this->attributes['data_entrevista'] = null;
        }
    }

    // Acessor ->entrevista
    public function getDataEntrevistaAttribute($value)
    {
        $data = new DataHora($this->attributes['data_entrevista']);

        return $data->dataCompleta().' às '.$data->hora().':'.$data->minuto();
    }

    // Modificador ->data_envia_mail_provas
    public function setDataEnviaMailProvasAttribute($value)
    {
        if (! is_null($value)) {
            $this->attributes['data_envia_mail_provas'] = (new DataHora)->dataHoraInsert();
        } else {
            $this->attributes['data_envia_mail_provas'] = null;
        }
    }

    // Acessor ->data_envia_mail_provas
    public function getDataEnviaMailProvasAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['data_envia_mail_provas']);

            return $data->dataCompleta().' às '.$data->hora().':'.$data->minuto();
        } else {
            $this->attributes['data_envia_mail_provas'] = null;
        }
    }

    // Modificador ->data_envia_mail_proxima_etapa
    public function setDataEnviaMailProximaEtapaAttribute($value)
    {
        if (! is_null($value)) {
            $this->attributes['data_envia_mail_proxima_etapa'] = (new DataHora)->dataHoraInsert();
        } else {
            $this->attributes['data_envia_mail_proxima_etapa'] = null;
        }
    }

    // Acessor ->data_envia_mail_desclassificacao
    public function getDataEnviaMailProximaEtapaAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['data_envia_mail_proxima_etapa']);

            return $data->dataCompleta().' às '.$data->hora().':'.$data->minuto();
        } else {
            $this->attributes['data_envia_mail_proxima_etapa'] = null;
        }
    }

    // Modificador ->data_envia_mail_desclassificacao
    public function setDataEnviaMailDesclassificacaoAttribute($value)
    {
        if (! is_null($value)) {
            $this->attributes['data_envia_mail_desclassificacao'] = (new DataHora)->dataHoraInsert();
        } else {
            $this->attributes['data_envia_mail_desclassificacao'] = null;
        }
    }

    // Acessor ->data_envia_mail_proxima_etapa
    public function getDataEnviaMailDesclassificacaoAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['data_envia_mail_desclassificacao']);

            return $data->dataCompleta().' às '.$data->hora().':'.$data->minuto();
        } else {
            $this->attributes['data_envia_mail_desclassificacao'] = null;
        }
    }

    // Modificador ->data_envia_whatsapp
    public function setDataEnviaWhatsappAttribute($value)
    {
        if (! is_null($value)) {
            $this->attributes['data_envia_whatsapp'] = (new DataHora)->dataHoraInsert();
        } else {
            $this->attributes['data_envia_whatsapp'] = null;
        }
    }

    // Acessor ->data_envia_whatsapp
    public function getDataEnviaWhatsappAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['data_envia_whatsapp']);

            return $data->dataCompleta().' às '.$data->hora().':'.$data->minuto();
        } else {
            $this->attributes['data_envia_whatsapp'] = null;
        }
    }

    public function getVagaAbertaMunicipioAttribute()
    {
        return $this->VagaAberta ? $this->VagaAberta->Vaga->nome.' - '.$this->VagaAberta->Municipio->nome.' - '.$this->VagaAberta->Municipio->uf : null;
    }

    // -----------------------Models

    /** @return HasOne<Curriculo, $this> */
    public function Curriculo()
    {
        return $this->hasOne(Curriculo::class, 'id', 'curriculo_id');
    }

    /** @return HasOne<Vaga, $this> */
    public function VagaSelecionada()
    {
        return $this->hasOne(Vaga::class, 'id', 'vaga_id');
    }

    /** @return HasOne<VagasAbertas, $this> */
    public function VagaAberta()
    {
        return $this->hasOne(VagasAbertas::class, 'id', 'vagas_abertas_id');
    }

    /** @return HasOne<Cliente, $this> */
    public function Cliente()
    {
        return $this->hasOne(Cliente::class, 'id', 'cliente_id');
    }

    /** @return HasOne<User, $this> */
    public function QuemMarcou()
    {
        return $this->hasOne(User::class, 'id', 'usuario_entrevista_marcado');
    }

    /** @return HasOne<TelefoneCurriculo, $this> */
    public function TelPrincipal()
    {
        return $this->hasOne(TelefoneCurriculo::class, 'id', 'telefone_id');
    }

    /** @return HasOne<ParecerRh, $this> */
    public function parecerRh()
    {
        return $this->hasOne(ParecerRh::class, 'feedback_id', 'id');
    }

    /** @return HasOne<ParecerEntrevistaTecnica, $this> */
    public function parecerTecnica()
    {
        return $this->hasOne(ParecerEntrevistaTecnica::class, 'feedback_id', 'id');
    }

    /** @return HasOne<ParecerRota, $this> */
    public function parecerRota()
    {
        return $this->hasOne(ParecerRota::class, 'feedback_id', 'id');
    }

    /** @return HasOne<ParecerTestePratico, $this> */
    public function parecerTeste()
    {
        return $this->hasOne(ParecerTestePratico::class, 'feedback_id', 'id');
    }

    /** @return HasOne<IndividualRh, $this> */
    public function individualRh()
    {
        return $this->hasOne(IndividualRh::class, 'feedback_id', 'id');
    }

    /** @return HasOne<GestorRh, $this> */
    public function gestorRh()
    {
        return $this->hasOne(GestorRh::class, 'feedback_id', 'id');
    }

    /** @return HasOne<EntrevistaRh, $this> */
    public function entrevistaRh()
    {
        return $this->hasOne(EntrevistaRh::class, 'feedback_id', 'id');
    }

    /** @return HasOne<ResultadoIntegrado, $this> */
    public function ResultadoIntegrado()
    {
        return $this->hasOne(ResultadoIntegrado::class, 'feedback_id', 'id');
    }

    /** @return HasOne<ExameTreinamento, $this> */
    public function Exame()
    {
        return $this->hasOne(ExameTreinamento::class, 'feedback_id', 'id');
    }

    /** @return HasMany<SimuladoCandidato, $this> */
    public function Simulados()
    {
        return $this->hasMany(SimuladoCandidato::class, 'feedback_id', 'id');
    }

    /** @return HasMany<Etapas, $this> */
    public function EtapaStatus()
    {
        return $this->hasMany(Etapas::class, 'feedback_id', 'id')->orderByDesc('id');
    }

    /** @return HasOne<Vinculo, $this> */
    public function Vinculo()
    {
        return $this->hasOne(Vinculo::class, 'feedback_id', 'id');
    }

    /** @return HasMany<CursoFormacaoRH, $this> */
    public function CursosFormacoes()
    {
        return $this->hasMany(CursoFormacaoRH::class, 'feedback_id', 'id');
    }

    /** @return HasMany<CertificadoNr, $this> */
    public function CertificadosNr()
    {
        return $this->hasMany(CertificadoNr::class, 'feedback_id', 'id');
    }

    /** @return HasOne<NotificacaoWhats, $this> */
    public function WhatsAppNotificacao()
    {
        return $this->hasOne(NotificacaoWhats::class, 'feedback_id', 'id');
    }

    /** @return HasMany<MedidaAdministrativa, $this> */
    public function MedidasAdministrativas()
    {
        return $this->hasMany(MedidaAdministrativa::class, 'feedback_id', 'id');
    }

    /** @return HasOne<Admissao, $this> */
    public function Admissao()
    {
        return $this->hasOne(Admissao::class, 'feedback_id', 'id');
    }

    /** @return HasOne<MotivoRescisaoCurriculo, $this> */
    public function MotivoRescisao()
    {
        return $this->hasOne(MotivoRescisaoCurriculo::class, 'feedback_id', 'id');
    }

    /** @return HasOne<TipoAvisoCurriculo, $this> */
    public function TipoAviso()
    {
        return $this->hasOne(TipoAvisoCurriculo::class, 'feedback_id', 'id');
    }

    /** @return HasOne<ClassificacaoRescisaoCurriculo, $this> */
    public function ClassificacaoRescisao()
    {
        return $this->hasOne(ClassificacaoRescisaoCurriculo::class, 'feedback_id', 'id');
    }

    /** @return HasOne<EntrevistaDesligamento, $this> */
    public function EntrevistaDesligamento()
    {
        return $this->hasOne(EntrevistaDesligamento::class, 'feedback_id', 'id');
    }

    /** @return HasOne<Treinamento, $this> */
    public function Treinamento()
    {
        return $this->hasOne(Treinamento::class, 'feedback_id', 'id');
    }

    /** @return HasOne<UsuarioConta, $this> */
    public function BancoConta()
    {
        return $this->hasOne(UsuarioConta::class, 'user_id', 'curriculo_id');
    }

    /** @return HasOne<Cliente, $this> */
    public function Empresa()
    {
        return $this->hasOne(Cliente::class, 'id', 'empresa_id');
    }

    /** @return HasOne<AvaliacaoNoventaVencimento, $this> */
    public function AvaliacaoNoventaVencimento()
    {
        return $this->hasOne(AvaliacaoNoventaVencimento::class, 'feedback_id', 'id');
    }

    public function __call($method, $args)
    {
        // Verifica se o método chamado começa com 'getDocumentoRelacionado'
        if (strpos($method, 'getDocumentoRelacionado') === 0) {
            // Extrai o tipo do método chamado
            $tipo = substr($method, strlen('getDocumentoRelacionado'));

            $tiposValidos = DossieTipo::tiposConhecidos();
            if (empty($tiposValidos)) {
                $tiposValidos = self::RELACIONAMENTOS_DOCS;
            }

            // Verifica se o tipo é válido
            if (in_array($tipo, $tiposValidos, true)) {
                // Retorna uma instância de Builder com o relacionamento
                return $this->getDocumentoRelacionado($tipo);
            }
        }

        // Se o método chamado não corresponder ao padrão esperado, lança uma exceção
        return parent::__call($method, $args);
    }

    // Método genérico para obter relacionamento de documento
    /** @return BelongsToMany<Arquivo, $this> */
    public function getDocumentoRelacionado($tipo)
    {
        return $this->belongsToMany(Arquivo::class, 'dossie', 'feedback_id', 'arquivo_id')
            ->withPivot(['tipo', 'feedback_id', 'label'])
            ->wherePivot('tipo', $tipo);
    }

    /** @return HasOne<Demissao, $this> */
    public function Demissao()
    {
        return $this->hasOne(Demissao::class, 'feedback_id', 'id');
    }

    /** @return HasOne<VagaProjetoFeedback, $this> */
    public function VagaProjeto()
    {
        return $this->hasOne(VagaProjetoFeedback::class, 'feedback_id', 'id');
    }

    /** @return HasMany<Afastamento, $this> */
    public function Afastamentos()
    {
        return $this->hasMany(Afastamento::class, 'feedback_id', 'id');
    }

    /** @return BelongsToMany<Cih, $this> */
    public function Cih()
    {
        return $this->belongsToMany(Cih::class, 'cih_feedback', 'feedback_id', 'cih_id');
    }

    /** @return HasOne<ExameFuncionario, $this> */
    public function ExamesFuncionario()
    {
        return $this->hasOne(ExameFuncionario::class, 'feedback_id', 'id');
    }

    /** @return HasMany<Examesesmt, $this> */
    public function Sesmt()
    {
        return $this->hasMany(Examesesmt::class, 'feedback_id', 'id');
    }

    /** @return HasOne<Examesesmt, $this> */
    public function UltimoAso()
    {
        return $this->hasOne(Examesesmt::class, 'feedback_id', 'id')
            ->whereJsonContains('resultado->aprovado', 'Sim')
            ->whereExameRealizado(true)
            ->whereAtual(true)
            ->orderByDesc('data_vencimento');
    }

    /** @return HasOne<Examesesmt, $this> */
    public function AsoAdmissional()
    {
        return $this->hasOne(Examesesmt::class, 'feedback_id', 'id')
            ->whereJsonContains('resultado->aprovado', 'Sim')
            ->whereExameRealizado(true)
            ->whereHas('ExameFuncionario.ExameTipo', function ($query) {
                $query->where('label', 'Admissional');
            })
            ->orderByDesc('data_vencimento');
    }

    /** @return HasOne<TelefoneCurriculo, $this> */
    public function telCadPrincipal()
    {
        return $this->hasOne(TelefoneCurriculo::class, 'curriculo_id', 'curriculo_id')->wherePrincipal(true);
    }

    /**/
    // scopeManual
    //    public function scopeEmpresa($query)
    //    {
    //        if (auth()->user()->cliente_id !== User::BPSE) {
    //            return $query->where('cliente_id', auth()->user()->cliente_id);
    //        }
    //    }

    public function scopeAdmitidos($query)
    {
        return $query->whereDoesntHave('Demissao');
    }

    public function scopeDemitidos($query)
    {
        return $query->has('Demissao');
    }

    /**
     * @return mixed
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function scopeFiltrarPorCnpjECentroCusto($query, $request)
    {
        $cliente = new Cliente;
        $centroCusto = new CentroCusto;
        $lotacao = $cliente->findFiliarOuMatriz(auth()->user()->empresa_id);
        $semfilial = is_array($lotacao) && array_key_exists('matriz', $lotacao);

        $campoCnpj = $semfilial ? ($lotacao['cnpjkey'] ?? null) : $request->campoCnpj;
        if ($campoCnpj === null || $campoCnpj === '') {
            return $query;
        }

        $centros_custos = $centroCusto->listaCentroCustoPorCnpj(auth()->user()->empresa_id);
        $cc = $centroCusto->centrosDoCnpj($centros_custos, (string) $campoCnpj);
        if ($cc === null) {
            return $query;
        }

        $request->merge(['campoCnpj' => $campoCnpj]);

        if (! $request->filled('campoCentroCusto')) {
            return $query->whereHas('Admissao', function ($query) use ($cc) {
                return $cc[0]['matriz']
                    ? $this->filtrarPorMatriz($query, $cc)
                    : $this->filtrarPorFilial($query, $cc);
            });
        }

        return $query->whereHas('Admissao', function ($query) use ($request, $cc) {
            return $cc[0]['matriz']
                ? $this->filtrarPorMatrizComCentroCusto($query, $request, $cc)
                : $this->filtrarPorFilialComCentroCusto($query, $request, $cc);
        });
    }

    public function scopeFiltrarPorUltimoAso($query, $dados)
    {
        return $query->whereHas('UltimoAso', function ($q) use ($dados) {
            $filtroVencimento = filter_var($dados['filtroVencimento'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $campoVencimento = $dados['campoVencimento'] ?? '';
            if ($filtroVencimento && $campoVencimento !== '') {
                $periodo = explode(' até ', $campoVencimento);
                if (count($periodo) >= 2 && trim($periodo[0]) !== '' && trim($periodo[1]) !== '') {
                    $dataInicio = new DataHora(trim($periodo[0]).' 00:00:00');
                    $dataFim = new DataHora(trim($periodo[1]).' 23:59:59');
                    $q->whereBetween('data_vencimento', [
                        $dataInicio->dataInsert(),
                        $dataFim->dataInsert(),
                    ]);
                }
            }
            if (isset($dados['campoVencido']) && $dados['campoVencido'] !== '' && $dados['campoVencido'] !== null) {
                $q->where('vencido', filter_var($dados['campoVencido'], FILTER_VALIDATE_BOOLEAN));
            }
        });
    }

    public function scopeFiltrarPorTipoExame($query, $dados)
    {
        $tipoExame = $dados['campoTipoExame'] ?? null;
        if ($tipoExame === null || $tipoExame === '') {
            return $query;
        }

        return $query->whereHas('UltimoAso.ExameFuncionario', function ($q) use ($tipoExame) {
            $q->where('exame_tipo_id', $tipoExame);
        });
    }

    public function scopeFiltrarPorNome($query, $dados)
    {
        $busca = $dados['campoBusca'] ?? null;
        if ($busca === null || $busca === '') {
            return $query;
        }

        return $query->whereHas('Curriculo', function ($q) use ($busca) {
            $q->where('nome', 'like', '%'.$busca.'%');
        });
    }

    /**
     * @return mixed
     */
    private function filtrarPorMatriz($query, $cc)
    {
        return $query->where(function ($query) use ($cc) {
            $query->whereIn('centro_custo_id', $cc->pluck('id')->toArray())->orWhere('centro_custo_id', null);
        })->where('filial', false);
    }

    /**
     * @return mixed
     */
    private function filtrarPorFilial($query, $cc)
    {
        return $query->where(function ($query) use ($cc) {
            $query->whereIn('centro_custo_filial_id', $cc->pluck('filial_id')->toArray())->orWhere('centro_custo_filial_id', null);
        })->where('filial', true);
    }

    /**
     * @return mixed
     */
    private function filtrarPorMatrizComCentroCusto($query, $request, $cc)
    {
        $campoCentroCusto = $request->campoCentroCusto != '--naoinformado--' ? $request->campoCentroCusto : null;

        return $query->where('centro_custo_id', $campoCentroCusto)->where('filial', false);
    }

    /**
     * @return mixed
     */
    private function filtrarPorFilialComCentroCusto($query, $request, $cc)
    {
        $campoCentroCusto = $request->campoCentroCusto != '--naoinformado--' ? $request->campoCentroCusto : null;

        return $query->where('centro_custo_filial_id', $campoCentroCusto)->where('filial', true);
    }

    // Scopo de ClienteID (Empresa)

    /**
     * @return void
     */
    protected static function booted()
    {
        // E1-11: antes estes hooks sobrescreviam "quem marcou a entrevista" em QUALQUER
        // gravação (ex.: aprovação de mudança de cargo) e gravavam null em jobs/API.
        static::creating(function ($model) {
            $model->usuario_entrevista_marcado ??= auth()->id();
        });

        static::updating(function ($model) {
            $entrevistaRemarcada = $model->isDirty('data_entrevista') || $model->isDirty('local_entrevista');

            if ($entrevistaRemarcada && ! $model->isDirty('usuario_entrevista_marcado') && auth()->id()) {
                $model->usuario_entrevista_marcado = auth()->id();
            }
        });

        static::addGlobalScope(new ScopeOrderFeedback);
    }
}
