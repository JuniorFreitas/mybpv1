<?php

namespace App\Services\Recrutamento;

use Illuminate\Support\Collection;

/**
 * Enxuga o payload da listagem de Recrutamento e corta appends
 * que recarregam vaga/município por linha.
 */
class RecrutamentoListagemPresenter
{
    /**
     * @param  iterable<int, mixed>  $itens
     */
    public function transformarItens(iterable $itens): Collection
    {
        return collect($itens)->transform(function ($item) {
            $item->setAppends([]);
            $item->ctoken = \Crypt::encrypt($item->id);
            $item->setVisible([
                'id',
                'nome',
                'cpf',
                'uf_vaga',
                'pcd',
                'lido',
                'created_at',
                'ctoken',
                'experiencias_count',
                'qualificacoes_count',
                'VagaAberta',
                'FeedBack',
            ]);

            $vagaAberta = $item->relationLoaded('VagaAberta') ? $item->getRelation('VagaAberta') : null;
            if ($vagaAberta) {
                $vagaAberta->setVisible(['VagaSelecionada', 'Municipio']);

                if ($vagaAberta->relationLoaded('VagaSelecionada') && $vagaAberta->getRelation('VagaSelecionada')) {
                    $vagaAberta->getRelation('VagaSelecionada')->setVisible(['nome']);
                }

                if ($vagaAberta->relationLoaded('Municipio') && $vagaAberta->getRelation('Municipio')) {
                    $vagaAberta->getRelation('Municipio')->setVisible(['nome', 'uf']);
                }
            }

            $feedback = $item->relationLoaded('FeedBack') ? $item->getRelation('FeedBack') : null;
            if ($feedback) {
                $feedback->setAppends([]);
                $feedback->setVisible(['selecionado', 'contato_realizado', 'interesse']);
            }

            return $item;
        });
    }
}
