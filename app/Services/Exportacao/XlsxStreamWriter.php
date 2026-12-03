<?php

namespace App\Services\Exportacao;

use RuntimeException;
use ZipArchive;

/**
 * Gera uma planilha .xlsx em streaming, com baixo consumo de memória.
 *
 * As linhas são gravadas em arquivo temporário conforme chegam; o pacote final é
 * montado apenas em finish(). Não depende de bibliotecas extras (usa ZipArchive).
 *
 * Padrão visual: cabeçalho em negrito com fundo azul (mesmo estilo do NPS), linha
 * de cabeçalho congelada, filtro automático e largura de coluna ajustada ao conteúdo.
 * Todos os valores são gravados como texto, para preservar zeros à esquerda (ex.: CPF).
 */
final class XlsxStreamWriter
{
    private const NOME_ABA = 'Planilha';
    private const LARGURA_MIN = 10;
    private const LARGURA_MAX = 60;
    /** Limite de caracteres por célula no Excel. */
    private const TAMANHO_MAX_CELULA = 32000;

    /** @var list<string> */
    private array $cabecalho;

    /** @var list<int> */
    private array $larguras = [];

    /** @var resource */
    private $corpo;

    private string $corpoPath;
    private int $linhasDados = 0;
    private int $totalColunas = 0;

    /**
     * @param  list<mixed>  $cabecalho
     */
    public function __construct(array $cabecalho)
    {
        $this->cabecalho = array_values(array_map(fn ($valor) => $this->textoLimpo($valor), $cabecalho));
        $this->totalColunas = count($this->cabecalho);

        foreach ($this->cabecalho as $i => $titulo) {
            $this->larguras[$i] = $this->larguraPara($titulo, self::LARGURA_MIN);
        }

        $this->corpoPath = $this->criarTemporario('xlsx_corpo_');
        $this->corpo = fopen($this->corpoPath, 'w+');
        if ($this->corpo === false) {
            throw new RuntimeException('Não foi possível criar o arquivo temporário da planilha.');
        }
    }

    /**
     * @param  iterable<mixed>  $valores
     */
    public function appendRow(iterable $valores): void
    {
        $numeroLinha = $this->linhasDados + 2; // linha 1 é o cabeçalho
        $celulas = '';
        $colunas = 0;

        foreach ($valores as $valor) {
            $texto = $this->textoLimpo($valor);
            $celulas .= $this->celulaTexto($colunas + 1, $numeroLinha, $texto, 0);
            $this->atualizarLargura($colunas, $texto);
            $colunas++;
        }

        $this->totalColunas = max($this->totalColunas, $colunas);
        fwrite($this->corpo, '<row r="' . $numeroLinha . '">' . $celulas . '</row>');
        $this->linhasDados++;
    }

