<?php

namespace App\Services\PosAdmissao;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/**
 * Enxuga o payload da listagem de Pós-admissão e materializa o centro de custo
 * sem disparar lazy-load nem appends N+1 (vaga_aberta_municipio).
 */
class PosAdmissaoListagemPresenter
{
    /**
     * @param  iterable<int, mixed>  $itens
     * @param  array<string, mixed>|Collection<string, mixed>|JsonResponse  $cc
     */
    public function transformarItens(iterable $itens, array|Collection|JsonResponse $cc): Collection
    {
        if ($cc instanceof JsonResponse) {
            $cc = [];
        }
        $ccArray = $cc instanceof Collection ? $cc->all() : $cc;
        $centrosFlat = collect($ccArray['centros_custos'] ?? [])->collapse();

        return collect($itens)->transform(function ($item) use ($centrosFlat) {
            // Appends do FeedbackCurriculo consultam VagaAberta/Vaga/Municipio por linha.
            $item->setAppends([]);
            $item->makeHidden([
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
                'created_at',
                'updated_at',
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
                'empresa_id',
                'vagas_abertas_id',
                'vaga_projeto_id',
                'deleted_at',
            ]);

            if ($item->relationLoaded('Curriculo') && $item->getRelation('Curriculo')) {
                $item->getRelation('Curriculo')->setAppends([]);
                $item->getRelation('Curriculo')->setVisible(['id', 'nome', 'cpf']);
            }

            // Eager-load guarda a chave 'Admissao'. Acessar $item->admissao recarrega SELECT *.
            $admissao = $item->relationLoaded('Admissao') ? $item->getRelation('Admissao') : null;
            if ($admissao) {
                $ccColaborador = $centrosFlat->firstWhere('id', $admissao->centro_custo_id);
                $admissao->emp_cnpj = null;
                $admissao->emp_nome_fantasia = null;
                $admissao->emp_centro_custo = null;
                $admissao->emp_tipo = null;

                if ($ccColaborador) {
                    $admissao->emp_cnpj = $ccColaborador['cnpj_format'] ?? null;
                    $admissao->emp_nome_fantasia = $ccColaborador['nome_fantasia'] ?? null;
                    $admissao->emp_centro_custo = $ccColaborador['label'] ?? null;
                    $admissao->emp_tipo = !empty($ccColaborador['matriz']) ? 'Matriz' : 'Filial';
                }

                $admissao->setVisible([
                    'id',
                    'feedback_id',
                    'centro_custo_id',
                    'cargo',
                    'data_admissao',
                    'emp_cnpj',
                    'emp_nome_fantasia',
                    'emp_centro_custo',
                    'emp_tipo',
                ]);
            }

            $demissao = $item->relationLoaded('Demissao') ? $item->getRelation('Demissao') : null;
            if ($demissao) {
                $demissao->setVisible([
                    'id',
                    'feedback_id',
                    'data_desmobilizacao',
                    'motivo_rescisao_id',
                    'public_id',
                    'motivoRescisao',
                ]);

                if ($demissao->relationLoaded('motivoRescisao') && $demissao->getRelation('motivoRescisao')) {
                    $demissao->getRelation('motivoRescisao')->setVisible(['id', 'descricao', 'nome_pdf']);
                }
            }

            return $item;
        });
    }
}
