<?php

namespace App\Services\Cih;

use App\Models\Cih;
use App\Models\FeedbackCurriculo;
use Illuminate\Database\Eloquent\Builder;

/**
 * Monta as linhas do relatório PDF de CIH em lotes, mantendo em memória
 * apenas arrays de texto (os models de cada lote são descartados).
 */
class CihRelatorioPdfLinhas
{
    public const CHUNK_SIZE = 500;

    /**
     * @return list<array<string, string>>
     */
    public function montar(Builder $query): array
    {
        $linhas = [];

        $query->chunkByIdDesc(self::CHUNK_SIZE, function ($cihs) use (&$linhas) {
            foreach ($cihs as $cih) {
                foreach ($cih->Colaboradores as $colaborador) {
                    $linhas[] = $this->linha($cih, $colaborador);
                }
            }
        }, $query->getModel()->qualifyColumn('id'), 'id');

        return $linhas;
    }

    /**
     * @return array<string, string>
     */
    private function linha(Cih $cih, FeedbackCurriculo $colaborador): array
    {
        return [
            'colaborador' => (string) ($colaborador->Curriculo?->nome ?? ''),
            'cargo' => (string) ($colaborador->VagaAberta?->Vaga?->nome ?? ''),
            'area' => (string) ($cih->area_id && $cih->Area ? $cih->Area->label : ($cih->outra_area ?? '')),
            'centro_de_custo' => (string) ($cih->CentroDeCusto?->label ?? ''),
            'data_ocorrencia' => (string) ($cih->data_lancamento ?: ''),
            'tag' => (string) ($cih->Tag ? $cih->Tag->label : ($cih->outra_tag ?? '')),
            'responsavel_lancamento' => (string) ($cih->ResponsavelLancamento?->nome ?? ''),
            'acao' => (string) ($cih->acao ?? ''),
            'status' => (string) ($cih->status ?: 'aguardando'),
            'data_aprovacao' => (string) ($cih->data_aprovacao ?: ''),
            'responsavel_aprovacao' => (string) ($cih->ResponsavelAprovacao?->nome ?? ''),
            'resposta_rh' => (string) ($cih->resposta_rh ?: ''),
            'data_aprovacao_rh' => (string) ($cih->data_aprovacao_rh ?: ''),
            'rh_aprovacao' => (string) ($cih->RhAprovacao?->nome ?? ''),
        ];
    }
}
