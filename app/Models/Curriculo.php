<?php

namespace App\Models;

use App\Models\Concerns\HasActivitylogOptions;
use App\Tenant\Scopes\ScopeEmpresa;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use MasterTag\DataHora;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * App\Models\Curriculo
 *
 * @property int $id
 * @property string $cpf
 * @property string|null $rg
 * @property string|null $rg_data_emissao
 * @property string|null $naturalidade
 * @property string|null $nacionalidade
 * @property string|null $orgao_expeditor
 * @property string|null $carteira_trabalho
 * @property string $nome
 * @property string|null $estado_civil
 * @property string|null $cnh
 * @property string|null $cnh_vencimento
 * @property string $nascimento
 * @property string|null $logradouro
 * @property string|null $end_numero
 * @property string|null $complemento
 * @property string|null $bairro
 * @property string|null $municipio
 * @property string|null $uf
 * @property string|null $cep
 * @property string|null $email
 * @property int|null $formacao
 * @property string|null $formacao_instituicao
 * @property string|null $formacao_curso
 * @property string|null $formacao_status
 * @property int|null $vaga_pretendida
 * @property string|null $uf_vaga
 * @property int|null $municipio_id
 * @property bool|null $pcd
 * @property string|null $cid
 * @property bool|null $viajar
 * @property bool|null $lido
 * @property int|null $usuario_lido
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $datalido
 * @property string|null $filiacao_pai
 * @property string|null $filiacao_mae
 * @property bool|null $disponibilidade_sabado
 * @property bool|null $disponibilidade_domingo
 * @property string|null $sexo
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Arquivo> $Anexo
 * @property-read int|null $anexo_count
 * @property-read Collection<int, Arquivo> $AnexosCpfRg
 * @property-read int|null $anexos_cpf_rg_count
 * @property-read Collection<int, Arquivo> $Antecedentes
 * @property-read int|null $antecedentes_count
 * @property-read CurriculoAtualizacao|null $Atualizacao
 * @property-read CartaOferta|null $CartaOferta
 * @property-read Collection<int, Arquivo> $CartaOfertaArquivo
 * @property-read int|null $carta_oferta_arquivo_count
 * @property-read Collection<int, Arquivo> $CartaSindicato
 * @property-read int|null $carta_sindicato_count
 * @property-read Collection<int, Arquivo> $CartaoVacinaFilho
 * @property-read int|null $cartao_vacina_filho_count
 * @property-read Collection<int, Arquivo> $CarteiraVacina
 * @property-read int|null $carteira_vacina_count
 * @property-read Collection<int, Arquivo> $CertificadoEscolaridade
 * @property-read int|null $certificado_escolaridade_count
 * @property-read Collection<int, Arquivo> $CertificadoReservista
 * @property-read int|null $certificado_reservista_count
 * @property-read Municipio|null $Cidade
 * @property-read Collection<int, Arquivo> $ComprovanteEnd
 * @property-read int|null $comprovante_end_count
 * @property-read Collection<int, Arquivo> $ContaBanco
 * @property-read int|null $conta_banco_count
 * @property-read Collection<int, Arquivo> $CtpsFrente
 * @property-read int|null $ctps_frente_count
 * @property-read Collection<int, Arquivo> $CtpsVerso
 * @property-read int|null $ctps_verso_count
 * @property-read Collection<int, Arquivo> $DeclaracaoEscolarFilho
 * @property-read int|null $declaracao_escolar_filho_count
 * @property-read Collection<int, UsuarioDependente> $Dependentes
 * @property-read int|null $dependentes_count
 * @property-read Collection<int, EmailPreAdmissao> $EmailsPreAdmissao
 * @property-read int|null $emails_pre_admissao_count
 * @property-read Escolaridade|null $Escolaridade
 * @property-read Collection<int, CurriculoExperiencia> $Experiencias
 * @property-read int|null $experiencias_count
 * @property-read FeedbackCurriculo|null $FeedBack
 * @property-read Escolaridade|null $Formacao
 * @property-read Collection<int, Arquivo> $FotoTres
 * @property-read int|null $foto_tres_count
 * @property-read ParabensEnviado|null $Parabens
 * @property-read ParecerRh|null $ParecerRh
 * @property-read ParecerRota|null $ParecerRota
 * @property-read ParecerEntrevistaTecnica|null $ParecerTecnica
 * @property-read ParecerTestePratico|null $ParecerTeste
 * @property-read User|null $Pessoa
 * @property-read Collection<int, Arquivo> $PisRescisao
 * @property-read int|null $pis_rescisao_count
 * @property-read Collection<int, CurriculoQualificacao> $Qualificacoes
 * @property-read int|null $qualificacoes_count
 * @property-read Collection<int, Arquivo> $RgcpfFilho
 * @property-read int|null $rgcpf_filho_count
 * @property-read Collection<int, TelefoneCurriculo> $Telefones
 * @property-read int|null $telefones_count
 * @property-read Collection<int, Arquivo> $TituloEleitor
 * @property-read int|null $titulo_eleitor_count
 * @property-read Treinamento|null $Treinamentos
 * @property-read User|null $User
 * @property-read User|null $Usuario
 * @property-read Vaga|null $Vaga
 * @property-read VagasAbertas|null $VagaAberta
 * @property-read NotificacaoWhats|null $WhatsAppNotificacao
 * @property-read Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @property-read mixed $c_token
 * @property-read mixed $cpf_format
 * @property-read mixed $endereco_completo
 * @property-read mixed $idade
 * @property-read mixed $rg_format
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo query()
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereBairro($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereCarteiraTrabalho($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereCep($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereCid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereCnh($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereCnhVencimento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereComplemento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereCpf($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereDatalido($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereDisponibilidadeDomingo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereDisponibilidadeSabado($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereEndNumero($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereEstadoCivil($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereFiliacaoMae($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereFiliacaoPai($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereFormacao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereFormacaoCurso($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereFormacaoInstituicao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereFormacaoStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereLido($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereLogradouro($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereMunicipio($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereMunicipioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereNacionalidade($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereNascimento($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereNaturalidade($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereOrgaoExpeditor($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo wherePcd($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereRg($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereRgDataEmissao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereSexo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereUf($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereUfVaga($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereUsuarioLido($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereVagaPretendida($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo whereViajar($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Curriculo withoutTrashed()
 *
 * @property-read TelefoneCurriculo|null $TelPrincipal
 *
 * @mixin \Eloquent
 */
class Curriculo extends Model
{
    use LogsActivity, HasActivitylogOptions, SoftDeletes;

    protected static $logFillable = true;

    protected static $logName = 'curriculo';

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

    public $incrementing = false;

    const TABELA = 'curriculos';

    protected $table = self::TABELA;

    protected $fillable = [
        'id',
        'cpf',
        'rg',
        'rg_data_emissao',
        'naturalidade',
        'nacionalidade',
        'orgao_expeditor',
        'carteira_trabalho',
        'nome',
        'estado_civil',
        'cnh',
        'cnh_vencimento',
        'nascimento',
        'logradouro',
        'end_numero',
        'complemento',
        'bairro',
        'municipio',
        'uf',
        'cep',
        'email',
        'formacao',
        'formacao_instituicao',
        'formacao_curso',
        'formacao_status',
        'vaga_pretendida',
        'uf_vaga',
        'municipio_id',
        'pcd',
        'cid',
        'viajar',
        'lido',
        'usuario_lido',
        'datalido',
        'filiacao_pai',
        'filiacao_mae',
        'disponibilidade_sabado',
        'disponibilidade_domingo',
        'sexo',
    ];

    protected $casts = [
        'id' => 'int',
        'cpf' => 'string',
        'rg' => 'string',
        'rg_data_emissao' => 'string',
        'naturalidade' => 'string',
        'nacionalidade' => 'string',
        'orgao_expeditor' => 'string',
        'carteira_trabalho' => 'string',
        'nome' => 'string',
        'estado_civil' => 'string',
        'cnh' => 'string',
        'cnh_vencimento' => 'string',
        'nascimento' => 'string',
        'logradouro' => 'string',
        'complemento' => 'string',
        'bairro' => 'string',
        'municipio' => 'string',
        'uf' => 'string',
        'cep' => 'string',
        'email' => 'string',
        'formacao' => 'int',
        'formacao_instituicao' => 'string',
        'formacao_curso' => 'string',
        'formacao_status' => 'string',
        'vaga_pretendida' => 'int',
        'uf_vaga' => 'string',
        'municipio_id' => 'int',
        'pcd' => 'boolean',
        'cid' => 'string',
        'viajar' => 'boolean',
        'lido' => 'boolean',
        'usuario_lido' => 'int',
        'datalido' => 'string',
        'filiacao_pai' => 'string',
        'filiacao_mae' => 'string',
        'created_at' => 'date:d/m/Y \\à\\s H:m\\h',
        'updated_at' => 'date:d/m/Y \\à\\s H:m\\h',
        'disponibilidade_sabado' => 'boolean',
        'disponibilidade_domingo' => 'boolean',
        'sexo' => 'string',
    ];

    protected $appends = ['idade', 'endereco_completo', 'rg_format'];

    public function getCTokenAttribute()
    {
        return \Crypt::encrypt($this->id);
    }

    const ESTADO_CIVIL_SOLTEIRO = 'SOLTEIRO(A)';

    const ESTADO_CIVIL_CASADO = 'CASADO(A)';

    const ESTADO_CIVIL_DIVORCIADO = 'DIVORCIADO(A)';

    const ESTADO_CIVIL_UNIAO_ESTAVEL = 'UNIÃO ESTÁVEL';

    const ESTADO_CIVIL_VIUVO = 'VIÚVO(A)';

    const ESTADO_CIVIL_OUTRO = 'OUTRO';

    const SEXO_MASCULINO = 'Masculino';

    const SEXO_FEMININO = 'Feminino';

    const TIPOS_SEXOS = [
        self::SEXO_MASCULINO,
        self::SEXO_FEMININO,
    ];

    const ESTADOS_CIVIS = [
        self::ESTADO_CIVIL_SOLTEIRO,
        self::ESTADO_CIVIL_CASADO,
        self::ESTADO_CIVIL_DIVORCIADO,
        self::ESTADO_CIVIL_UNIAO_ESTAVEL,
        self::ESTADO_CIVIL_VIUVO,
        self::ESTADO_CIVIL_OUTRO,
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    //    public function getCpfFormatAttribute()
    public function getCpfFormatAttribute()
    {
        $cpf = $this->attributes['cpf'] ?? null;

        if (empty($cpf) || strlen($cpf) < 11) {
            return null;
        }

        $pt1 = substr($cpf, 4, 3);
        $pt2 = substr($cpf, 8, 3);

        return "XXX.{$pt1}.{$pt2}-XX";
        //        return $pt1 . '.XXX.XXX-' . $pt2;
    }

    public function getRgFormatAttribute()
    {
        $rgValor = $this->attributes['rg'] ?? null;

        if (! is_null($rgValor) && $rgValor !== '') {
            $orgao = $this->attributes['orgao_expeditor'] ?? '';
            $rg = "RG: {$rgValor} <br/> Emitente: {$orgao}";

            return $rg;
        }

        return null;
    }

    public function getNomeAttribute($value)
    {
        return mb_strtoupper($value);
    }

    public function getFiliacaoPaiAttribute($value)
    {
        return mb_strtoupper($value);
    }

    // Acessor ->filiacaomae
    public function getFiliacaoMaeAttribute($value)
    {
        return mb_strtoupper($value);
    }

    public function getEmailAttribute($value)
    {
        return trim(mb_strtolower($value));
    }

    // Modificador ->nascimento
    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = trim(mb_strtolower($value));
    }

    public function getIdadeAttribute()
    {
        $nascimento = $this->getRawOriginal('nascimento');

        if (empty($nascimento)) {
            return null;
        }

        $normalizado = self::normalizarDataParaDataHora($nascimento, true);
        if ($normalizado === null) {
            return null;
        }

        $dataH = new DataHora;

        return DataHora::distanciaTempo($normalizado.' '.$dataH->hora().':'.$dataH->minuto().':00', $dataH->dataHoraInsert())['ano'];
    }

    // Acessor ->nascimento
    //    public function getCreatedAtAttribute($value)
    //    {
    //        $data = new DataHora($this->attributes['created_at']);
    //        return $data->dataCompleta() . ' ' . $data->hora() . ':' . $data->minuto() . 'h';
    //    }

    // Acessor ->nascimento
    public function getNascimentoAttribute($value)
    {
        $nascimento = $value ?? $this->getRawOriginal('nascimento');

        if (empty($nascimento)) {
            return null;
        }

        $normalizado = self::normalizarDataParaDataHora($nascimento, true);
        if ($normalizado === null) {
            return null;
        }
        $data = new DataHora($normalizado);

        return $data->dataCompleta();
    }

    // Modificador ->nascimento
    public function setNascimentoAttribute($value)
    {
        $valor = self::normalizarDataParaDataHora($value, true);
        if ($valor === null || $valor === '') {
            $this->attributes['nascimento'] = null;

            return;
        }
        $data = new DataHora($valor);
        $this->attributes['nascimento'] = $data->dataInsert();
    }

    // Acessor ->cnh_vencimento
    public function getCnhVencimentoAttribute($value)
    {
        $cnh = $value ?? ($this->attributes['cnh_vencimento'] ?? null);

        if (! is_null($cnh) && $cnh !== '') {
            $normalizado = self::normalizarDataParaDataHora($cnh, true);
            if ($normalizado === null) {
                return null;
            }
            $data = new DataHora($normalizado);

            return $data->dataCompleta();
        }

        return null;
    }

    // Modificador ->cnh_vencimento
    public function setCnhVencimentoAttribute($value)
    {
        $valor = self::normalizarDataParaDataHora($value, true);
        if ($valor === null || $valor === '') {
            $this->attributes['cnh_vencimento'] = null;

            return;
        }
        $data = new DataHora($valor);
        $this->attributes['cnh_vencimento'] = $data->dataInsert();
    }

    // Acessor ->rg_data_emissao
    public function getRgDataEmissaoAttribute($value)
    {
        $rgDataEmissao = $value ?? ($this->attributes['rg_data_emissao'] ?? null);

        if (! is_null($rgDataEmissao) && $rgDataEmissao !== '') {
            $normalizado = self::normalizarDataParaDataHora($rgDataEmissao, true);
            if ($normalizado === null) {
                return null;
            }
            $data = new DataHora($normalizado);

            return $data->dataCompleta();
        }

        return null;
    }

    // Modificador ->rg_data_emissao
    public function setRgDataEmissaoAttribute($value)
    {
        $valor = self::normalizarDataParaDataHora($value, true);
        if ($valor === null || $valor === '') {
            $this->attributes['rg_data_emissao'] = null;

            return;
        }
        $data = new DataHora($valor);
        $this->attributes['rg_data_emissao'] = $data->dataInsert();
    }

    /**
     * Converte string de data para formato aceito por DataHora (Y-m-d ou d/m/Y).
     * Corrige formato yyyy-d-m (ex.: 1994-29-7) para Y-m-d.
     *
     * @param  mixed  $valor
     */
    public static function normalizarDataParaDataHora($valor, bool $opcional = false): ?string
    {
        $v = $valor === null || $valor === '' ? '' : trim((string) $valor);
        if ($v === '') {
            return $opcional ? null : '';
        }
        if (preg_match('/^(\d{4})\D+(\d{1,2})\D+(\d{1,2})$/', $v, $m)) {
            $ano = (int) $m[1];
            $a = (int) $m[2];
            $b = (int) $m[3];
            if ($a >= 1 && $a <= 12 && $b >= 1 && $b <= 31 && checkdate($a, $b, $ano)) {
                return sprintf('%04d-%02d-%02d', $ano, $a, $b);
            }
            if ($b >= 1 && $b <= 12 && $a >= 1 && $a <= 31 && checkdate($b, $a, $ano)) {
                return sprintf('%04d-%02d-%02d', $ano, $b, $a);
            }
        }
        if (preg_match('/^(\d{1,2})\D+(\d{1,2})\D+(\d{4})$/', $v, $m)) {
            $dia = (int) $m[1];
            $mes = (int) $m[2];
            $ano = (int) $m[3];
            if ($mes >= 1 && $mes <= 12 && $dia >= 1 && $dia <= 31 && checkdate($mes, $dia, $ano)) {
                return sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
            }
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return $v;
        }

        return $opcional ? null : $v;
    }

    public function getEnderecoCompletoAttribute()
    {
        $endereco = $this->attributes['logradouro'] ?? null;
        $cep = $this->attributes['cep'] ?? null;
        $numero = $this->attributes['end_numero'] ?? '';
        $complemento = $this->attributes['complemento'] ?? null;
        $bairro = $this->attributes['bairro'] ?? null;
        $municipio = $this->attributes['municipio'] ?? null;
        $uf = $this->attributes['uf'] ?? null;

        if (empty($endereco) || empty($cep) || empty($bairro) || empty($municipio) || empty($uf)) {
            return null;
        }

        $numero = $numero === '' ? 'S/N' : $numero;

        if ($complemento) {
            $endereco_completo = "{$endereco}, {$complemento}, {$numero}, {$cep}, {$bairro}, {$municipio} / {$uf}.";
        } else {
            $endereco_completo = "{$endereco}, {$numero}, {$cep}, {$bairro}, {$municipio} / {$uf}.";
        }

        return $endereco_completo;
    }

    /** @return HasMany<CurriculoQualificacao, $this> */
    public function Qualificacoes()
    {
        return $this->hasMany(CurriculoQualificacao::class, 'curriculo_id', 'id');
    }

    /** @return HasMany<UsuarioDependente, $this> */
    public function Dependentes()
    {
        return $this->hasMany(UsuarioDependente::class, 'user_id', 'id');
    }

    //   Novo Relacionamento
    /** @return HasOne<User, $this> */
    public function Pessoa()
    {
        return $this->hasOne(User::class, 'id', 'id');
    }

    /** @return HasMany<CurriculoExperiencia, $this> */
    public function Experiencias()
    {
        return $this->hasMany(CurriculoExperiencia::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<Vaga, $this> */
    public function Vaga()
    {
        return $this->hasOne(Vaga::class, 'id', 'vaga_pretendida');
    }

    /** @return HasOne<VagasAbertas, $this> */
    public function VagaAberta()
    {
        return $this->hasOne(VagasAbertas::class, 'id', 'vaga_pretendida');
    }

    /** @return HasOne<Escolaridade, $this> */
    public function Formacao()
    {
        return $this->hasOne(Escolaridade::class, 'id', 'formacao');
    }

    /** @return HasOne<Escolaridade, $this> */
    public function Escolaridade()
    {
        return $this->hasOne(Escolaridade::class, 'id', 'formacao');
    }

    /** @return HasMany<TelefoneCurriculo, $this> */
    public function Telefones()
    {
        return $this->hasMany(TelefoneCurriculo::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<TelefoneCurriculo, $this> */
    public function TelPrincipal()
    {
        return $this->hasOne(TelefoneCurriculo::class, 'curriculo_id', 'id')->where('principal', true);
    }

    /** @return HasOne<TelefoneCurriculo, $this> */
    public function TelWhatsappPrincipal()
    {
        return $this->hasOne(TelefoneCurriculo::class, 'curriculo_id', 'id')
            ->where('principal', true)
            ->where('tipo', TelefoneCurriculo::TIPO_WHATS);
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function AnexosCpfRg()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('anexoscpfrg');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function ComprovanteEnd()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('comprovante_end');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function CtpsFrente()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('ctps_frente');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function CtpsVerso()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('ctps_verso');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Antecedentes()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('antecedentes');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function TituloEleitor()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('titulo_eleitor');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function CertificadoReservista()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('certificado_reservista');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function PisRescisao()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('pis_rescisao');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function CertificadoEscolaridade()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('certificado_escolaridade');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function ContaBanco()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('conta_banco');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function CartaSindicato()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('carta_sindicato');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function CarteiraVacina()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('carteira_vacina');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function RgcpfFilho()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('rgcpf_filho');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function CartaoVacinaFilho()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('cartao_vacina_filho');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function DeclaracaoEscolarFilho()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('declaracao_escolar_filho');
    }

    /** @return HasOne<User, $this> */
    public function Usuario()
    {
        return $this->hasOne(User::class, 'id', 'usuario_lido');
    }

    /** @return HasOne<FeedbackCurriculo, $this> */
    public function FeedBack()
    {
        return $this->hasOne(FeedbackCurriculo::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<Municipio, $this> */
    public function Cidade()
    {
        return $this->hasOne(Municipio::class, 'id', 'municipio_id');
    }

    /** @return HasOne<CurriculoAtualizacao, $this> */
    public function Atualizacao()
    {
        return $this->hasOne(CurriculoAtualizacao::class, 'curriculo_id', 'id')->orderByDesc('updated_at');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function Anexo()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->withPivot(['tipo']);
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function FotoTres()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->withPivot(['tipo'])->whereTipo('foto3x4');
    }

    /** @return HasOne<NotificacaoWhats, $this> */
    public function WhatsAppNotificacao()
    {
        return $this->hasOne(NotificacaoWhats::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<ParecerRh, $this> */
    public function ParecerRh()
    {
        return $this->hasOne(ParecerRh::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<ParecerEntrevistaTecnica, $this> */
    public function ParecerTecnica()
    {
        return $this->hasOne(ParecerEntrevistaTecnica::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<ParecerRota, $this> */
    public function ParecerRota()
    {
        return $this->hasOne(ParecerRota::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<ParecerTestePratico, $this> */
    public function ParecerTeste()
    {
        return $this->hasOne(ParecerTestePratico::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<Treinamento, $this> */
    public function Treinamentos()
    {
        return $this->hasOne(Treinamento::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<ParabensEnviado, $this> */
    public function Parabens()
    {
        return $this->hasOne(ParabensEnviado::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<User, $this> */
    public function User()
    {
        return $this->hasOne(User::class, 'id', 'id');
    }

    /** @return HasMany<EmailPreAdmissao, $this> */
    public function EmailsPreAdmissao()
    {
        return $this->hasMany(EmailPreAdmissao::class, 'curriculo_id', 'id');
    }

    /** @return HasOne<CartaOferta, $this> */
    public function CartaOferta()
    {
        return $this->hasOne(CartaOferta::class, 'curriculo_id', 'id');
    }

    /** @return BelongsToMany<Arquivo, $this> */
    public function CartaOfertaArquivo()
    {
        return $this->belongsToMany(Arquivo::class, 'documentos_curriculos', 'curriculo_id', 'arquivo_id')->whereTipo('carta_oferta');
    }

    public static function getTelPrincipal($curriculo_id, $mostraTipo = true): ?string
    {
        $TelPrincipal = TelefoneCurriculo::whereCurriculoId($curriculo_id)->wherePrincipal(true)->first();
        $tipo = '';
        if ($TelPrincipal && $mostraTipo) {
            $tipo = " ({$TelPrincipal->tipo})";
        }

        return $TelPrincipal ? $TelPrincipal->numero.$tipo : null;
    }

    // Scopo de ClienteID (Empresa)
    protected static function booted()
    {
        static::updating(function ($model) {
            $model->User->find($model->id)->update([
                'nome' => $model->nome,
                'login' => $model->email,
            ]);
        });

        static::addGlobalScope(new ScopeEmpresa);
    }
}
