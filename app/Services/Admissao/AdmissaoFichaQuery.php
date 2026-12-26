<?php

namespace App\Services\Admissao;

use App\Models\FeedbackCurriculo;
use App\Scopes\ScopeOrderFeedback;

/**
 * Carrega só os campos impressos na ficha de admissão, amarrados à empresa logada.
 */
class AdmissaoFichaQuery
{
    public function carregar(int $feedbackId): ?FeedbackCurriculo
    {
        $empresaId = (int) (auth()->user()->empresa_id ?? 0);
        abort_if($empresaId <= 0, 403);

        return FeedbackCurriculo::query()
            ->withoutGlobalScope(ScopeOrderFeedback::class)
            ->select(['id', 'curriculo_id', 'empresa_id'])
            ->where('empresa_id', $empresaId)
            ->whereKey($feedbackId)
            ->with([
                'Curriculo:id,nome,nascimento,sexo,estado_civil,email,pcd,cid,naturalidade,filiacao_mae,filiacao_pai,cpf,rg,orgao_expeditor,logradouro,complemento,end_numero,bairro,municipio,uf,cep',
                'Curriculo.FotoTres' => function ($query) {
                    $query->select('arquivos.id', 'arquivos.file', 'arquivos.thumb', 'arquivos.disco', 'arquivos.imagem');
                },
                'Curriculo.TelPrincipal:id,curriculo_id,numero,tipo,principal',
                'Curriculo.Dependentes:id,user_id,tipo,outro_tipo,nome,cpf,nascimento',
                'parecerRh:id,feedback_id,ex_funcionario,calca,camisa_meia,bota,camisa_protecao,turnos_seis_por_dois,indicacao,indicado_por,cnh,cnh_tipo',
                'parecerTecnica:id,feedback_id,indicado_area,experiencia_cargas_rigger,opera_plat_movel,opera_plat_ponte',
                'parecerRota:id,feedback_id,bairro_rota,ponto_referencia_rota,ponto_referencia_residencia',
                'parecerTeste:id,feedback_id,qual_teste,parecer_final_teste',
                'Admissao:id,feedback_id,centro_custo_id,centro_custo_filial_id,area_etiqueta_id,funcao,cargo,salario,documento,documento_portaria,tipo_admissao,treinamento,tipo_treinamento,data_treinamento,numero_cracha,data_admissao,pis',
                'Admissao.DadosAdmissoes:id,admissao_id,ctps_numero,ctps_serie,ctps_uf,titulo_eleitor_numero,titulo_eleitor_sessao,titulo_eleitor_zona,cert_reservista_num,cert_reservista_categoria',
                'Admissao.CentroCusto:id,label',
                'Admissao.AreaEtiqueta:id,label',
                'UltimoAso:id,feedback_id,data_realizacao',
                'BancoConta:id,user_id,banco,agencia,conta,pix,tipochavepix,chavepix',
            ])
            ->first();
    }
}
