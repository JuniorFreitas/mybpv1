<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Admissao
 *
 * @property int $id
 * @property int|null $centro_custo_id
 * @property string|null $matricula
 * @property int|null $feedback_id
 * @property bool $filial
 * @property int|null $centro_custo_filial_id
 * @property string|null $contrato
 * @property string|null $funcao
 * @property string|null $cargo
 * @property float|null $salario
 * @property string|null $status
 * @property string|null $documento
 * @property string|null $documento_portaria
 * @property string|null $tipo_admissao
 * @property string|null $data_encerramento
 * @property string|null $prazo_experiencia
 * @property string|null $tipo_treinamento
 * @property string|null $treinamento
 * @property string|null $data_treinamento
 * @property string|null $carteira_treinamento
 * @property string|null $nr_trinta_tres
 * @property string|null $data_nr_trinta_tres
 * @property string|null $nr_trinta_cinco
 * @property string|null $data_nr_trinta_cinco
 * @property string|null $trinta_dois_sessenta
 * @property string|null $data_trinta_dois_sessenta
 * @property string|null $numero_cracha
 * @property string|null $data_aso
 * @property bool|null $foto_escaneada
 * @property string|null $status_carteira_treinamento
 * @property int|null $usuario_id
 * @property int|null $editado_usuario_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $data_admissao
 * @property string|null $data_adm_prevista
 * @property string|null $data_desmobilizacao
 * @property string|null $avaliacao
 * @property string|null $obs_avaliacao
 * @property int|null $user_avaliacao
 * @property string|null $responsavel_feedback
 * @property string|null $data_avaliacao
 * @property int|null $area_etiqueta_id
 * @property bool|null $deu_baixa_epi
 * @property bool|null $cipa
 * @property array|null $alternativas
 * @property string|null $data_desmob
 * @property int|null $usuario_desmob
 * @property bool|null $pendencia
 * @property string|null $pendencias_quais
 * @property string|null $outros
 * @property string|null $preenchido_por_rh
 * @property string|null $preenchido_por_adm
 * @property string|null $preenchido_por_ssma
 * @property string|null $data_entrega_area
 * @property bool|null $biometria
 * @property string|null $data_biometria
 * @property int|null $formulario_id
 * @property string|null $pis
 * @property Carbon|null $deleted_at
 * @property string|null $acessar_area_porto
 * @property string|null $avaliacao_psicologica
 * @property-read Collection<int, Arquivo> $Anexo
 * @property-read int|null $anexo_count
 * @property-read AreaEtiqueta|null $AreaEtiqueta
 * @property-read Treinamento|null $Carteira
 * @property-read CentroCusto|null $CentroCusto
 * @property-read CentroCustoFilial|null $CentroCustoFilial
 * @property-read Curriculo|null $Curriculo
 * @property-read DadosAdmissao|null $DadosAdmissoes
 * @property-read Demissao|null $Demissao
 * @property-read FeedbackCurriculo|null $Feedback
 * @property-read Collection<int, FeriasAdquiridas> $FeriasAdquiridas
 * @property-read int|null $ferias_adquiridas_count
 * @property-read Collection<int, Arquivo> $FotoTres
 * @property-read int|null $foto_tres_count
 * @property-read User|null $QuemAdmitiu
 * @property-read User|null $QuemAlterou
 * @property-read ResultadoIntegrado|null $ResultadoIntegrado
 * @property-read Examesesmt|null $UltimoAso
 * @property-read AdmissaoAso|null $UltimoAsoAtivo
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read ParecerRh|null $parecerRh
 * @property-read ParecerRota|null $parecerRota
 * @property-read ParecerEntrevistaTecnica|null $parecerTecnica
 * @property-read ParecerTestePratico|null $parecerTeste
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao admitidos()
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao demitidos()
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao query()
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereAcessarAreaPorto($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereAlternativas($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereAreaEtiquetaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereAvaliacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereAvaliacaoPsicologica($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereBiometria($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereCargo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereCarteiraTreinamento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereCentroCustoFilialId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereCentroCustoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereCipa($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereContrato($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataAdmPrevista($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataAdmissao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataAso($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataAvaliacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataBiometria($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataDesmob($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataDesmobilizacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataEncerramento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataEntregaArea($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataNrTrintaCinco($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataNrTrintaTres($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataTreinamento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDataTrintaDoisSessenta($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDeuBaixaEpi($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDocumento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereDocumentoPortaria($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereEditadoUsuarioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereFeedbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereFilial($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereFormularioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereFotoEscaneada($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereFuncao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereMatricula($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereNrTrintaCinco($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereNrTrintaTres($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereNumeroCracha($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereObsAvaliacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereOutros($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao wherePendencia($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao wherePendenciasQuais($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao wherePis($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao wherePrazoExperiencia($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao wherePreenchidoPorAdm($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao wherePreenchidoPorRh($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao wherePreenchidoPorSsma($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereResponsavelFeedback($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereSalario($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereStatusCarteiraTreinamento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereTipoAdmissao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereTipoTreinamento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereTreinamento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereTrintaDoisSessenta($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereUserAvaliacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereUsuarioDesmob($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereUsuarioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao withoutTrashed()
 *
 * @property-read Afastamento|null $Afastamento
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao centroCustoPorCnpj($request, $centros_custos)
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao naoAfastados()
 *
 * @property bool $usa_lentes_corretivas
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Admissao whereUsaLentesCorretivas($value)
 *
 * @mixin \Eloquent
 */
class Admissao extends Model
{
    use LogsActivity, HasActivitylogOptions, SoftDeletes;

    protected static $logFillable = true;

    protected static $logName = 'admissao';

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

    protected $table = 'admissoes';

    protected $fillable = [
        'feedback_id',
        'centro_custo_filial_id',
        'filial',
        'formulario_id',
        'matricula',
        'usa_lentes_corretivas',
        'centro_custo_id',
        'funcao',
        'cargo',
        'salario',
        'contrato',
        'ex_funcionario',
        'status',
        'documento',
        'documento_portaria',
        'tipo_admissao',
        'tipo_treinamento',
        'treinamento',
        'data_treinamento',
        'carteira_treinamento',
        'nr_trinta_tres',
        'data_nr_trinta_tres',
        'nr_trinta_cinco',
        'data_nr_trinta_cinco',
        'trinta_dois_sessenta',
        'data_trinta_dois_sessenta',
        'numero_cracha',
        'data_aso',
        'foto_escaneada',
        'status_carteira_treinamento',
        'padrao_treinamento_id',
        'usuario_id',
        'editado_usuario_id',
        'data_admissao',
        'data_adm_prevista',
        'data_desmobilizacao',
        'avaliacao',
        'obs_avaliacao',
        'user_avaliacao',
        'responsavel_feedback',
        'data_avaliacao',
        'area_etiqueta_id',
        'cipa',
        'deu_baixa_epi',
        'alternativas',
        'data_desmob',
        'usuario_desmob',
        'pendencia',
        'pendencias_quais',
        'outros',
        'preenchido_por_rh',
        'preenchido_por_adm',
        'preenchido_por_ssma',
        'data_entrega_area',
        'biometria',
        'data_biometria',
        'pis',
        'prazo_experiencia',
        'data_encerramento',
        'acessar_area_porto',
        'avaliacao_psicologica',
    ];

    protected $casts = [
        'id' => 'int',
        'matricula' => 'string',
        'usa_lentes_corretivas' => 'boolean',
        'centro_custo_filial_id' => 'int',
        'filial' => 'boolean',
        'feedback_id' => 'int',
        'formulario_id' => 'int',
        'centro_custo_id' => 'int',
        'salario' => 'float',
        'contrato' => 'string',
        'funcao' => 'string',
        'cargo' => 'string',
        'status' => 'string',
        'documento' => 'string',
        'documento_portaria' => 'string',
        'tipo_admissao' => 'string',
        'tipo_treinamento' => 'string',
        'treinamento' => 'string',
        'data_treinamento' => 'string',
        'carteira_treinamento' => 'string',
        'nr_trinta_tres' => 'string',
        'data_nr_trinta_tres' => 'string',
        'nr_trinta_cinco' => 'string',
        'data_nr_trinta_cinco' => 'string',
        'trinta_dois_sessenta' => 'string',
        'data_trinta_dois_sessenta' => 'string',
        'numero_cracha' => 'string',
        'data_aso' => 'string',
        'foto_escaneada' => 'boolean',
        'status_carteira_treinamento' => 'string',
        'padrao_treinamento_id' => 'int',
        'usuario_id' => 'int',
        'editado_usuario_id' => 'int',
        'data_admissao' => 'string',
        'data_adm_prevista' => 'string',
        'data_desmobilizacao' => 'string',
        'avaliacao' => 'string',
        'obs_avaliacao' => 'string',
        'user_avaliacao' => 'int',
        'responsavel_feedback' => 'string',
        'data_avaliacao' => 'string',
        'area_etiqueta_id' => 'int',
        'cipa' => 'boolean',
        'deu_baixa_epi' => 'boolean',
        'alternativas' => 'array',
        'data_desmob' => 'string',
        'usuario_desmob' => 'int',
        'pendencia' => 'boolean',
        'pendencias_quais' => 'string',
        'outros' => 'string',
        'preenchido_por_rh' => 'string',
        'preenchido_por_adm' => 'string',
        'preenchido_por_ssma' => 'string',
        'data_entrega_area' => 'string',
        'biometria' => 'boolean',
        'data_biometria' => 'string',
        'pis' => 'string',
        'prazo_experiencia' => 'string',
        'data_encerramento' => 'string',
        'acessar_area_porto' => 'string',
        'avaliacao_psicologica' => 'string',
    ];

    const STATUS_ADMISSAO_AGUARDANDOQUALIFICACAO = 'AGUARDANDO QUALIFICAÇÃO';

    const STATUS_ADMISSAO_PRONTOPARAADMISSAO = 'PRONTO PARA ADMISSÃO';

    const STATUS_ADMISSAO_ADMITIDO = 'ADMITIDO';

    const STATUS_ADMISSAO_STANDBY = 'STAND BY';

    const STATUS_ADMISSAO_PENDENTEASO = 'PENDENTE ASO';

    const STATUS_ADMISSAO_ASO_NO_AMBULATORIO = 'ASO NO AMBULATÓRIO';

    const STATUS_ADMISSAO_PENDENTEDOCUMENTO = 'PENDENTE DOCUMENTO';

    const STATUS_ADMISSAO_PENDENTETREINAMENTO = 'PENDENTE TREINAMENTO';

    const STATUS_ADMISSAO_CANCELADO = 'CANCELADO';

    const STATUS_ADMISSAO_ENCAMINHADOEXAME = 'ENCAMINHADO EXAME';

    const STATUS_ADMISSAO_DESISTENCIA = 'DESISTÊNCIA';

    const STATUS_DEMITIDO = 'DEMITIDO';

    const STATUS_DESMOBILIZADO = 'DESMOBILIZADO';

    const STATUS_CARTEIRA_TREINAMENTO_PENDENTE = 'PENDENTE';

    const STATUS_CARTEIRA_TREINAMENTO_AGUARDANDOTREINAMENTO = 'AGUARDANDO TREINAMENTO';

    const STATUS_CARTEIRA_TREINAMENTO_ENTREGUE = 'ENTREGUE';

    const TIPO_ADMISSAO_TEMPORARIO = 'TEMPORARIO';

    const TIPO_ADMISSAO_INTERMITENTE = 'INTERMITENTE';

    const TIPO_ADMISSAO_DETERMINADO = 'DETERMINADO';

    const TIPO_ADMISSAO_FIXO = 'FIXO';

    const TIPO_ADMISSAO_PJ = 'PJ';

    const TIPO_ADMISSAO_ESTAGIO = 'ESTÁGIO';

    const TIPO_ADMISSAO_APRENDIZ = 'APRENDIZ';

    const TODOS_TIPOS_ADMISSAO = [
        self::TIPO_ADMISSAO_TEMPORARIO,
        self::TIPO_ADMISSAO_INTERMITENTE,
        self::TIPO_ADMISSAO_DETERMINADO,
        self::TIPO_ADMISSAO_FIXO,
        self::TIPO_ADMISSAO_PJ,
        self::TIPO_ADMISSAO_ESTAGIO,
        self::TIPO_ADMISSAO_APRENDIZ,
    ];

    const TODOS_STATUS_ADMISSAO = [
        self::STATUS_ADMISSAO_AGUARDANDOQUALIFICACAO,
        self::STATUS_ADMISSAO_PRONTOPARAADMISSAO,
        self::STATUS_ADMISSAO_ADMITIDO,
        self::STATUS_ADMISSAO_STANDBY,
        self::STATUS_ADMISSAO_PENDENTEASO,
        self::STATUS_ADMISSAO_ASO_NO_AMBULATORIO,
        self::STATUS_ADMISSAO_PENDENTEDOCUMENTO,
        self::STATUS_ADMISSAO_PENDENTETREINAMENTO,
        self::STATUS_ADMISSAO_CANCELADO,
        self::STATUS_ADMISSAO_ENCAMINHADOEXAME,
        self::STATUS_ADMISSAO_DESISTENCIA,
    ];

    const STATUS_EM_PROCESSO_SELECAO = [
        self::STATUS_ADMISSAO_AGUARDANDOQUALIFICACAO,
        self::STATUS_ADMISSAO_PRONTOPARAADMISSAO,
        self::STATUS_ADMISSAO_STANDBY,
        self::STATUS_ADMISSAO_PENDENTEASO,
        self::STATUS_ADMISSAO_PENDENTEDOCUMENTO,
        self::STATUS_ADMISSAO_PENDENTETREINAMENTO,
        self::STATUS_ADMISSAO_ENCAMINHADOEXAME,
    ];

    const TODOS_STATUS_CARTEIRA_TREINAMETO = [
        self::STATUS_CARTEIRA_TREINAMENTO_PENDENTE,
        self::STATUS_CARTEIRA_TREINAMENTO_AGUARDANDOTREINAMENTO,
        self::STATUS_CARTEIRA_TREINAMENTO_ENTREGUE,
    ];

    const PRAZO_NENHUM = 'Nenhum';

    const TRINTA_MAIS_QUINZE = '30+15';

    const TRINTA_MAIS_TRINTA = '30+30';

    const QUARENTAECINCO_MAIS_QUARENTAECINCO = '45+45';

    const TRINTA_MAIS_SESSENTA = '30+60';

    const SESSENTA_MAIS_TRINTA = '60+30';

    const TODOS_PRAZOS = [
        self::PRAZO_NENHUM,
        self::TRINTA_MAIS_QUINZE,
        self::TRINTA_MAIS_TRINTA,
        self::QUARENTAECINCO_MAIS_QUARENTAECINCO,
        self::TRINTA_MAIS_SESSENTA,
        self::SESSENTA_MAIS_TRINTA,
    ];

    const DOC_PENDENTE = 'PENDENTE';

    const DOC_INCOMPLETO = 'INCOMPLETO';

    const DOC_CONCLUIDO = 'CONCLUIDO';

    const TODOS_STATUS_DOCUMENTOS = [
        self::DOC_PENDENTE,
        self::DOC_INCOMPLETO,
        self::DOC_CONCLUIDO,
    ];

    const TODOS_STATUS_DOCUMENTOS_PORTARIA = [
        self::DOC_PENDENTE,
        self::DOC_CONCLUIDO,
    ];

    const STATUS_TREINAMENTO_AGENDAR = 'AGENDAR';

    const STATUS_TREINAMENTO_NAO_SE_APLICA = 'NÃO SE APLICA';

    const STATUS_TREINAMENTO_REALIZADO = 'REALIZADO';

    const TODOS_STATUS_TREINAMENTOS = [
        self::STATUS_TREINAMENTO_AGENDAR,
        self::STATUS_TREINAMENTO_NAO_SE_APLICA,
        self::STATUS_TREINAMENTO_REALIZADO,
    ];

    public function pExperiencia()
    {
        switch ($this->attributes['prazo_experiencia']) {
            case self::PRAZO_NENHUM:
                return false;
            case self::TRINTA_MAIS_QUINZE:
                return [30, 15];
            case self::TRINTA_MAIS_TRINTA:
                return [30, 30];
            case self::QUARENTAECINCO_MAIS_QUARENTAECINCO:
                return [45, 45];
            case self::TRINTA_MAIS_SESSENTA:
                return [30, 60];
            case self::SESSENTA_MAIS_TRINTA:
                return [60, 30];
        }
    }

    public function getCipaAttribute($value)
    {
        return is_null($value) ? '' : (bool) $value;
    }

    public function getPendenciaAttribute($value)
    {
        return is_null($value) ? '' : (bool) $value;
    }

    public function getDeuBaixaEpiAttribute($value)
    {
        return is_null($value) ? '' : (bool) $value;
    }

    public function getBiometriaAttribute($value)
    {
        return is_null($value) ? '' : (bool) $value;
    }

    // Acessor ->data_adm_prevista
    public function getDataAdmPrevistaAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['data_adm_prevista']);

            return $data->dataCompleta();
        }

        return null;
    }

    // Acessor ->data_adm_prevista
    public function setDataAdmPrevistaAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['data_adm_prevista'] = $data->dataInsert();
        } else {
            $this->attributes['data_adm_prevista'] = null;
        }
    } // Acessor ->data_adm_prevista

    public function getDataAsoAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['data_aso']);

            return $data->dataCompleta();
        }

        return null;
    }

    public function setDataAsoAttribute($value)
    {
        if (! is_null($value) && $value !== '' && $value != 'aaaa-mm-dd') {
            $data = new DataHora($value);
            $this->attributes['data_aso'] = $data->dataInsert();
        } else {
            $this->attributes['data_aso'] = null;
        }
    }

    public function getDataEntregaAreaAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['data_entrega_area']);

            return $data->dataCompleta();
        }

        return null;
    }

    public function setDataEntregaAreaAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['data_entrega_area'] = $data->dataInsert();
        } else {
            $this->attributes['data_entrega_area'] = null;
        }
    }

    public function getDataEncerramentoAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($this->attributes['data_encerramento']);

            return $data->dataCompleta();
        }

        return null;
    }

    public function setDataEncerramentoAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['data_encerramento'] = $data->dataInsert();
        } else {
            $this->attributes['data_encerramento'] = null;
        }
    }

    // Acessor ->data_nr_trinta_tres
    public function getDataBiometriaAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_biometria']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_nr_trinta_tres
    public function setDataBiometriaAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_biometria'] = $data->dataInsert();
        } else {
            $this->attributes['data_biometria'] = null;
        }
    }

    // Acessor ->data_nr_trinta_tres
    public function getDataDesmobilizacaoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_desmobilizacao']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_nr_trinta_tres
    public function setDataDesmobilizacaoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_desmobilizacao'] = $data->dataInsert();
        } else {
            $this->attributes['data_desmobilizacao'] = null;
        }
    }

    // Acessor ->data_nr_trinta_tres
    public function getDataDesmobAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_desmob']);

            return $data->dataCompleta().' '.$data->hora().':'.$data->minuto();
        }
    }

    // Acessor ->data_nr_trinta_tres
    public function setDataDesmobAttribute($value)
    {
        if (! is_null($value)) {
            $data = new DataHora($value);
            $this->attributes['data_desmob'] = $data->dataHoraInsert();
        } else {
            $this->attributes['data_desmob'] = null;
        }
    }

    // Acessor ->data_nr_trinta_tres
    public function getDataAvaliacaoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_avaliacao']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_nr_trinta_tres
    public function setDataAvaliacaoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_avaliacao'] = $data->dataHoraInsert();
        } else {
            $this->attributes['data_avaliacao'] = null;
        }
    }

    // Acessor ->data_admissao
    public function getFuncaoAttribute($value)
    {
        if ($value) {
            return mb_strtoupper($this->attributes['funcao']);
        }
    }

    // Acessor ->data_admissao
    public function getCargoAttribute($value)
    {
        if ($value) {
            return mb_strtoupper($this->attributes['cargo']);
        }
    }

    // Acessor ->data_admissao
    public function getDataAdmissaoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_admissao']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_admissao
    public function setDataAdmissaoAttribute($value)
    {
        $this->attributes['data_admissao'] = $value ? (new DataHora($value))->dataInsert() : null;

    }

    // Acessor ->data_treinamento
    public function getDataTreinamentoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_treinamento']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_treinamento
    public function setDataTreinamentoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_treinamento'] = $data->dataInsert();
        }
    }

    // Acessor ->data_nr_trinta_tres
    public function getDataNrTrintaTresAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_nr_trinta_tres']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_nr_trinta_tres
    public function setDataNrTrintaTresAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_nr_trinta_tres'] = $data->dataInsert();
        }
    }

    // Acessor ->data_nr_trinta_cinco
    public function getDataNrTrintaCincoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_nr_trinta_cinco']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_nr_trinta_cinco
    public function setDataNrTrintaCincoAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_nr_trinta_cinco'] = $data->dataInsert();
        }
    }

    // Acessor ->data_trinta_dois_sessenta
    public function getDataTrintaDoisSessentaAttribute($value)
    {
        if ($value) {
            $data = new DataHora($this->attributes['data_trinta_dois_sessenta']);

            return $data->dataCompleta();
        }
    }

    // Modificador ->data_trinta_dois_sessenta
    public function setDataTrintaDoisSessentaAttribute($value)
    {
        if ($value) {
            $data = new DataHora($value);
            $this->attributes['data_trinta_dois_sessenta'] = $data->dataInsert();
        }
    }

    // Modificador ->salario
    public function setSalarioAttribute($value)
    {
        if ($value) {
            $this->attributes['salario'] = Sistema::DinheiroInsert($value);
        }
    }

    public function getSalarioAttribute($value)
    {
        if ($value) {
            return number_format($value, 2, ',', '.');
        }
    }

    /** @return HasOne<Curriculo, $this> */
    public function Curriculo()
    {
        return $this->hasOne(Curriculo::class, 'id', 'curriculo_id');
    }

    /** @return HasOne<ResultadoIntegrado, $this> */
    public function ResultadoIntegrado()
    {
        return $this->hasOne(ResultadoIntegrado::class, 'feedback_id', 'feedback_id');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function Feedback()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'id', 'feedback_id');
    }

    /** @return HasOne<ParecerRh, $this> */
    public function parecerRh()
    {
        return $this->hasOne(ParecerRh::class, 'feedback_id', 'feedback_id');
    }

    /** @return HasOne<ParecerEntrevistaTecnica, $this> */
    public function parecerTecnica()
    {
        return $this->hasOne(ParecerEntrevistaTecnica::class, 'feedback_id', 'feedback_id');
    }

    /** @return HasOne<ParecerRota, $this> */
    public function parecerRota()
    {
        return $this->hasOne(ParecerRota::class, 'feedback_id', 'feedback_id');
    }

    /** @return HasOne<ParecerTestePratico, $this> */
    public function parecerTeste()
    {
        return $this->hasOne(ParecerTestePratico::class, 'feedback_id', 'feedback_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexo()
    {
        return $this->belongsToMany(Arquivo::class, 'foto_admissaos', 'curriculo_id', 'arquivo_id');
    }

    /** @return HasOne<User, $this> */
    public function QuemAdmitiu()
    {
        return $this->hasOne(User::class, 'id', 'usuario_id');
    }

    /** @return HasOne<User, $this> */
    public function QuemAlterou()
    {
        return $this->hasOne(User::class, 'id', 'editado_usuario_id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function FotoTres()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->withPivot(['tipo'])->whereTipo('foto3x4');
    }

    /** @return HasOne<Treinamento, $this> */
    public function Carteira()
    {
        return $this->hasOne(Treinamento::class, 'feedback_id', 'feedback_id');
    }

    /** @return HasOne<AreaEtiqueta, $this> */
    public function AreaEtiqueta()
    {
        return $this->hasOne(AreaEtiqueta::class, 'id', 'area_etiqueta_id');
    }

    /** @return BelongsTo<PadraoTreinamento, $this> */
    public function PadraoTreinamento()
    {
        return $this->belongsTo(PadraoTreinamento::class, 'padrao_treinamento_id', 'id');
    }

    /** @return HasOne<DadosAdmissao, $this> */
    public function DadosAdmissoes()
    {
        return $this->hasOne(DadosAdmissao::class, 'admissao_id', 'id');
    }

    /** @return HasOne<Demissao, $this> */
    public function Demissao()
    {
        return $this->hasOne(Demissao::class, 'feedback_id', 'feedback_id');
    }

    /** @return HasMany<FeriasAdquiridas, $this> */
    public function FeriasAdquiridas()
    {
        return $this->hasMany(FeriasAdquiridas::class, 'admissao_id', 'id');
    }

    /** @return HasOne<CentroCusto, $this> */
    public function CentroCusto()
    {
        return $this->hasOne(CentroCusto::class, 'id', 'centro_custo_id');
    }

    /** @return HasOne<Afastamento, $this> */
    public function Afastamento()
    {
        return $this->hasOne(Afastamento::class, 'feedback_id', 'feedback_id');
    }

    public function scopeNaoAfastados($query)
    {
        return $query->whereDoesntHave('Afastamento');
    }

    public function scopeAdmitidos($query)
    {
        return $query->whereDoesntHave('Demissao');
    }

    public function scopeDemitidos($query)
    {
        return $query->has('Demissao');
    }
    //    public function ChecklistDemissao()
    //    {
    //        return $this->hasOne(ChecklistDemissao::class, 'curriculo_id', 'curriculo_id');
    //    }

    /*

    public function TipoAviso()
    {
        return $this->belongsToMany(TipoAviso::class, 'tipo_aviso_curriculo', 'curriculo_id', 'tipo_aviso_id');
    }

    public function ClassificacaoRescisao()
    {
        return $this->belongsToMany(ClassificacaoRescisao::class, 'classificacao_rescisao_curriculo', 'curriculo_id', 'classificacao_id')
            ->withPivot(['quem_classificou']);
    }*/

    // No seu modelo Colaborador.php (ou outro nome se for diferente)
    public function scopeCentroCustoPorCnpj($query, $request, $centros_custos)
    {
        $cc = $centros_custos['centros_custos'][$request->campoCnpj];

        return $query->where(function ($query) use ($cc) {
            $query->whereIn('centro_custo_id', $cc->pluck('id')->toArray())
                ->orWhere('centro_custo_id', null);

            if ($cc[0]['matriz']) {
                $query->where('filial', false);
            } else {
                $query->where(function ($query) use ($cc) {
                    $query->whereIn('centro_custo_filial_id', $cc->pluck('filial_id')->toArray())
                        ->orWhere('centro_custo_filial_id', null);
                })->where('filial', true);
            }
        });
    }

    public function FeriasAdquiridasCriaOuAtualiza($dados)
    {
        $periodoGozado = trim((string) ($dados['periodo_gozado'] ?? ''));
        $proximoPeriodo = trim((string) ($dados['proximo_periodo'] ?? ''));

        // ConvertEmptyStringsToNull transforma '' em null e quebra NOT NULL no banco
        if ($periodoGozado === '' || $proximoPeriodo === '') {
            return null;
        }

        $dados['periodo_gozado'] = $periodoGozado;
        $dados['proximo_periodo'] = $proximoPeriodo;

        if (isset($dados['nova'])) {
            return $this->FeriasAdquiridas()->create($dados);
        }

        $ferias = $this->FeriasAdquiridas->find($dados['id'] ?? null);
        if (! $ferias) {
            return null;
        }

        $ferias->update($dados);

        return $ferias;
    }

    public static function getNumeroSupervisor($cliente_id, $area_etiqueta_id)
    {
        return ClienteAreaEtiqueta::select('numero_supervisor')->whereClienteId($cliente_id)->whereAreaEtiquetaId($area_etiqueta_id)->first()->numero_supervisor ?? 'NÃO ENCONTRADO';
    }

    /** @return HasOne<CentroCustoFilial, $this> */
    public function CentroCustoFilial()
    {
        return $this->hasOne(CentroCustoFilial::class, 'id', 'centro_custo_filial_id');
    }

    /** @return HasOne<AdmissaoAso, $this> */
    public function UltimoAsoAtivo()
    {
        return $this->hasOne(AdmissaoAso::class, 'admissao_id', 'id')->whereAtivo(true);
    }

    /** @return HasOne<Examesesmt, $this> */
    public function UltimoAso()
    {
        return $this->hasOne(Examesesmt::class, 'feedback_id', 'feedback_id')
            ->whereJsonContains('resultado->aprovado', 'Sim')
            ->whereExameRealizado(true)
            ->whereAtual(true)
            ->orderByDesc('data_vencimento');
    }

    /**
     * @return void
     *
     * @throws \Exception
     */
    public static function tipoAdmissaoAvalNoventaCriarAtualizar($feedback_id, $tipo_admissao, $prazo_experiencia, $data_admissao = null, $data_encerramento = null)
    {
        if ($tipo_admissao === Admissao::TIPO_ADMISSAO_FIXO) {
            $data = new DataHora($data_admissao);
            switch ($prazo_experiencia) {
                case Admissao::TRINTA_MAIS_TRINTA:
                    $datas['prazo_dez_inicial'] = $data->addDia(20);
                    $datas['prazo_cinco_inicial'] = $data->addDia(5);
                    $datas['prazo_dia_inicial'] = $data->addDia(5);
                    $datas['prazo_dez_final'] = $data->addDia(20);
                    $datas['prazo_cinco_final'] = $data->addDia(5);
                    $datas['prazo_dia_final'] = $data->addDia(5);
                    break;
                case Admissao::QUARENTAECINCO_MAIS_QUARENTAECINCO:
                    $datas['prazo_dez_inicial'] = $data->addDia(35);
                    $datas['prazo_cinco_inicial'] = $data->addDia(5);
                    $datas['prazo_dia_inicial'] = $data->addDia(5);
                    $datas['prazo_dez_final'] = $data->addDia(35);
                    $datas['prazo_cinco_final'] = $data->addDia(5);
                    $datas['prazo_dia_final'] = $data->addDia(5);
                    break;
                case Admissao::TRINTA_MAIS_SESSENTA:
                    $datas['prazo_dez_inicial'] = $data->addDia(20);
                    $datas['prazo_cinco_inicial'] = $data->addDia(5);
                    $datas['prazo_dia_inicial'] = $data->addDia(5);
                    $datas['prazo_dez_final'] = $data->addDia(50);
                    $datas['prazo_cinco_final'] = $data->addDia(5);
                    $datas['prazo_dia_final'] = $data->addDia(5);
                    break;
                case Admissao::SESSENTA_MAIS_TRINTA:
                    $datas['prazo_dez_inicial'] = $data->addDia(50);
                    $datas['prazo_cinco_inicial'] = $data->addDia(5);
                    $datas['prazo_dia_inicial'] = $data->addDia(5);
                    $datas['prazo_dez_final'] = $data->addDia(20);
                    $datas['prazo_cinco_final'] = $data->addDia(5);
                    $datas['prazo_dia_final'] = $data->addDia(5);
                    break;
            }
            $dadosAdmissao['data_encerramento'] = null;
            $avaliacao = AvaliacaoNoventaVencimento::whereFeedbackId($feedback_id)->first();

            $datas['feedback_id'] = $feedback_id;
            $avaliacao ? $avaliacao->update($datas) : AvaliacaoNoventaVencimento::create($datas);

        }

        if (in_array($tipo_admissao, [Admissao::TIPO_ADMISSAO_INTERMITENTE, Admissao::TIPO_ADMISSAO_DETERMINADO, Admissao::TIPO_ADMISSAO_TEMPORARIO])) {
            $data = new DataHora($data_encerramento);

            $datas['prazo_dez_inicial'] = $data->subtrairDia(5);
            $datas['prazo_cinco_inicial'] = $data->subtrairDia(5);
            $datas['prazo_dia_inicial'] = $data_encerramento;
            $datas['prazo_dez_final'] = null;
            $datas['prazo_cinco_final'] = null;
            $datas['prazo_dia_final'] = null;
            $dadosAdmissao['prazo_experiencia'] = null;

            $avaliacao = AvaliacaoNoventaVencimento::whereFeedbackId($feedback_id)->first();
            if ($tipo_admissao == Admissao::TIPO_ADMISSAO_INTERMITENTE) {
                isset($avaliacao) ? $avaliacao->delete() : null;
            }

            $datas['feedback_id'] = $feedback_id;
            $avaliacao ? $avaliacao->update($datas) : AvaliacaoNoventaVencimento::create($datas);
        }

    }
}
