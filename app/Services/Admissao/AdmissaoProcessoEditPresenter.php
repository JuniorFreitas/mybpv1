<?php

namespace App\Services\Admissao;

use App\Models\FeedbackCurriculo;

/**
 * Monta o payload JSON de edição do processo de Admissão (TD-002 closeout).
 * Só o contrato do modal/PUT: o front faz Object.assign e reenvia o objeto.
 */
class AdmissaoProcessoEditPresenter
{
    /**
     * @return array{feedback: FeedbackCurriculo}
     */
    public function montar(FeedbackCurriculo $feedback): array
    {
        $empresaId = (int) (auth()->user()->empresa_id ?? 0);
        abort_if($empresaId <= 0, 403);
        abort_unless((int) $feedback->empresa_id === $empresaId, 404);

        $feedback = FeedbackCurriculo::query()
            ->select([
                'id',
                'curriculo_id',
                'vaga_id',
                'vagas_abertas_id',
                'vaga_projeto_id',
                'cliente_id',
                'selecionado',
                'interesse',
                'empresa_id',
            ])
            ->where('empresa_id', $empresaId)
            ->whereKey($feedback->id)
            ->firstOrFail();

        $feedback->load([
            'Admissao:id,feedback_id,centro_custo_id,centro_custo_filial_id,filial,area_etiqueta_id,contrato,funcao,cargo,salario,status,documento,documento_portaria,tipo_admissao,tipo_treinamento,treinamento,data_treinamento,carteira_treinamento,nr_trinta_tres,data_nr_trinta_tres,nr_trinta_cinco,data_nr_trinta_cinco,trinta_dois_sessenta,data_trinta_dois_sessenta,numero_cracha,matricula,pis,prazo_experiencia,data_encerramento,foto_escaneada,status_carteira_treinamento,padrao_treinamento_id,data_admissao,data_adm_prevista,data_entrega_area,biometria,data_biometria',
            'Admissao.DadosAdmissoes:id,admissao_id,ctps_numero,ctps_serie,ctps_uf,ctps_data_emissao,titulo_eleitor_numero,titulo_eleitor_sessao,titulo_eleitor_zona,cert_reservista_num,cert_reservista_categoria',
            'Admissao.FeriasAdquiridas:id,admissao_id,periodo_gozado,qnt_dias,data_saida,data_retorno,proximo_periodo,data_limite',
            'Admissao.UltimoAso:id,feedback_id,data_realizacao',
            'UltimoAso:id,feedback_id,data_realizacao',
            'Curriculo:id,nome,cpf,email,rg,rg_data_emissao,naturalidade,nascimento,filiacao_pai,filiacao_mae,pcd,cid,cnh,logradouro,complemento,end_numero,bairro,municipio,uf,cep,municipio_id,estado_civil,sexo,formacao,formacao_curso',
            'Curriculo.Escolaridade:id,tipo',
            'Curriculo.Dependentes:id,user_id,tipo,outro_tipo,nome,cpf,nascimento',
            'Curriculo.FotoTres' => function ($query) {
                $query->select('arquivos.id', 'arquivos.nome', 'arquivos.file', 'arquivos.thumb', 'arquivos.disco', 'arquivos.imagem', 'arquivos.chave', 'arquivos.extensao');
            },
            'Curriculo.Telefones:id,curriculo_id,tipo,pais,numero,ramal,detalhe,principal',
            'parecerRh:id,feedback_id,indicacao,indicado_por,calca,bota,camisa_protecao,camisa_meia,cnh,cnh_tipo,ex_funcionario',
            'parecerTecnica:id,feedback_id,indicado_area,experiencia_cargas_rigger,opera_plat_movel,opera_plat_ponte',
            'parecerRota:id,feedback_id,bairro_rota,ponto_referencia_rota,ponto_referencia_residencia',
            'parecerTeste:id,feedback_id,qual_teste,parecer_final_teste',
            'VagaAberta:id,vaga_id,municipio_id,empresa_id',
            'VagaAberta.VagaSelecionada:id,nome',
            'VagaAberta.Municipio:id,nome,uf',
            'BancoConta:id,user_id,banco,agencia,conta,pix,tipochavepix,chavepix',
            'ResultadoIntegrado:id,feedback_id,documentos_entregue,documentos_entregue_data,encaminhado_exame,encaminhado_exame_data,pcmso_id,empresa_exame_id,centro_custo_id,filial,centro_custo_filial_id,encaminhado_treinamento,encaminhado_treinamento_data,excessao,autorizado_por,responsavel_envio,obs',
        ]);

        if (!is_null($feedback->BancoConta)) {
            $feedback->BancoConta->banco = $feedback->BancoConta->banco ?: 'Banco do Brasil';
            $feedback->BancoConta->agencia = $feedback->BancoConta->agencia ?: '';
            $feedback->BancoConta->conta = $feedback->BancoConta->conta ?: '';
            $feedback->BancoConta->pix = $feedback->BancoConta->pix ?: false;
            $feedback->BancoConta->tipochavepix = $feedback->BancoConta->tipochavepix ?: '';
            $feedback->BancoConta->chavepix = $feedback->BancoConta->chavepix ?: '';
        }

        if ($feedback->Curriculo) {
            $feedback->Curriculo->foto_tres_delete = [];
            $feedback->Curriculo->dependentesDelete = [];
            $feedback->Curriculo->telefonesDelete = [];
            $feedback->Curriculo->setAppends(['idade']);
        }

        if (!is_null($feedback->Admissao)) {
            $centroResultado = (int) ($feedback->ResultadoIntegrado?->centro_custo_id ?? 0);
            if (empty($feedback->Admissao->centro_custo_id) && $centroResultado > 0) {
                $feedback->Admissao->centro_custo_id = $centroResultado;
            }
            $feedback->Admissao->ferias_adquiridasDelete = [];
            $feedback->Admissao->documento = $feedback->Admissao->documento ?: '';
            $feedback->Admissao->documento_portaria = $feedback->Admissao->documento_portaria ?: '';
            $feedback->Admissao->tipo_admissao = $feedback->Admissao->tipo_admissao ?: '';
            $feedback->Admissao->treinamento = $feedback->Admissao->treinamento ?: '';
            $feedback->Admissao->nr_trinta_tres = $feedback->Admissao->nr_trinta_tres ?: '';
            $feedback->Admissao->nr_trinta_cinco = $feedback->Admissao->nr_trinta_cinco ?: '';
            $feedback->Admissao->status_carteira_treinamento = $feedback->Admissao->status_carteira_treinamento ?: '';
            $feedback->Admissao->area_etiqueta_id = $feedback->Admissao->area_etiqueta_id == 0 ? null : $feedback->Admissao->area_etiqueta_id;
            $feedback->Admissao->documento = $feedback->Admissao->documento ?? '';
            $feedback->Admissao->documento_portaria = $feedback->Admissao->documento_portaria ?? '';
            $feedback->Admissao->tipo_admissao = $feedback->Admissao->tipo_admissao ?? '';
            $feedback->Admissao->tipo_treinamento = $feedback->Admissao->tipo_treinamento ?? '';
            $feedback->Admissao->treinamento = $feedback->Admissao->treinamento ?? '';
            $feedback->Admissao->nr_trinta_tres = $feedback->Admissao->nr_trinta_tres ?? '';
            $feedback->Admissao->nr_trinta_cinco = $feedback->Admissao->nr_trinta_cinco ?? '';
            $feedback->Admissao->trinta_dois_sessenta = $feedback->Admissao->trinta_dois_sessenta ?? '';
            $feedback->Admissao->foto_escaneada = $feedback->Admissao->foto_escaneada ?? '';
            $feedback->Admissao->status = $feedback->Admissao->status ?? '';
            $feedback->Admissao->data_admissao = $feedback->Admissao->data_admissao ?? '';
            $feedback->Admissao->matricula = $feedback->Admissao->matricula ?? '';
            $feedback->Admissao->salario = $feedback->Admissao->salario ?? '0,00';
            $feedback->Admissao->prazo_experiencia = $feedback->Admissao->prazo_experiencia ?? '';
        }

        if ($feedback->parecerRh) {
            $feedback->parecerRh->indicado_por = $feedback->parecerRh->indicado_por ?: '';
            $feedback->parecerRh->calca = $feedback->parecerRh->calca ?: '';
            $feedback->parecerRh->bota = $feedback->parecerRh->bota ?: '';
            $feedback->parecerRh->camisa_protecao = $feedback->parecerRh->camisa_protecao ?: '';
            $feedback->parecerRh->camisa_meia = $feedback->parecerRh->camisa_meia ?: '';
        }

        if (!is_null($feedback->parecerTecnica)) {
            $feedback->parecerTecnica->indicado_area = $feedback->parecerTecnica->indicado_area ?: '';
        }

        $labelVaga = '';
        $vagaAberta = $feedback->relationLoaded('VagaAberta') ? $feedback->getRelation('VagaAberta') : null;
        if ($vagaAberta && $vagaAberta->VagaSelecionada && $vagaAberta->Municipio) {
            $labelVaga = $vagaAberta->VagaSelecionada->nome
                . ' - ' . $vagaAberta->Municipio->nome
                . ' - ' . $vagaAberta->Municipio->uf;
        }
        $feedback->autocomplete_label_vaga_modal = $labelVaga;
        $feedback->autocomplete_label_vaga_modal_anterior = $labelVaga;
        $feedback->unsetRelation('VagaAberta');
        $feedback->setAppends([]);
        $feedback->makeHidden(['empresa_id']);

        return ['feedback' => $feedback];
    }
}
