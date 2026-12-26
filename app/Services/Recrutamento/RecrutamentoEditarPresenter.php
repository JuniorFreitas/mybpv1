<?php

namespace App\Services\Recrutamento;

use App\Models\Curriculo;

/**
 * Recorta o GET de edição ao contrato do modal Recrutar.
 * Mantém os campos que o PUT devolve no roundtrip do formulário.
 */
class RecrutamentoEditarPresenter
{
    public function apresentar(Curriculo $curriculo): Curriculo
    {
        $curriculo->setAppends([]);
        $curriculo->setVisible([
            'id',
            'nome',
            'cpf',
            'rg',
            'orgao_expeditor',
            'cnh',
            'nascimento',
            'sexo',
            'estado_civil',
            'email',
            'filiacao_pai',
            'filiacao_mae',
            'cep',
            'logradouro',
            'end_numero',
            'complemento',
            'bairro',
            'municipio',
            'uf',
            'municipio_id',
            'formacao_curso',
            'formacao_status',
            'formacao_instituicao',
            'pcd',
            'cid',
            'viajar',
            'lido',
            'datalido',
            'Atualizacao',
            'Qualificacoes',
            'Experiencias',
            'VagaAberta',
            'Formacao',
            'Telefones',
            'Usuario',
            'FeedBack',
        ]);

        $this->recortarAtualizacao($curriculo);
        $this->recortarColecao($curriculo, 'Qualificacoes', ['id', 'nome', 'instituicao', 'mes_conclusao', 'ano_conclusao']);
        $this->recortarColecao($curriculo, 'Experiencias', [
            'id', 'empresa', 'cargo', 'principais_atv', 'data_inicio', 'data_fim', 'referencia_nome', 'referencia_telefone',
        ]);
        $this->recortarVagaPretendida($curriculo);
        $this->recortarFormacao($curriculo);
        $this->recortarTelefones($curriculo);
        $this->recortarUsuario($curriculo);
        $this->recortarFeedback($curriculo);

        return $curriculo;
    }

    private function recortarAtualizacao(Curriculo $curriculo): void
    {
        $atualizacao = $curriculo->relationLoaded('Atualizacao') ? $curriculo->getRelation('Atualizacao') : null;
        if ($atualizacao) {
            $atualizacao->setVisible(['created_at']);
        }
    }

    /**
     * @param  list<string>  $visiveis
     */
    private function recortarColecao(Curriculo $curriculo, string $relacao, array $visiveis): void
    {
        if (! $curriculo->relationLoaded($relacao) || ! $curriculo->getRelation($relacao)) {
            return;
        }

        foreach ($curriculo->getRelation($relacao) as $item) {
            $item->setAppends([]);
            $item->setVisible($visiveis);
        }
    }

    private function recortarVagaPretendida(Curriculo $curriculo): void
    {
        $vagaAberta = $curriculo->relationLoaded('VagaAberta') ? $curriculo->getRelation('VagaAberta') : null;
        if (! $vagaAberta) {
            return;
        }

        $vagaAberta->setVisible(['VagaSelecionada']);
        if ($vagaAberta->relationLoaded('VagaSelecionada') && $vagaAberta->getRelation('VagaSelecionada')) {
            $vagaAberta->getRelation('VagaSelecionada')->setVisible(['nome']);
        }
    }

    private function recortarFormacao(Curriculo $curriculo): void
    {
        $formacao = $curriculo->relationLoaded('Formacao') ? $curriculo->getRelation('Formacao') : null;
        if ($formacao) {
            $formacao->setVisible(['tipo']);
        }
    }

    private function recortarTelefones(Curriculo $curriculo): void
    {
        if (! $curriculo->relationLoaded('Telefones') || ! $curriculo->getRelation('Telefones')) {
            return;
        }

        foreach ($curriculo->getRelation('Telefones') as $telefone) {
            $telefone->setAppends([]);
            $telefone->setVisible(['id', 'tipo', 'pais', 'numero', 'ramal', 'detalhe', 'principal']);
        }
    }

    private function recortarUsuario(Curriculo $curriculo): void
    {
        $usuario = $curriculo->relationLoaded('Usuario') ? $curriculo->getRelation('Usuario') : null;
        if ($usuario) {
            $usuario->setVisible(['nome']);
        }
    }

    private function recortarFeedback(Curriculo $curriculo): void
    {
        $feedback = $curriculo->relationLoaded('FeedBack') ? $curriculo->getRelation('FeedBack') : null;
        if (! $feedback) {
            return;
        }

        $feedback->setAppends([]);
        $feedback->setVisible([
            'id',
            'selecionado',
            'vaga_id',
            'vagas_abertas_id',
            'cliente_id',
            'telefone_id',
            'contato_realizado',
            'interesse',
            'data_entrevista',
            'local_entrevista',
            'obs',
            'envia_mail_desclassificacao',
            'envia_mail_provas',
            'envia_mail_proxima_etapa',
            'envia_whatsapp',
            'VagaAberta',
        ]);

        $vagaAberta = $feedback->relationLoaded('VagaAberta') ? $feedback->getRelation('VagaAberta') : null;
        if ($vagaAberta) {
            $vagaAberta->setVisible(['id', 'vaga_id', 'VagaSelecionada', 'Municipio']);

            $vaga = $vagaAberta->relationLoaded('VagaSelecionada') ? $vagaAberta->getRelation('VagaSelecionada') : null;
            if ($vaga) {
                $vaga->setVisible(['id', 'nome', 'SimuladoVaga']);
                if ($vaga->relationLoaded('SimuladoVaga') && $vaga->getRelation('SimuladoVaga')) {
                    foreach ($vaga->getRelation('SimuladoVaga') as $simulado) {
                        $simulado->setAppends([]);
                        $simulado->setVisible(['id']);
                    }
                }
            }

            if ($vagaAberta->relationLoaded('Municipio') && $vagaAberta->getRelation('Municipio')) {
                $vagaAberta->getRelation('Municipio')->setVisible(['nome', 'uf']);
            }
        }
    }
}