    /**
     * Finaliza a planilha e grava o .xlsx no caminho informado.
     */
    public function finish(string $destino): void
    {
        $planilhaPath = $this->montarXmlDaPlanilha();

        $zip = new ZipArchive();
        if ($zip->open($destino, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($planilhaPath);
            throw new RuntimeException("Não foi possível criar o arquivo XLSX: {$destino}");
        }

        $zip->addFromString('[Content_Types].xml', $this->xmlContentTypes());
        $zip->addFromString('_rels/.rels', $this->xmlRelsRaiz());
        $zip->addFromString('xl/workbook.xml', $this->xmlWorkbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->xmlRelsWorkbook());
        $zip->addFromString('xl/styles.xml', $this->xmlStyles());
        // addFile é lido no close(): o XML só pode ser removido depois disso.
        $zip->addFile($planilhaPath, 'xl/worksheets/sheet1.xml');
        $zip->close();

        @unlink($planilhaPath);
        $this->liberarCorpo();
    }

    public function cleanup(): void
    {
        $this->liberarCorpo();
    }

    private function montarXmlDaPlanilha(): string
    {
        $planilhaPath = $this->criarTemporario('xlsx_planilha_');
        $out = fopen($planilhaPath, 'w');
        if ($out === false) {
            throw new RuntimeException('Não foi possível montar a planilha temporária.');
        }

        $ultimaColuna = self::letraColuna(max(1, $this->totalColunas));
        $ultimaLinha = $this->linhasDados + 1;

        fwrite($out, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>');
        fwrite($out, '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">');
        fwrite($out, '<dimension ref="A1:' . $ultimaColuna . $ultimaLinha . '"/>');
        fwrite($out, '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '<selection pane="bottomLeft" activeCell="A2" sqref="A2"/>'
            . '</sheetView></sheetViews>');
        fwrite($out, '<sheetFormatPr defaultRowHeight="15"/>');

        fwrite($out, '<cols>');
        for ($i = 0; $i < $this->totalColunas; $i++) {
            $largura = $this->larguras[$i] ?? self::LARGURA_MIN;
            $col = $i + 1;
            fwrite($out, '<col min="' . $col . '" max="' . $col . '" width="' . $largura . '" customWidth="1"/>');
        }
        fwrite($out, '</cols>');

        fwrite($out, '<sheetData><row r="1">');
        foreach ($this->cabecalho as $i => $titulo) {
            fwrite($out, $this->celulaTexto($i + 1, 1, $titulo, 1));
        }
        fwrite($out, '</row>');

        rewind($this->corpo);
        stream_copy_to_stream($this->corpo, $out);

        fwrite($out, '</sheetData>');
        fwrite($out, '<autoFilter ref="A1:' . $ultimaColuna . $ultimaLinha . '"/>');
        fwrite($out, '<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>');
        fwrite($out, '</worksheet>');
        fclose($out);

        return $planilhaPath;
    }

    private function celulaTexto(int $coluna, int $linha, string $texto, int $estilo): string
    {
        $ref = self::letraColuna($coluna) . $linha;
        $escapado = htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $atributoEstilo = $estilo > 0 ? ' s="' . $estilo . '"' : '';

        return '<c r="' . $ref . '"' . $atributoEstilo . ' t="inlineStr"><is><t xml:space="preserve">'
            . $escapado . '</t></is></c>';
    }

    private function atualizarLargura(int $indice, string $texto): void
    {
        $atual = $this->larguras[$indice] ?? self::LARGURA_MIN;
        $this->larguras[$indice] = max($atual, $this->larguraPara($texto, self::LARGURA_MIN));
    }

    private function larguraPara(string $texto, int $minimo): int
    {
        $tamanho = mb_strlen($texto) + 3;

        return min(self::LARGURA_MAX, max($minimo, $tamanho));
    }

    private function textoLimpo(mixed $valor): string
    {
        if ($valor === null) {
            return '';
        }
        if (is_bool($valor)) {
            return $valor ? 'SIM' : 'NÃO';
        }

        $texto = is_scalar($valor) ? (string) $valor : (string) json_encode($valor, JSON_UNESCAPED_UNICODE);
        $texto = mb_scrub($texto, 'UTF-8');
        // Remove caracteres de controle que o XML 1.0 não aceita.
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $texto) ?? '';

        return mb_strlen($texto) > self::TAMANHO_MAX_CELULA
            ? mb_substr($texto, 0, self::TAMANHO_MAX_CELULA)
            : $texto;
    }

    private static function letraColuna(int $numero): string
    {
        $letra = '';
        while ($numero > 0) {
            $resto = ($numero - 1) % 26;
            $letra = chr(65 + $resto) . $letra;
            $numero = intdiv($numero - 1, 26);
        }

        return $letra;
    }

    private function criarTemporario(string $prefixo): string
    {
        $caminho = tempnam(sys_get_temp_dir(), $prefixo);
        if ($caminho === false) {
            throw new RuntimeException('Não foi possível criar arquivo temporário para a planilha.');
        }

        return $caminho;
    }

    private function liberarCorpo(): void
    {
        if (is_resource($this->corpo)) {
            fclose($this->corpo);
        }
        if (isset($this->corpoPath) && file_exists($this->corpoPath)) {
            @unlink($this->corpoPath);
        }
    }

    private function xmlContentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function xmlRelsRaiz(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function xmlRelsWorkbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function xmlWorkbook(): string
    {
        $ultimaColuna = self::letraColuna(max(1, $this->totalColunas));
        $ultimaLinha = $this->linhasDados + 1;
        $aba = self::NOME_ABA;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $aba . '" sheetId="1" r:id="rId1"/></sheets>'
            . '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">'
            . $aba . '!$A$1:$' . $ultimaColuna . '$' . $ultimaLinha
            . '</definedName></definedNames>'
            . '</workbook>';
    }

    private function xmlStyles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF366092"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
