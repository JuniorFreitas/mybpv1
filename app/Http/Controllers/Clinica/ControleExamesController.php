<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Controller;
use App\Models\Admissao;
use App\Models\AlternativaFormulario;
use App\Models\ExameFuncionario;
use App\Models\FeedbackCurriculo;
use App\Models\RespostaAlternativas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MasterTag\DataHora;

class ControleExamesController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {

        //        return $this->atualizar($request);
        return view('g.acesso-clinica.colaboradores.index');
    }

    /**
     * @return FeedbackCurriculo|Builder|\Illuminate\Database\Query\Builder
     */
    protected function filtro(Request $request)
    {
        // Só o usuário de uma clínica (EmpresaExame) tem lista; sem isso, `where empresa_exame_id is null` listaria outros exames.
        $empresaExame = auth()->user()->EmpresaExame;
        abort_if($empresaExame === null, 403);

        $resultado = ExameFuncionario::whereEmpresaId(auth()->user()->empresa_id)
            ->with(['Feedback.Curriculo:id,nome,nascimento,rg,orgao_expeditor',
                'Feedback.VagaSelecionada',
                'QuemEncaminhou:id,nome',
                'Sesmt.Anexos'])
            ->whereEmpresaExameId($empresaExame->id)->orderByDesc('created_at');
        //        $EmpresaExameId = auth()->user()->EmpresaExame->id;
        //        $resultado = FeedbackCurriculo::select(['curriculo_id', 'id', 'vaga_id', 'vagas_abertas_id', 'telefone_id', 'empresa_id'])
        //            ->whereHas('ResultadoIntegrado', function ($q) use ($EmpresaExameId) {
        //                $q->whereEmpresaExameId($EmpresaExameId);
        //            })
        //            ->with(
        //                'ResultadoIntegrado.Pcmso',
        //                'Curriculo:id,nome,cpf,rg,orgao_expeditor,nascimento,logradouro,complemento,bairro,municipio,uf,cep,formacao,pcd,email,municipio_id,uf_vaga,filiacao_pai,filiacao_mae',
        //                'Curriculo.FotoTres:id',
        //                'VagaAberta:id,vaga_id,titulo,municipio_id,empresa_id',
        //                'VagaAberta.VagaSelecionada',
        //                'VagaAberta.Municipio',
        //                'Empresa:id,razao_social,cnpj,cep,logradouro,numero,complemento,bairro,municipio,uf'
        //            );
        //
        //        $filtroPeriodo = $request->filtroPeriodo == 'true';
        //
        //        if ($filtroPeriodo) {
        //            $periodo = explode(' até ', $request->periodo);
        //            $dataInicio = new DataHora($periodo[0]. ' 00:00:00');
        //            $dataFim = new DataHora($periodo[1]. ' 23:59:59');
        //            $resultado->whereHas('parecerRh', function ($q) use ($dataInicio, $dataFim) {
        //                $q->where('created_at', '>=', $dataInicio->dataHoraInsert())->where('created_at', '<=', $dataFim->dataHoraInsert());
        //            });
        //        }
        //
        //        if ($request->filled('campoBusca')) {
        //            $resultado->whereHas('Curriculo', function ($query) use ($request) {
        //                $query->where('nome', 'like', '%' . $request->campoBusca . '%');
        //            });
        //        }
        //
        //        if ($request->filled('campoCPF')) {
        //            $resultado->whereHas('Curriculo', function ($query) use ($request) {
        //                $query->whereCpf($request->campoBusca);
        //            });
        //        }
        //
        //        if ($request->filled('campoVaga')) {
        //            $resultado->whereHas('VagaAberta', function ($query) use ($request) {
        //                $query->whereId($request->campoVaga);
        //            });
        //        }
        //
        //        if ($request->filled('campoStatusAdmissao')) {
        //            $resultado->whereHas('Admissao', function ($query) use ($request) {
        //                $query->whereStatus($request->campoStatusAdmissao);
        //            });
        //        }
        //
        //        if ($request->filled('campoUf')) {
        //            $resultado->whereHas('VagaAberta.Municipio', function ($q) use ($request) {
        //                $q->whereUf($request->campoUf);
        //            });
        //        }
        //
        //        $resultado = $resultado->orderByDesc('created_at');

        // E2-18: este return estava comentado desde 2023-03 (21f6ce4e); a lista dava erro 500.
        return $resultado;
    }

    public function atualizar(Request $request)
    {
        $resultado = $this->filtro($request)->paginate($request->porPag ?: 20);

        // E2-18: antes eram 3 consultas por item (a pergunta "Tipo de ordem" é a mesma para todos).
        $tipoOrdemId = AlternativaFormulario::whereNome('Tipo de ordem')->whereEmpresaId(auth()->user()->empresa_id)->value('id');
        $t = collect($resultado->items());
        $respostaId = fn (ExameFuncionario $item) => $tipoOrdemId === null ? null : ($item->respostas['alternativa_id_'.$tipoOrdemId]['valor'] ?? null);
        $labels = RespostaAlternativas::whereIn('id', $t->map($respostaId)->filter()->unique()->values())->pluck('label', 'id');

        $itens = $t->map(function (ExameFuncionario $item) use ($respostaId, $labels) {
            $item->setAttribute('tipo_exame', $labels[$respostaId($item)] ?? null);
            $resultado = $item->Sesmt;
            $item->unsetRelation('Sesmt');
            $item->setRelation('resultado', $resultado);

            return $item;
        });

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'itens' => $itens,
            ],
        ]);
    }
}
