<?php

namespace App\Models;
use Spatie\Activitylog\Traits\LogsActivity;
use App\Models\Concerns\HasActivitylogOptions;
use Spatie\Activitylog\Models\Activity;

use Auth;
use finfo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Intervention\Image\ImageManagerStatic as Image;

/**
 * App\Models\Arquivo
 *
 * @property int $id
 * @property int|null $quem_enviou
 * @property string $nome
 * @property bool $imagem
 * @property string|null $layout
 * @property string $extensao
 * @property string $file
 * @property string|null $thumb
 * @property int $bytes
 * @property bool $temporario
 * @property string|null $chave
 * @property string|null $disco
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $url
 * @property-read string $url_delete
 * @property-read string $url_download
 * @property-read string $url_thumb
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo query()
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereBytes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereChave($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereDisco($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereExtensao($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereFile($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereImagem($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereLayout($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereNome($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereQuemEnviou($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereTemporario($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereThumb($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Arquivo whereUpdatedAt($value)
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Activity> $activities
 * @property-read int|null $activities_count
 * @mixin \Eloquent
 */
class Arquivo extends Model
{

    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'Arquivo';
    protected $table = 'arquivos';

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->descricao = '';
    }

    protected $fillable = [
        'quem_enviou',
        'nome',
        'imagem',
        'layout',
        'extensao',
        'file',
        'thumb',
        'bytes',
        'temporario',
        'chave',
        'disco',
        'created_at',
        'updated_at',
    ];
    protected $casts = [
        'id' => 'int',
        'quem_enviou' => 'int', //user_id que enviou
        'nome' => 'string', // ou titulo
        'imagem' => 'boolean',
        'layout' => 'string',
        'extensao' => 'string',
        'file' => 'string',
        'thumb' => 'string',
        'bytes' => 'int',
        'temporario' => 'boolean',
        'chave' => 'string',
        'disco' => 'string',
        'created_at' => 'datetime:d/m/Y H:i:s',
        'updated_at' => 'datetime:d/m/Y H:i:s',
    ];
    public $timestamps = true;

    protected $appends = ['url', 'urlThumb', 'urlDownload', 'urlDelete'];

    // MIME_TYPE ARQUIVOS
    const MIME_GIF = "image/gif";
    const MIME_JPG = "image/jpg";
    const MIME_JPEG = "image/jpeg";
    const MIME_PNG = "image/png";
    const MIME_WEBP = "image/webp";
    const MIME_PDF = "application/pdf";
    const MIME_DOCX = "application/vnd.openxmlformats-officedocument.wordprocessingml.document";
    const MIME_DOC = "application/msword";
    const MIME_XLS = "application/vnd.ms-excel";
    const MIME_XLSX = "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet";
    const MIME_PPT = "application/vnd.ms-powerpoint";
    const MIME_PPTX = "application/vnd.openxmlformats-officedocument.presentationml.presentation";
    const MIME_PPS = "application/vnd.ms-powerpoint";
    const MIME_PPSX = "application/vnd.openxmlformats-officedocument.presentationml.slideshow";
    const MIME_TXT = "text/plain";
    const MIME_CSV = "text/csv";
    const MIME_CSV2 = "text/comma-separated-values";
    const MIME_CSV3 = "application/csv";
    const MIME_MD = "text/markdown";
    const MIME_MD2 = "text/x-markdown";
    const MIME_MP3 = "audio/mpeg";
    const MIME_MP3B = "audio/mpeg3";
    const MIME_MP3C = "audio/x-mpeg-3";
    const MIME_MP3D = "audio/mp3";
    const MIME_MP4 = "video/mp4";
    const MIME_MP4B = "application/mp4";
    const MIME_MP4C = "video/x-m4v";
    const MIME_EPS = "application/postscript";
    const MIME_EPS2 = "application/eps";
    const MIME_EPS3 = "image/x-eps";
    const MIME_EPS4 = "application/x-eps";
    const MIME_AI = "application/illustrator";
    const MIME_AI2 = "application/vnd.adobe.illustrator";
    const MIME_PSD = "image/vnd.adobe.photoshop";
    const MIME_PSD2 = "image/x-photoshop";
    const MIME_PSD3 = "application/x-photoshop";
    const MIME_PSD4 = "application/photoshop";
    const MIME_RAR = "application/x-rar-compressed";
    const MIME_RAR2 = "application/x-rar";
    const MIME_RAR3 = "application/vnd.rar";
    const MIME_ZIP = "application/zip";
    const MIME_ZIP2 = "application/octet-stream";
    const MIME_ZIP3 = "application/x-zip-compressed";

    const MIMEAPENASIMAGENS = [
        self::MIME_JPG,
        self::MIME_JPEG,
        self::MIME_GIF,
        self::MIME_PNG,
        self::MIME_WEBP,
    ];

    const MIMEAPENASIMAGENSPDF = [
        self::MIME_JPG,
        self::MIME_JPEG,
        self::MIME_GIF,
        self::MIME_PNG,
        self::MIME_WEBP,
        self::MIME_PDF,
    ];

    const MIMEAPENASDOCUMENTOS = [
        self::MIME_PDF,
        self::MIME_DOCX,
        self::MIME_DOC,
        self::MIME_XLS,
        self::MIME_XLSX,
        self::MIME_PPT,
        self::MIME_PPTX,
        self::MIME_PPS,
        self::MIME_PPSX,
    ];

    const MIMEAPENASDOCIMGPDF = [
        self::MIME_PDF,
        self::MIME_DOCX,
        self::MIME_DOC,
        self::MIME_XLS,
        self::MIME_XLSX,
        self::MIME_PPT,
        self::MIME_PPTX,
        self::MIME_PPS,
        self::MIME_PPSX,
        self::MIME_JPG,
        self::MIME_JPEG,
        self::MIME_GIF,
        self::MIME_PNG,
        self::MIME_WEBP,
    ];

    /** Anexos FAT da carteira: Word, PDF e imagens (máx. 5 no upload). */
    const MIMEFAT = [
        self::MIME_PDF,
        self::MIME_DOCX,
        self::MIME_DOC,
        self::MIME_JPG,
        self::MIME_JPEG,
        self::MIME_GIF,
        self::MIME_PNG,
        self::MIME_WEBP,
    ];

    /** Anexos do Weekly Report: imagens, PDF, Word, Excel, PowerPoint, ZIP e RAR */
    const MIMEWEEKLYREPORT = [
        self::MIME_JPG,
        self::MIME_JPEG,
        self::MIME_GIF,
        self::MIME_PNG,
        self::MIME_WEBP,
        self::MIME_PDF,
        self::MIME_DOC,
        self::MIME_DOCX,
        self::MIME_XLS,
        self::MIME_XLSX,
        self::MIME_PPT,
        self::MIME_PPTX,
        self::MIME_PPS,
        self::MIME_PPSX,
        self::MIME_ZIP,
        self::MIME_ZIP3,
        self::MIME_RAR,
        self::MIME_RAR2,
        self::MIME_RAR3,
    ];

    const MIMESTODOS = [
        self::MIME_GIF,
        self::MIME_JPG,
        self::MIME_JPEG,
        self::MIME_PNG,
        self::MIME_WEBP,
        self::MIME_PDF,
        self::MIME_DOCX,
        self::MIME_DOC,
        self::MIME_XLS,
        self::MIME_XLSX,
        self::MIME_PPT,
        self::MIME_PPTX,
        self::MIME_PPS,
        self::MIME_PPSX,
        self::MIME_TXT,
        self::MIME_CSV,
        self::MIME_CSV2,
        self::MIME_CSV3,
        self::MIME_MD,
        self::MIME_MD2,
        self::MIME_MP3,
        self::MIME_MP3B,
        self::MIME_MP3C,
        self::MIME_MP3D,
        self::MIME_MP4,
        self::MIME_MP4B,
        self::MIME_MP4C,
        self::MIME_EPS,
        self::MIME_EPS2,
        self::MIME_EPS3,
        self::MIME_EPS4,
        self::MIME_AI,
        self::MIME_AI2,
        self::MIME_PSD,
        self::MIME_PSD2,
        self::MIME_PSD3,
        self::MIME_PSD4,
        self::MIME_RAR,
        self::MIME_RAR2,
        self::MIME_RAR3,
        self::MIME_ZIP,
        self::MIME_ZIP2,
        self::MIME_ZIP3,
    ];

    /** MIME types de executáveis / instaladores bloqueados no Cloud */
    const MIMESEXECUTAVEIS = [
        'application/x-msdownload',
        'application/x-msdos-program',
        'application/x-ms-installer',
        'application/x-msi',
        'application/vnd.microsoft.portable-executable',
        'application/x-dosexec',
        'application/x-executable',
        'application/x-sharedlib',
        'application/x-mach-binary',
        'application/x-sh',
        'application/x-shellscript',
        'application/x-csh',
        'application/java-archive',
        'application/x-java-archive',
        'application/x-debian-package',
        'application/vnd.debian.binary-package',
        'application/x-rpm',
        'application/vnd.android.package-archive',
        'application/x-apple-diskimage',
        'application/x-ms-shortcut',
        'application/hta',
    ];

    /** Extensões de executáveis / instaladores bloqueadas no Cloud */
    const EXTENSOESEXECUTAVEIS = [
        'exe', 'bat', 'cmd', 'com', 'msi', 'msp', 'scr', 'pif', 'cpl', 'msc',
        'dll', 'sys', 'drv', 'ocx',
        'vbs', 'vbe', 'js', 'jse', 'wsf', 'wsh', 'ws', 'ps1', 'psm1', 'psd1',
        'sh', 'bash', 'csh', 'ksh', 'run',
        'jar', 'app', 'deb', 'rpm', 'apk', 'dmg', 'pkg',
        'reg', 'hta', 'inf', 'lnk', 'scf', 'action', 'command', 'workflow',
    ];

    /**
     * Indica se o arquivo é executável/instalador (bloqueado no Cloud).
     * Valida por extensão e por MIME (octet-stream sozinho não bloqueia).
     */
    public static function ehExecutavel(?string $mimeType, ?string $nomeArquivo): bool
    {
        $ext = strtolower(pathinfo((string) $nomeArquivo, PATHINFO_EXTENSION));
        if ($ext !== '' && in_array($ext, self::EXTENSOESEXECUTAVEIS, true)) {
            return true;
        }

        $mime = strtolower(trim((string) $mimeType));
        if ($mime === '' || $mime === self::MIME_ZIP2) {
            return false;
        }

        return in_array($mime, self::MIMESEXECUTAVEIS, true);
    }

    public static function permitidoNoCloud(?string $mimeType, ?string $nomeArquivo): bool
    {
        return !self::ehExecutavel($mimeType, $nomeArquivo);
    }

    const S3 = 's3';
    const DISCO_CLOUD = 'disco-cloud';
    const DISCO_FOTOCURRICULO = 'disco-fotocurriculo';
    const DISCO_CLIENTE = 'disco-cliente';
    const DISCO_PROSPECT = 'disco-prospect';
    const DISCO_FORNECEDOR = 'disco-fornecedor';
    const DISCO_SERVICO_FORNECEDOR = 'disco-servicofornecedor';
    const DISCO_OCORRENCIA = 'disco-ocorrencia';
    const DISCO_TREINAMENTO = 'disco-treinamento';
    const DISCO_CIH = 'evidencia-cih';
    const DISCO_MEDIDAS = 'evidencia-medidas';
    const DISCO_DOCUMENTOS_PRE_ADMISSAO = 'disco-documentospreadmissao';
    const DISCO_DOSSIE = 'disco-dossie';
    const DISCO_TREINAMENTO_LISTA_PRESENCA = 'listapresenca';
    const DISCO_REQUISICAO_VAGA = 'requisicao-vaga';
    const DISCO_PUBLICO = 'public';
    const DISCO_PONTO_ELETRONICO = 'disco-ponto-eletronico';
    const DISCO_PERFIL_USUARIO = 'disco-perfil-usuario';
    const DISCO_WEEKLY_REPORT = 'disco-weekly-report';
    const DISCO_EXCEL = 'disco-excel';
    const DISCO_EXAMES = 'disco-exames';
    const DISCO_AFASTAMENTO = 'disco-afastamento';
    const DISCO_CONTROLE_EXAMES_RESULTADO = 'disco-controle-exames-resultado';
    const DISCO_DOCUMENTO_CONTRATO = 'disco-documento-contrato';
    const DISCO_DOCUMENTO_EMPRESA = 'disco-documento-empresa';
    const DISCO_DOCUMENTO_SSMA = 'disco-documento-ssma';
    const DISCO_MOVIMENTACAO = 'disco-movimentacao';
    const DISCO_ASSINATURA = 'disco-assinatura';
    const DISCO_EXPORTACAO = 'disco-exportacao';
    const DISCO_DOCUMENTO_ASSINATURA = 'disco-documento-assinatura';

    const LISTAGEM_DISCOS = [
        self::DISCO_CLOUD,
        self::DISCO_FOTOCURRICULO,
        self::DISCO_CLIENTE,
        self::DISCO_PROSPECT,
        self::DISCO_FORNECEDOR,
        self::DISCO_SERVICO_FORNECEDOR,
        self::DISCO_OCORRENCIA,
        self::DISCO_TREINAMENTO,
        self::DISCO_CIH,
        self::DISCO_MEDIDAS,
        self::DISCO_DOCUMENTOS_PRE_ADMISSAO,
        self::DISCO_DOSSIE,
        self::DISCO_TREINAMENTO_LISTA_PRESENCA,
        self::DISCO_REQUISICAO_VAGA,
        self::DISCO_PUBLICO,
        self::DISCO_PONTO_ELETRONICO,
        self::DISCO_PERFIL_USUARIO,
        // DISCO_WEEKLY_REPORT: URLs nested via WeeklyReportAnexoUrls (rota flat /anexo removida)
        self::DISCO_EXCEL,
        self::DISCO_EXAMES,
        self::DISCO_AFASTAMENTO,
        self::DISCO_CONTROLE_EXAMES_RESULTADO,
        self::DISCO_DOCUMENTO_CONTRATO,
        self::DISCO_DOCUMENTO_EMPRESA,
        self::DISCO_DOCUMENTO_SSMA,
        self::DISCO_MOVIMENTACAO,
        self::DISCO_ASSINATURA,
        self::DISCO_EXPORTACAO,
        self::DISCO_DOCUMENTO_ASSINATURA,
    ];

    /**
     * TTL (minutos) das URLs assinadas (Cloud / FAT treinamento).
     */
    public const CLOUD_URL_ASSINADA_MINUTOS = 60;

    /** @var bool|null cache por instância: FAT vinculada a treinamento_vencimento */
    protected ?bool $ehFatTreinamentoCache = null;

    /**
     * Gera URL assinada relativa (estável atrás de proxy/CDN; não depende de APP_URL/host).
     */
    protected function urlAssinadaCloud(string $routeName, string $arquivo): string
    {
        return URL::temporarySignedRoute(
            $routeName,
            now()->addMinutes(self::CLOUD_URL_ASSINADA_MINUTOS),
            ['arquivo' => $arquivo],
            absolute: false
        );
    }

    /**
     * URL assinada (60 min) dos anexos de pré-admissão/carta oferta. `$acao`: show, download ou delete.
     * A rota ainda confere quem está acessando (AnexoPreAdmissaoAcessoService).
     */
    public static function urlAssinadaPreAdmissao(string $acao, string $arquivo): string
    {
        return URL::temporarySignedRoute(
            'documentospreadmissao.documentos.anexo-' . $acao,
            now()->addMinutes(self::CLOUD_URL_ASSINADA_MINUTOS),
            ['arquivo' => $arquivo],
            absolute: false
        );
    }

    /**
     * FAT de treinamento: disco próprio ou legado ainda marcado como disco-cloud.
     */
    protected function usaRotasAssinadasTreinamento(): bool
    {
        if ($this->disco === self::DISCO_TREINAMENTO) {
            return true;
        }

        if ($this->disco !== self::DISCO_CLOUD || !$this->id) {
            return false;
        }

        if ($this->ehFatTreinamentoCache === null) {
            $this->ehFatTreinamentoCache = DB::table('treinamento_vencimento')
                ->where('arquivo_id', $this->id)
                ->exists();
        }

        return $this->ehFatTreinamentoCache;
    }

    /**
     * @return string
     */
    public function getUrlAttribute()
    {
        if ($this->usaRotasAssinadasTreinamento() && $this->file) {
            return $this->urlAssinadaCloud('g.treinamentos.treinamento.anexo-show', $this->file);
        }

        if ($this->disco === self::DISCO_CLOUD && $this->file) {
            return $this->urlAssinadaCloud('g.cloud.anexo-show', $this->file);
        }

        if ($this->disco === self::DISCO_DOCUMENTO_ASSINATURA && $this->file) {
            return $this->urlAssinadaCloud('g.administracao.documento-assinatura.anexo-show', $this->file);
        }

        if ($this->disco === self::DISCO_DOCUMENTOS_PRE_ADMISSAO && $this->file) {
            return self::urlAssinadaPreAdmissao('show', $this->file);
        }

        if (in_array($this->disco, self::LISTAGEM_DISCOS)) {
            return config('filesystems.disks.' . $this->disco . '.urlShow') . "/{$this->file}";
        }
        return "";
    }

    /**
     * @return string
     */
    public function getUrlThumbAttribute()
    {
        if ($this->usaRotasAssinadasTreinamento()) {
            $path = ($this->imagem && $this->thumb) ? $this->thumb : $this->file;
            if (!$path) {
                return '';
            }

            return $this->urlAssinadaCloud('g.treinamentos.treinamento.anexo-show', $path);
        }

        if ($this->disco === self::DISCO_CLOUD) {
            $path = ($this->imagem && $this->thumb) ? $this->thumb : $this->file;
            if (!$path) {
                return '';
            }

            return $this->urlAssinadaCloud('g.cloud.anexo-show', $path);
        }

        if ($this->disco === self::DISCO_DOCUMENTOS_PRE_ADMISSAO) {
            $path = ($this->imagem && $this->thumb) ? $this->thumb : $this->file;

            return $path ? self::urlAssinadaPreAdmissao('show', $path) : '';
        }

        if (in_array($this->disco, self::LISTAGEM_DISCOS)) {
            $path = ($this->imagem && $this->thumb) ? $this->thumb : $this->file;
            return config('filesystems.disks.' . $this->disco . '.urlThumb') . "/{$path}";
        }
        return "";
    }

    /**
     * @return string
     */
    public function getUrlDownloadAttribute()
    {
        if ($this->usaRotasAssinadasTreinamento() && $this->file) {
            return $this->urlAssinadaCloud('g.treinamentos.treinamento.anexo-download', $this->file);
        }

        if ($this->disco === self::DISCO_CLOUD && $this->file) {
            return $this->urlAssinadaCloud('g.cloud.anexo-download', $this->file);
        }

        if ($this->disco === self::DISCO_DOCUMENTO_ASSINATURA && $this->file) {
            return $this->urlAssinadaCloud('g.administracao.documento-assinatura.anexo-download', $this->file);
        }

        if ($this->disco === self::DISCO_DOCUMENTOS_PRE_ADMISSAO && $this->file) {
            return self::urlAssinadaPreAdmissao('download', $this->file);
        }

        if (in_array($this->disco, self::LISTAGEM_DISCOS)) {
            return config('filesystems.disks.' . $this->disco . '.urlDownload') . "/{$this->file}";
        }
        return "";
    }

    /**
     * @return string
     */
    public function getUrlDeleteAttribute()
    {
        if ($this->usaRotasAssinadasTreinamento() && $this->file) {
            return $this->urlAssinadaCloud('g.treinamentos.treinamento.anexo-delete', $this->file);
        }

        if ($this->disco === self::DISCO_CLOUD && $this->file) {
            return $this->urlAssinadaCloud('g.cloud.anexo-delete', $this->file);
        }

        if ($this->disco === self::DISCO_DOCUMENTOS_PRE_ADMISSAO && $this->file) {
            return self::urlAssinadaPreAdmissao('delete', $this->file);
        }

        if (in_array($this->disco, self::LISTAGEM_DISCOS)) {
            return config('filesystems.disks.' . $this->disco . '.urlDelete') . "/{$this->file}";
        }
        return "";
    }

    /**
     * @param $path
     * @return mixed|string
     */
    public static function getMimeType($path)
    {
        $file = $path;
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file);
        $partes = explode('; ', $mime);
        return $partes[0];
    }

    /**
     * @param $nome
     * @return string
     */
    public static function gerarNomeFoto($nome)
    {
        $partes = explode('.', $nome);
        return $partes[0] . '_g.' . $partes[1]; // nome_g.jpg por exemplo
    }

    /**
     * @param $nome
     * @return string
     */
    public static function gerarNomeThumb($nome)
    {
        $partes = explode('.', $nome);
        return $partes[0] . '_p.' . $partes[1]; // nome_p.jpg por exemplo
    }

    /**
     * @param $nome
     * @return mixed|string
     */
    public static function pegarNomeArquivo($nome)
    {
        $partes = explode('.', $nome);
        return $partes[0];
    }

    /**
     * @param $path
     * @return array
     */
    public static function pegarDimensoes($path)
    {
        $tamanhos = getimagesize($path);
        return [
            'largura' => $tamanhos[0],
            'altura' => $tamanhos[1],
        ];
    }

    /**
     * @param $path
     * @return bool
     */
    public static function seForImagem($path)
    {
        $mime = mime_content_type($path);

        $tipo = substr($mime, 0, 5);
        if ($tipo == "image") {
            return true;
        } else {
            return false;
        }

    }

    /**
     * @param $path
     * @return string
     */
    public static function pegarLayout($path)
    {
        if (self::seForImagem($path)) {
            $largura = Arquivo::pegarDimensoes($path)['largura'];
            $altura = Arquivo::pegarDimensoes($path)['altura'];
        }
        if ($largura == -1 || $altura == -1) {
            return "";
        }
        if ($largura > $altura) {
            return "paisagem";
        }
        if ($largura < $altura) {
            return "retrato";
        }
        if ($largura == $altura) {
            return "quadrado";
        }
    }

    /**
     * @param $path
     * @return false|mixed
     */
    public static function maiorComprimento($path)
    {
        if (self::seForImagem($path)) {
            $largura = self::pegarDimensoes($path)['largura'];
            $altura = self::pegarDimensoes($path)['altura'];
            return max($largura, $altura);
        }
        return false;
    }

    /**
     * @param $path
     * @param $novaLargura
     * @return array
     */
    public static function calculaLaguraAlturaProporcional($path, $novaLargura)
    {
        $largura = self::pegarDimensoes($path)['largura'];
        $altura = self::pegarDimensoes($path)['altura'];

        if ($largura > $altura) {
            $nova_largura = $novaLargura;
            $nova_altura = ($altura * $novaLargura) / $largura;
        } else {

            $nova_largura = ($largura * $novaLargura) / $altura;
            $nova_altura = $novaLargura;
        }

        return [
            'largura' => floor($nova_largura),
            'altura' => floor($nova_altura),
        ];
    }

    /**
     * @param Request $request
     * @param $nomePost
     * @param $nomeDisco
     * @return Arquivo
     */
    public static function gravaArquivoCliente(Request $request, $nomePost, $nomeDisco): Arquivo
    {
        //Dados do arquivo
        $path = $request->file($nomePost)->path();
        $nome = Arquivo::pegarNomeArquivo($request->file($nomePost)->getClientOriginalName());
        $bytes = $request->file($nomePost)->getSize();
        $extensao = $request->file($nomePost)->extension(); // sem ponto
        $imagem = Arquivo::seForImagem($path);
        $largura = null;
        $altura = null;
        if ($imagem) {
            $largura = Arquivo::pegarDimensoes($path)['largura'];
            $altura = Arquivo::pegarDimensoes($path)['altura'];
        }

        $nomeDoArquivo = $request->file($nomePost)->store(null, $nomeDisco); // grava o arquivo direto do request
        //Se for Arquivo de imagem fazer dois arquivos
        if ($imagem) {
            $pathOriginal = Storage::disk($nomeDisco)->path($nomeDoArquivo);

            $thumb_path = Storage::disk($nomeDisco)->path(Arquivo::gerarNomeThumb($nomeDoArquivo));
            $fotoGrande_path = Storage::disk($nomeDisco)->path(Arquivo::gerarNomeFoto($nomeDoArquivo));

            //Thumb
            $novas = Arquivo::calculaLaguraAlturaProporcional($pathOriginal, 200);
            Image::make($pathOriginal)->resize($novas['largura'], $novas['altura'])->save($thumb_path);

            //Grande
            $tamanhoFinal = Arquivo::maiorComprimento($pathOriginal) > 300 ? 300 : Arquivo::maiorComprimento($pathOriginal);
            $novas = Arquivo::calculaLaguraAlturaProporcional($pathOriginal, $tamanhoFinal);
            Image::make($pathOriginal)->resize($novas['largura'], $novas['altura'])->save($fotoGrande_path);

            Storage::disk($nomeDisco)->delete($nomeDoArquivo);//apagar o original
        }

        //Salvando no banco
        if ($imagem) {
            $dados = [
                'quem_enviou' => Auth::id(), //user_id que enviou
                'nome' => $nome, // ou titulo
                'imagem' => true,
                'layout' => self::pegarLayout($fotoGrande_path),
                'extensao' => "." . $extensao,
                'file' => Arquivo::gerarNomeFoto($nomeDoArquivo),
                'thumb' => Arquivo::gerarNomeThumb($nomeDoArquivo),
                'bytes' => $bytes,
                'temporario' => true,
                'chave' => $request->get('chave'),
                'disco' => $nomeDisco
            ];

        } else {
            $dados = [
                'quem_enviou' => Auth::id(), //user_id que enviou
                'nome' => $nome, // ou titulo
                'imagem' => false,
                'layout' => null,
                'extensao' => "." . $extensao,
                'file' => $nomeDoArquivo,
                'thumb' => null,
                'bytes' => $bytes,
                'temporario' => true,
                'chave' => $request->get('chave'),
                'disco' => $nomeDisco
            ];
        }

        $model = self::create($dados);
        return $model;
    }

    /**
     * @param Request $request
     * @param $nomePost
     * @param $nomeDisco
     * @return Arquivo
     */
    public static function gravaArquivo(Request $request, $nomePost, $nomeDisco): Arquivo
    {
        //Dados do arquivo
        $path = $request->file($nomePost)->path();
        $nome = Arquivo::pegarNomeArquivo($request->file($nomePost)->getClientOriginalName());
        $bytes = $request->file($nomePost)->getSize();
        $extensao = $request->file($nomePost)->extension(); // sem ponto
        $imagem = Arquivo::seForImagem($path);

        $nomeDoArquivo = $request->file($nomePost)->store(null, $nomeDisco); // grava o arquivo direto do request

        //Se for Arquivo de imagem fazer dois arquivos
        if ($imagem) {
            $file = $request->file($nomePost);
            //Imagem Grande
            $imgGrande = Image::make($file);
            $tamanhoFinal = Arquivo::maiorComprimento($file->path()) > 800 ? 800 : Arquivo::maiorComprimento($file->path());
            $tamanhoReal = Arquivo::calculaLaguraAlturaProporcional($file, $tamanhoFinal);
            $imgG = $imgGrande->resize($tamanhoReal['largura'], $tamanhoReal['altura'])->stream()->detach();
            Storage::disk($nomeDisco)->put($nomeDoArquivo, $imgG);

            //Thumb
            $imgThumb = Image::make($file);
            $nomeArquivoThumb = Arquivo::gerarNomeThumb($nomeDoArquivo);
            $tamanhoThumb = Arquivo::calculaLaguraAlturaProporcional($file, 200);

            $thumb = $imgThumb->resize($tamanhoThumb['largura'], $tamanhoThumb['altura'])->stream()->detach();
            Storage::disk($nomeDisco)->put($nomeArquivoThumb, $thumb);
        }

        $dados = [
            'quem_enviou' => auth()->id(),
            'nome' => $nome,
            'imagem' => $imagem,
            'layout' => $imagem ? self::pegarLayout($file->path()) : null,
            'extensao' => "." . $extensao,
            'file' => $nomeDoArquivo,
            'thumb' => $imagem ? $nomeArquivoThumb : null,
            'bytes' => $bytes,
            'temporario' => true,
            'chave' => $request->get('chave'),
            'disco' => $nomeDisco,
        ];

        $model = self::create($dados);
        return $model;
    }

    /**
     * @param Request $request
     * @param $nomePost
     * @param $nomeDisco
     * @return Arquivo
     */
    public static function gravaArquivoReal(Request $request, $nomePost, $nomeDisco): Arquivo
    {
        //Dados do arquivo
        $path = $request->file($nomePost)->path();
        $nome = Arquivo::pegarNomeArquivo($request->file($nomePost)->getClientOriginalName());
        $bytes = $request->file($nomePost)->getSize();
        $extensao = $request->file($nomePost)->extension(); // sem ponto
        $imagem = Arquivo::seForImagem($path);

        $nomeDoArquivo = $request->file($nomePost)->store(null, $nomeDisco); // grava o arquivo direto do request

        if ($imagem) {
            $file = $request->file($nomePost);
            //Thumb
            $imgThumb = Image::make($file);
            $nomeArquivoThumb = Arquivo::gerarNomeThumb($nomeDoArquivo);
            $tamanhoThumb = Arquivo::calculaLaguraAlturaProporcional($file, 100);

            $thumb = $imgThumb->resize($tamanhoThumb['largura'], $tamanhoThumb['altura'])->stream()->detach();
            Storage::disk($nomeDisco)->put($nomeArquivoThumb, $thumb);
        }

        $dados = [
            'quem_enviou' => auth()->id(),
            'nome' => $nome,
            'imagem' => $imagem,
            'layout' => $imagem ? self::pegarLayout($file->path()) : null,
            'extensao' => "." . $extensao,
            'file' => $nomeDoArquivo,
            'thumb' => $imagem ? $nomeArquivoThumb : null,
            'bytes' => $bytes,
            'temporario' => true,
            'chave' => $request->get('chave'),
            'disco' => $nomeDisco,
        ];

        $model = self::create($dados);
        return $model;

    }

    public function pertenceAEmpresa(int $empresaId): bool
    {
        if ($this->quem_enviou !== null) {
            $donoEmpresaId = User::withoutGlobalScopes()
                ->whereKey($this->quem_enviou)
                ->value('empresa_id');

            if ($donoEmpresaId !== null) {
                return (int) $donoEmpresaId === $empresaId;
            }
        }

        if ($this->disco === self::DISCO_DOCUMENTO_ASSINATURA) {
            return \App\Models\DocumentoParaAssinatura::withoutGlobalScopes()
                ->where('empresa_id', $empresaId)
                ->where(function ($q) {
                    $q->where('arquivo_id', $this->id)
                        ->orWhere('arquivo_assinado_id', $this->id);
                })
                ->exists();
        }

        return false;
    }

    public static function excluirAnexoDoRegistro(Model $registro, int $idAnexo, string $relacao = 'Anexos'): bool
    {
        $arquivo = $registro->{$relacao}()->where('arquivos.id', $idAnexo)->first();
        if (!$arquivo) {
            return false;
        }

        $registro->{$relacao}()->detach($arquivo->id);

        return (bool) $arquivo->excluir();
    }

    public static function anexarTemporarioDoUsuario(Model $registro, array $item, string $relacao = 'Anexos'): ?self
    {
        $id = isset($item['id']) ? (int) $item['id'] : 0;
        $chave = (string) ($item['chave'] ?? '');
        if ($id <= 0 || $chave === '' || !auth()->check()) {
            return null;
        }

        $arquivo = self::where('id', $id)
            ->where('temporario', true)
            ->where('chave', $chave)
            ->where('quem_enviou', auth()->id())
            ->first();

        if (!$arquivo) {
            return null;
        }

        $arquivo->temporario = false;
        $arquivo->chave = '';
        if (isset($item['nome']) && is_string($item['nome']) && $item['nome'] !== '') {
            $arquivo->nome = $item['nome'];
        }
        $arquivo->save();

        $registro->{$relacao}()->syncWithoutDetaching([$arquivo->id]);

        return $arquivo;
    }

    /**
     * @return bool
     * @throws \Exception
     */
    public function excluir()
    {
        if (auth()->check() && (int) auth()->user()->empresa_id !== User::MYBP_EMPRESA_ID && $this->quem_enviou !== null) {
            if (!$this->pertenceAEmpresa((int) auth()->user()->empresa_id)) {
                return false;
            }
        }

        $disco = Storage::disk($this->disco);
        if ($disco->exists($this->file)) {
            if ($this->imagem) {
                $disco->delete($this->thumb);
            }
            $disco->delete($this->file);
            if ($this->disco === self::DISCO_PERFIL_USUARIO) {
                self::forgetPerfilAnexoCache($this->file, $this->imagem ? $this->thumb : null);
            }
            if ($this->disco === self::DISCO_FOTOCURRICULO) {
                self::forgetFotocurriculoAnexoCache($this->file, $this->imagem ? $this->thumb : null);
            }
            if ($this->disco === self::DISCO_DOCUMENTOS_PRE_ADMISSAO) {
                \App\Services\Curriculo\Foto3x4ListagemCache::forget(
                    self::DISCO_DOCUMENTOS_PRE_ADMISSAO,
                    $this->file,
                    $this->imagem ? $this->thumb : null
                );
            }
            $this->delete();
            return true;
        }
        return false;
    }

    /**
     * @param Request $request
     * @param array $permitidos
     * @param $disco
     * @return \Illuminate\Http\JsonResponse
     */
    public static function uploadAnexos(Request $request, array $permitidos, $disco)
    {
        if ($request->file('arquivo')->isValid()) {
            $mimeType = $request->file('arquivo')->getMimeType();

            if (in_array($mimeType, $permitidos)) {
                $arquivo = Arquivo::gravaArquivo($request, 'arquivo', $disco);
                return response()->json($arquivo, 201);
            }

            return response()->json([
                'msg' => "O upload do arquivo \"{$request->file('arquivo')->getClientOriginalName()}\" falhou. Permitidos apenas " . implode(",", $permitidos),
                'erros' => []
            ], 400);

        }

        return response()->json([
            'msg' => "O upload do anexo falhou",
            'erros' => []
        ], 400);

    }

    /**
     * @param $disco
     * @param $arquivo
     * @return \Illuminate\Http\Response|\Symfony\Component\HttpFoundation\StreamedResponse
     */
    public static function sanitizarPathStorage(?string $arquivo): string
    {
        $arquivo = str_replace(["\0", '\\'], ['', '/'], (string) $arquivo);
        $arquivo = ltrim($arquivo, '/');
        if ($arquivo === '' || str_contains($arquivo, '..')) {
            abort(404);
        }

        return $arquivo;
    }

    public static function findByArquivo(string $arquivo): ?self
    {
        $arquivo = self::sanitizarPathStorage($arquivo);

        return self::query()
            ->where(function ($query) use ($arquivo) {
                $query->where('file', $arquivo)->orWhere('thumb', $arquivo);
            })
            ->first();
    }

    public static function nomeDisco(string $arquivo): ?string
    {
        return self::findByArquivo($arquivo)?->disco;
    }

    /**
     * Retorna true se o path existe no disco do registro (bind obrigatório à row).
     */
    public static function buscaPath(string $arquivo): bool|string
    {
        $model = self::findByArquivo($arquivo);
        if (!$model || !$model->disco) {
            return false;
        }

        $path = self::sanitizarPathStorage($arquivo);
        if (!Storage::disk($model->disco)->exists($path)) {
            return false;
        }

        return $path;
    }

    public static function apagar(string $arquivo): void
    {
        $model = self::findByArquivo($arquivo);
        if (!$model) {
            return;
        }

        $path = self::sanitizarPathStorage($arquivo);
        if ($model->disco && Storage::disk($model->disco)->exists($path)) {
            Storage::disk($model->disco)->delete($path);
        }

        if ($model->file === $path || $model->thumb === $path) {
            $model->delete();
        }
    }

    public static function anexoShow($disco, $arquivo)
    {
        $arquivo = self::sanitizarPathStorage($arquivo);

        if ($disco === self::DISCO_PERFIL_USUARIO) {
            $key = 'perfil_anexo:' . $arquivo;
            $ttl = (int) config('cache.ttl.perfil_anexo', 86400);
            $cached = Cache::get($key);
            if ($cached !== null && isset($cached['content'], $cached['mime'])) {
                return response($cached['content'])->header('Content-Type', $cached['mime']);
            }
            $storage = Storage::disk($disco);
            if (!$storage->exists($arquivo)) {
                abort(404);
            }
            $content = $storage->get($arquivo);
            $mime = $storage->mimeType($arquivo) ?: 'application/octet-stream';
            Cache::put($key, ['content' => $content, 'mime' => $mime], $ttl);
            return response($content)->header('Content-Type', $mime);
        }
        if ($disco === self::DISCO_FOTOCURRICULO) {
            $key = 'fotocurriculo_anexo:' . $arquivo;
            $ttl = (int) config('cache.ttl.fotocurriculo_anexo', 10800);
            $cached = Cache::get($key);
            if ($cached !== null && isset($cached['content'], $cached['mime'])) {
                return self::respostaAnexoCacheado($cached['content'], $cached['mime'], $ttl);
            }
            $storage = Storage::disk($disco);
            if (!$storage->exists($arquivo)) {
                abort(404);
            }
            $content = $storage->get($arquivo);
            $mime = $storage->mimeType($arquivo) ?: 'application/octet-stream';
            Cache::put($key, ['content' => $content, 'mime' => $mime], $ttl);

            return self::respostaAnexoCacheado($content, $mime, $ttl);
        }
        if (Storage::disk($disco)->exists($arquivo)) {
            return \Storage::disk($disco)->response($arquivo);
        }
        abort(404);
    }

    /**
     * @param $disco
     * @param $arquivo
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public static function anexoThumb($disco, $arquivo)
    {
        $arquivo = self::sanitizarPathStorage($arquivo);
        if (Storage::disk($disco)->exists($arquivo)) {
            return \Storage::disk($disco)->response($arquivo);
        }
        abort(404);
    }


    /**
     * @param $disco
     * @param $arquivo
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public static function anexoDownload($disco, $arquivo)
    {
        $arquivo = self::sanitizarPathStorage($arquivo);

        if (!Storage::disk($disco)->exists($arquivo)) {
            abort(404);
        }

        // Agrupa OR para não soltar o filtro de disco; nome com fallback se registro divergir do path físico.
        $item = Arquivo::query()
            ->where(function ($query) use ($arquivo, $disco) {
                $query->where(function ($q) use ($arquivo, $disco) {
                    $q->where('file', $arquivo)->where('disco', $disco);
                })->orWhere(function ($q) use ($arquivo) {
                    $q->where('thumb', $arquivo);
                })->orWhere(function ($q) use ($arquivo) {
                    // Legado FAT: disco no banco pode diferir do disco físico (cloud ↔ treinamento)
                    $q->where('file', $arquivo)
                        ->whereIn('disco', [self::DISCO_TREINAMENTO, self::DISCO_CLOUD]);
                });
            })
            ->first(['nome', 'extensao']);

        $nomeDownload = ($item?->nome ?: pathinfo($arquivo, PATHINFO_FILENAME))
            . ($item?->extensao ?: '');

        return Storage::disk($disco)->download($arquivo, $nomeDownload);
    }

    /**
     * @param $disco
     * @param $arquivo
     * @return bool|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory|\Illuminate\Http\Response
     */
    public static function anexoDelete($disco, $arquivo)
    {
        $arquivo = self::sanitizarPathStorage($arquivo);

        $model = Arquivo::query()
            ->where('disco', $disco)
            ->where(function ($q) use ($arquivo) {
                $q->where('file', $arquivo)
                    ->orWhere('thumb', $arquivo);
            })
            ->first(['id', 'nome', 'file', 'imagem', 'thumb', 'extensao', 'temporario', 'quem_enviou']);

        if ($model && $model->temporario) {
            if (auth()->check() && $model->quem_enviou !== null && (int) $model->quem_enviou !== (int) auth()->id()) {
                return response('', 403);
            }
            $discoStorage = Storage::disk($disco);
            if ($discoStorage->exists($arquivo)) {
                if ($model->imagem) {
                    $discoStorage->delete($model->thumb);
                }
                $discoStorage->delete($model->file);
                if ($disco === self::DISCO_PERFIL_USUARIO) {
                    self::forgetPerfilAnexoCache($model->file, $model->imagem ? $model->thumb : null);
                }
                if ($disco === self::DISCO_FOTOCURRICULO) {
                    self::forgetFotocurriculoAnexoCache($model->file, $model->imagem ? $model->thumb : null);
                }
                if ($disco === self::DISCO_DOCUMENTOS_PRE_ADMISSAO) {
                    \App\Services\Curriculo\Foto3x4ListagemCache::forget(
                        self::DISCO_DOCUMENTOS_PRE_ADMISSAO,
                        $model->file,
                        $model->imagem ? $model->thumb : null
                    );
                }
                $model->delete();
                return true;
            }
            return response("", 404);
        }
        return response("", 404);
    }

    /**
     * Invalida cache de anexo de perfil (file e thumb quando existir).
     *
     * @param string $file
     * @param string|null $thumb
     * @return void
     */
    public static function forgetPerfilAnexoCache(string $file, ?string $thumb = null): void
    {
        Cache::forget('perfil_anexo:' . $file);
        if ($thumb !== null) {
            Cache::forget('perfil_anexo:' . $thumb);
        }
    }

    /**
     * Retorna conteúdo e mime do anexo de perfil (usa cache).
     * Para uso no endpoint base64.
     *
     * @param string $arquivo
     * @return array{content: string, mime: string}|null null se não existir
     */
    public static function getPerfilAnexoContentAndMime(string $arquivo): ?array
    {
        $key = 'perfil_anexo:' . $arquivo;
        $ttl = (int) config('cache.ttl.perfil_anexo', 86400);
        $cached = Cache::get($key);
        if ($cached !== null && isset($cached['content'], $cached['mime'])) {
            return $cached;
        }
        $storage = Storage::disk(self::DISCO_PERFIL_USUARIO);
        if (!$storage->exists($arquivo)) {
            return null;
        }
        $content = $storage->get($arquivo);
        $mime = $storage->mimeType($arquivo) ?: 'application/octet-stream';
        Cache::put($key, ['content' => $content, 'mime' => $mime], $ttl);
        return ['content' => $content, 'mime' => $mime];
    }

    /**
     * Invalida cache de anexo foto currículo (file e thumb quando existir).
     *
     * @param string $file
     * @param string|null $thumb
     * @return void
     */
    public static function forgetFotocurriculoAnexoCache(string $file, ?string $thumb = null): void
    {
        Cache::forget('fotocurriculo_anexo:' . $file);
        if ($thumb !== null) {
            Cache::forget('fotocurriculo_anexo:' . $thumb);
        }
        \App\Services\Curriculo\Foto3x4ListagemCache::forget(self::DISCO_FOTOCURRICULO, $file, $thumb);
    }

    /**
     * Resposta HTTP de anexo com cache no browser alinhado ao TTL do Redis.
     */
    private static function respostaAnexoCacheado(string $content, string $mime, int $ttlSeconds)
    {
        $maxAge = max(0, $ttlSeconds);

        return response($content)
            ->header('Content-Type', $mime)
            ->header('Cache-Control', 'private, max-age=' . $maxAge);
    }

    /**
     * Retorna conteúdo e mime do anexo foto currículo 3x4 (usa cache).
     * Para uso no endpoint base64.
     *
     * @param string $arquivo
     * @return array{content: string, mime: string}|null null se não existir
     */
    public static function getFotocurriculoAnexoContentAndMime(string $arquivo): ?array
    {
        $key = 'fotocurriculo_anexo:' . $arquivo;
        $ttl = (int) config('cache.ttl.fotocurriculo_anexo', 10800);
        $cached = Cache::get($key);
        if ($cached !== null && isset($cached['content'], $cached['mime'])) {
            return $cached;
        }
        $storage = Storage::disk(self::DISCO_FOTOCURRICULO);
        if (!$storage->exists($arquivo)) {
            return null;
        }
        $content = $storage->get($arquivo);
        $mime = $storage->mimeType($arquivo) ?: 'application/octet-stream';
        Cache::put($key, ['content' => $content, 'mime' => $mime], $ttl);
        return ['content' => $content, 'mime' => $mime];
    }

    public static function apagaAnexo($id_anexo)
    {
        $arquivo = self::find($id_anexo);
        if (!$arquivo) {
            return false;
        }
        if (auth()->check() && (int) auth()->user()->empresa_id !== User::MYBP_EMPRESA_ID) {
            if (!$arquivo->pertenceAEmpresa((int) auth()->user()->empresa_id)) {
                return false;
            }
        }

        return (bool) $arquivo->excluir();
    }

}
