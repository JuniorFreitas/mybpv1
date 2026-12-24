<?php

namespace App\Services\Cih;

use App\Support\Pdf\GeradorPdfEmPartes;

/**
 * Relatório PDF de CIH renderizado em partes (ver GeradorPdfEmPartes).
 */
class CihRelatorioPdfGerador
{
    public const VIEW = 'pdf.admissao.apontamento.cih';
    public const LINHAS_POR_PARTE = 50;

    public function __construct(private GeradorPdfEmPartes $gerador)
    {
    }

    /**
     * Gera o PDF em um arquivo temporário local e devolve o caminho.
     * O chamador é responsável por remover o arquivo.
     *
     * @param list<array<string, string>> $linhas
     * @param array<string, mixed> $dados cabeçalho do relatório (período, modelo CIH)
     * @param array<string, mixed> $usuario dados de empresa/usuário do cabeçalho e rodapé
     */
    public function gerar(array $linhas, array $dados, array $usuario): string
    {
        return $this->gerador->gerar(self::VIEW, array_chunk($linhas, self::LINHAS_POR_PARTE), $dados, $usuario);
    }
}
