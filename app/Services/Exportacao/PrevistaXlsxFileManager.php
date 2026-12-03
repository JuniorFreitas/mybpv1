<?php

namespace App\Services\Exportacao;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Gerenciador das exportações de Planejamento / Movimentação em .xlsx.
 *
 * Mantém a mesma API dos antigos gerenciadores CSV (createTempFile, writeDataInChunks,
 * closeFile, uploadToS3, cleanup), para que os jobs só troquem a classe usada.
 */
class PrevistaXlsxFileManager
{
    private const CHUNK_SIZE = 500;

    private ?XlsxStreamWriter $writer = null;
    private string $tempFilePath = '';

    /**
     * @param  list<string>  $headers
     */
    public function createTempFile(array $headers): string
    {
        $this->tempFilePath = tempnam(sys_get_temp_dir(), 'prevista_export_') . '.xlsx';
        $this->writer = new XlsxStreamWriter($headers);

        return $this->tempFilePath;
    }

    public function writeDataInChunks(Builder $query, object $formatter): int
    {
        $rowsWritten = 0;

        $query->chunk(self::CHUNK_SIZE, function ($itens) use ($formatter, &$rowsWritten) {
            foreach ($itens as $row) {
                $rowData = $formatter->formatRow($row);
                if ($this->isValidRow($rowData)) {
                    $this->writer->appendRow($rowData);
                    $rowsWritten++;
                }
            }
        });

        Log::info("Exportação prévia (XLSX) - linhas escritas: {$rowsWritten}");

        return $rowsWritten;
    }

    public function closeFile(): void
    {
        if ($this->writer !== null) {
            $this->writer->finish($this->tempFilePath);
            $this->writer = null;
        }
    }

    public function uploadToS3(string $s3FilePath): void
    {
        $handle = fopen($this->tempFilePath, 'r');
        if ($handle === false) {
            throw new \RuntimeException('Não foi possível ler o arquivo exportado para envio.');
        }

        try {
            // Envia por stream para não carregar o arquivo inteiro na memória.
            Storage::disk('disco-exportacao')->put($s3FilePath, $handle);
        } finally {
            fclose($handle);
        }

        Log::info("Upload para S3 concluído: {$s3FilePath}");
    }

    public function cleanup(): void
    {
        $this->writer?->cleanup();
        $this->writer = null;

        if ($this->tempFilePath !== '' && file_exists($this->tempFilePath)) {
            @unlink($this->tempFilePath);
        }
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isValidRow(array $row): bool
    {
        return collect($row)->contains(fn ($field) => $field !== null && trim((string) $field) !== '');
    }
}
