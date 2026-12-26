<?php

namespace App\Http\Controllers;

use App\Models\Admissao;
use App\Models\Cbo;
use App\Models\Cliente;
use App\Models\DocumentoContratos;
use App\Models\FeedbackCurriculo;
use App\Models\Municipio;
use App\Models\User;
use App\Models\Vaga;
use App\Models\VagasAbertas;
use App\Models\Vencimento;
use App\Support\BuscaLike;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AutoCompletesController extends Controller
{
    public function vagasAtivas(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);
        $busca = $request->query('busca');
        return VagasAbertas::whereAtivoSistema(true)->with('Vaga', 'Projetos.Projeto')
            ->whereHas('VagaSelecionada', function ($query) use ($busca, $quantidade) {
                $query->where('nome', 'like', BuscaLike::contem($busca))->take($quantidade);
            })
//                ->with(['VagaSelecionada.SimuladoVaga.Simulado' => function ($q) {
//                $q->whereAtivo(true);
//            }, 'Municipio', 'VagaSelecionada' => function ($query) use ($busca, $quantidade) {
//                $query->where('nome', 'like', BuscaLike::contem($busca))->take($quantidade);
//            }])
            ->get()
            ->map(function ($item) {
                $item->label = $item->VagaSelecionada->nome . ' - ' . $item->Municipio->nome . ' - ' . $item->Municipio->uf;
                return $item;
            });
    }

    public function vagasAbertasAtivas(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);
        $busca = $request->query('busca');
        return VagasAbertas::whereAtivoSistema(true)
            ->with('Vaga', 'Municipio', 'Projetos.Projeto')
            ->where('titulo', 'like', BuscaLike::contem($busca))->take($quantidade)
            ->get()
            ->map(function ($item) {
                $local = $item->Municipio
                    ? "{$item->Municipio->nome} - {$item->Municipio->uf}"
                    : 'Local não informado';
                $cargo = $item->Vaga?->nome ?? 'Cargo não informado';
                $item->label = "{$item->titulo} · {$local}";
                $item->municipio_label = $item->Municipio
                    ? "{$item->Municipio->nome} - {$item->Municipio->uf}"
                    : null;

                return $item;
            });
    }

    public function cargosAtivos(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);
        $busca = $request->query('busca');
        if ($busca === '*') {
            return Vaga::whereAtivo(true)
                ->with(['Cbo.familia'])
                ->get()
                ->map(function ($item) {
                    $item->label = $item->nome;
                    return $item;
                });
        } else {
            return Vaga::whereAtivo(true)->where('nome', 'like', BuscaLike::contem($busca))->take($quantidade)
                ->with(['Cbo.familia'])
                ->get()
                ->map(function ($item) {
                    $item->label = $item->nome;
                    return $item;
                });
        }
    }

    public function clientesAtivos(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);

        $busca = $request->query('busca');
        if ($busca === '*') {
            return Cliente::whereAtivo(true)
                ->get()
                ->map(function ($item) {
                    if ($item->tipo == Cliente::TIPO_PESSOA_JURIDICA) {
                        $label = $item->nome_fantasia . ' | ' . $item->cnpj;
                    } else {
                        $label = $item->nome . ' | ' . $item->cnpj;
                    }
                    $item->label = $label;
                    return $item;
                });
        } else {
            return Cliente::whereAtivo(true)
                ->where(function ($q) use ($busca) {
                    $q->where('nome_fantasia', 'like', BuscaLike::contem($busca))
                        ->orWhere('nome', 'like', BuscaLike::contem($busca));
                })
                ->take($quantidade)
                ->get()
                ->map(function ($item) {
                    if ($item->tipo == Cliente::TIPO_PESSOA_JURIDICA) {
                        $label = $item->nome_fantasia . ' | ' . $item->cnpj;
                    } else {
                        $label = $item->nome . ' | ' . $item->cnpj;
                    }
                    $item->label = $label;
                    return $item;
                });
        }

    }

    public function municipiosAll(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);

        $busca = $request->query('busca');
        if ($busca === '*') {
            return Municipio::get()
                ->map(function ($item) {
                    $item->label = $item->nome . ' - ' . $item->uf;
                    return $item;
                });
        } else {
            return Municipio::where('nome', 'like', BuscaLike::contem($busca))
                ->take($quantidade)
                ->orderByDesc('capital')
                ->get()
                ->map(function ($item) {
                    $item->label = $item->nome . ' - ' . $item->uf;
                    return $item;
                });
        }
    }

    public function municipiosComVagasAbertas(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }

        $quantidade = $this->limiteRows($request);
        $municipioIds = VagasAbertas::query()
            ->whereNotNull('municipio_id')
            ->distinct()
            ->pluck('municipio_id');

        if ($municipioIds->isEmpty()) {
            return response()->json([], 201);
        }

        $query = Municipio::query()->whereIn('id', $municipioIds);

        if ($busca === '*') {
            return $query
                ->orderBy('nome')
                ->get()
                ->map(function ($item) {
                    $item->label = $item->nome . ' - ' . $item->uf;
                    return $item;
                });
        }

        return $query
            ->where('nome', 'like', BuscaLike::contem($busca))
            ->orderByDesc('capital')
            ->orderBy('nome')
            ->take($quantidade)
            ->get()
            ->map(function ($item) {
                $item->label = $item->nome . ' - ' . $item->uf;
                return $item;
            });
    }

    public function usuariosAtivos(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);

        $busca = $request->query('busca');

        return User::whereEmpresaId(auth()->user()->empresa_id)
            ->whereNotIn('id', [auth()->user()->empresa_id])
//                ->orWhereIn('id', User::LISTA_SUPORTE)
            ->whereAtivo(true)
            ->where('nome', 'like', BuscaLike::contem($busca))
            ->take($quantidade)
            ->get()
            ->map(function ($item) {
                $item->label = $item->empresa_id == User::MYBP_EMPRESA_ID ? $item->nome . ' - MyBPIN' : $item->nome;
                return $item;
            });
    }

    public function usuariosAtivosAvaliador(Request $request)
    {
        $busca = $request->texto;
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = 10;

        $empresaId = (int) auth()->user()->empresa_id;

        // LIKE antes do EXISTS: reduz loops do EXISTS (ex.: ~3141 → candidatos do nome).
        $query = User::select(['id', 'nome', 'login', 'tipo', 'ativo'])
            ->TiposGerenciais()
            ->whereEmpresaId($empresaId)
            ->whereAtivo(true)
            ->where('nome', 'like', BuscaLike::contem($busca))
            ->elegivelAvaliacaoPorAdmissao($empresaId, true);

        $excluir = $request->input('funcionariosSelecionados', []);
        if (is_array($excluir) && $excluir !== []) {
            $query->whereNotIn('id', $excluir);
        }

        return $query
            ->take($quantidade)
            ->get()
            ->map(function ($item) {
                $item->label = $item->nome . ' <----> ' . $item->tipo;
                return $item;
            });
    }


    public function colaboradores(Request $request)
    {
        $busca = trim((string) $request->query('busca', ''));
        if ($busca === '') {
            return response()->json([], 201);
        }

        $quantidade = (int) ($request->query('rows') ?: 20);
        if ($quantidade < 1) {
            $quantidade = 20;
        }
        if ($quantidade > 50) {
            $quantidade = 50;
        }

        $empresaId = auth()->user()?->empresa_id;
        if (!$empresaId) {
            return response()->json([], 201);
        }

        // Query Builder: joins + select enxuto (evita hidratar Feedback/Admissão completos).
        $rows = DB::table('feedback_curriculos as fc')
            ->select([
                'fc.id',
                'fc.curriculo_id',
                'fc.vaga_id',
                'fc.vagas_abertas_id',
                'c.nome as curriculo_nome',
                'v.nome as vaga_nome',
                'm.nome as municipio_nome',
                'm.uf as municipio_uf',
                'a.id as admissao_id',
                'a.centro_custo_id',
                'a.filial',
                'a.centro_custo_filial_id',
                'a.funcao',
                'a.salario',
            ])
            ->join('curriculos as c', function ($join) {
                $join->on('fc.curriculo_id', '=', 'c.id')
                    ->whereNull('c.deleted_at');
            })
            ->join('admissoes as a', function ($join) {
                $join->on('fc.id', '=', 'a.feedback_id')
                    ->where('a.status', '=', Admissao::STATUS_ADMISSAO_ADMITIDO)
                    ->whereNull('a.deleted_at');
            })
            ->leftJoin('demissaos as d', 'fc.id', '=', 'd.feedback_id')
            ->leftJoin('vagas_abertas as va', 'fc.vagas_abertas_id', '=', 'va.id')
            ->leftJoin('vagas as v', 'va.vaga_id', '=', 'v.id')
            ->leftJoin('municipios as m', 'va.municipio_id', '=', 'm.id')
            ->whereNull('fc.deleted_at')
            ->where('fc.empresa_id', '=', $empresaId)
            ->whereNull('d.id')
            ->where('c.nome', 'like', BuscaLike::contem($busca))
            ->orderBy('c.nome')
            ->limit($quantidade)
            ->get();

        return $rows->map(function ($item) {
            $filial = filter_var($item->filial ?? false, FILTER_VALIDATE_BOOLEAN);
            $salario = null;
            if ($item->salario !== null && $item->salario !== '') {
                $salario = number_format((float) $item->salario, 2, ',', '.');
            }

            $partes = array_filter([
                $item->curriculo_nome ?: null,
                $item->vaga_nome ?: null,
                $item->municipio_nome ?: null,
                $item->municipio_uf ?: null,
            ]);

            return [
                'id' => (int) $item->id,
                'curriculo_id' => (int) $item->curriculo_id,
                'vaga_id' => $item->vaga_id !== null ? (int) $item->vaga_id : null,
                'centro_custo_id' => $item->centro_custo_id !== null ? (int) $item->centro_custo_id : null,
                'filial' => $filial,
                'centro_custo_filial_id' => $item->centro_custo_filial_id !== null
                    ? (int) $item->centro_custo_filial_id
                    : null,
                'label' => implode(' - ', $partes),
                'admissao' => [
                    'id' => $item->admissao_id !== null ? (int) $item->admissao_id : null,
                    'centro_custo_id' => $item->centro_custo_id !== null ? (int) $item->centro_custo_id : null,
                    'filial' => $filial,
                    'centro_custo_filial_id' => $item->centro_custo_filial_id !== null
                        ? (int) $item->centro_custo_filial_id
                        : null,
                    'funcao' => $item->funcao,
                    'salario' => $salario,
                ],
                'vaga_aberta' => [
                    'id' => $item->vagas_abertas_id !== null ? (int) $item->vagas_abertas_id : null,
                    'vaga' => [
                        'nome' => $item->vaga_nome,
                    ],
                ],
            ];
        });
    }

    public function colaboradoresFerias(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);
        $busca = $request->query('busca');

        return Admissao::whereNotNull('data_admissao')->admitidos()->whereHas('Feedback', function ($q) use ($busca) {
            $q->whereHas('Curriculo', function ($q) use ($busca) {
                $q->where('nome', 'like', BuscaLike::contem($busca));
            });
        })->with('Feedback.Curriculo:id,nome,nascimento,rg,orgao_expeditor', 'Feedback.VagaAberta.Municipio', 'Feedback.VagaSelecionada:id,nome')->take($quantidade)
            ->get()->map(function ($item) {
                $item->curriculo_id = $item->Feedback->Curriculo->id;
                $item->feedback_id = $item->feedback_id;
                $item->centro_custo_id = $item->centro_custo_id;
                $item->filial = (bool) $item->filial;
                $item->centro_custo_filial_id = $item->centro_custo_filial_id;
                $item->label = "{$item->Feedback->Curriculo->nome} - {$item->Feedback->VagaAberta->VagaSelecionada->nome} - {$item->Feedback->VagaAberta->Municipio->nome} - {$item->Feedback->VagaAberta->Municipio->uf}";
                return $item;
            });
    }

    public function colaboradorCih(Request $request)
    {
        $busca = trim((string) $request->query('busca', ''));
        if ($busca === '') {
            return response()->json([], 201);
        }

        $quantidade = $this->limiteRows($request);
        $empresaId = auth()->user()?->empresa_id;
        $centroCustoIds = $this->resolverCentroCustoIdsCih($request);
        $mapaLotacao = $empresaId
            ? (new \App\Services\Cih\CihLotacaoResolver((int) $empresaId))->mapa()
            : [];

        // Ativos (sem demissão) + demitidos há até 90 dias — query única (sem UNION).
        $consulta = DB::table('feedback_curriculos as fc')
            ->select([
                'fc.id',
                'c.nome',
                'a.cargo',
                'a.centro_custo_id',
                'cc.label as centro_custo',
                'd2.data_desmobilizacao',
                DB::raw('CASE WHEN d2.id IS NULL THEN NULL ELSE DATEDIFF(NOW(), d2.data_desmobilizacao) END AS dias'),
            ])
            ->join('curriculos as c', 'fc.curriculo_id', '=', 'c.id')
            ->join('admissoes as a', function ($join) {
                $join->on('fc.id', '=', 'a.feedback_id')
                    ->where('a.status', Admissao::STATUS_ADMISSAO_ADMITIDO)
                    ->whereNull('a.deleted_at');
            })
            ->leftJoin('centro_custos as cc', 'a.centro_custo_id', '=', 'cc.id')
            ->leftJoin('demissaos as d2', 'fc.id', '=', 'd2.feedback_id')
            ->whereNull('fc.deleted_at')
            ->where('fc.empresa_id', '=', $empresaId)
            ->where('c.nome', 'like', BuscaLike::contem($busca))
            ->where(function ($query) {
                $query->whereNull('d2.id')
                    ->orWhereRaw('DATEDIFF(NOW(), d2.data_desmobilizacao) <= ?', [90]);
            });

        $this->aplicarFiltroCentroCustoCih($consulta, $centroCustoIds);

        return $consulta
            ->orderBy('c.nome')
            ->limit($quantidade)
            ->get()
            ->map(function ($item) use ($mapaLotacao) {
                $item->centro_custo = $item->centro_custo ?: '';
                $item->lotacao = $mapaLotacao[(int) ($item->centro_custo_id ?? 0)] ?? '';

                $demitido = $item->dias !== null && $item->dias !== '' ? ' - DEMITIDO(A)' : '';
                $partes = array_filter([
                    $item->nome,
                    $item->cargo,
                    $item->centro_custo ?: null,
                    $item->lotacao ?: null,
                ]);
                $item->label = implode(' - ', $partes) . $demitido;

                return $item;
            });
    }

    /**
     * Resolve IDs de centro de custo do CNPJ para o autocomplete CIH.
     * Filtra apenas por campoCnpj (não restringe por CC específico).
     *
     * @return list<int>|null null = sem filtro; [] = nenhum CC válido
     */
    private function resolverCentroCustoIdsCih(Request $request): ?array
    {
        $campoCnpj = $request->query('campoCnpj');
        if ($campoCnpj === null || $campoCnpj === '') {
            return null;
        }

        $empresaId = auth()->user()?->empresa_id;
        if (!$empresaId) {
            return [];
        }

        $lista = (new \App\Models\CentroCusto())->listaCentroCustoPorCnpj($empresaId);
        if ($lista instanceof \Illuminate\Http\JsonResponse) {
            return [];
        }

        return collect($lista['centros_custos'][$campoCnpj] ?? [])
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function aplicarFiltroCentroCustoCih($query, ?array $centroCustoIds): void
    {
        if ($centroCustoIds === null) {
            return;
        }

        if ($centroCustoIds === []) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->whereIn('a.centro_custo_id', $centroCustoIds);
    }

    public function colaboradorIntermitente(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);

        $busca = $request->query('busca');
        return FeedbackCurriculo::Admitidos()->whereHas('Admissao', function ($q) {
            $q->whereIn('status', ['ADMITIDO'])->whereTipoAdmissao('INTERMITENTE');
        })->whereHas('Curriculo', function ($q) use ($busca) {
            $q->where('nome', 'like', BuscaLike::contem($busca))->where('email', '<>', 'sistema@mybp.com.br');
        })->take($quantidade)
            ->with('Curriculo:id,nome,nascimento,rg,orgao_expeditor,email', 'VagaAberta.Municipio', 'VagaSelecionada:id,nome', 'Admissao:id,feedback_id,centro_custo_filial_id,filial,centro_custo_id,area_etiqueta_id,salario')->take($quantidade)
            ->get()->map(function ($item) {
                $item->label = "{$item->Curriculo->nome} - {$item->VagaAberta->VagaSelecionada->nome} - {$item->VagaAberta->Municipio->nome} - {$item->VagaAberta->Municipio->uf}";
                return $item;
            });
    }

    public function cargosEmpresa(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);

        $busca = $request->query('busca');

        return Vaga::where('nome', 'like', BuscaLike::contem($busca))
            ->whereAtivo(true)
            ->take($quantidade)
            ->get()->map(function ($item) {
                $item->label = $item->nome;
                return $item;
            });
    }

    public function vencimentosAtivos(Request $request)
    {
        $busca = trim((string) $request->query('busca', ''));
        if ($busca === '') {
            return response()->json([], 201);
        }

        $quantidade = $this->limiteRows($request);
        $padraoTreinamentoId = $request->query('padrao_treinamento_id');

        $query = Vencimento::with('PadroesTreinamento:id,nome')
            ->whereAtivo(true)
            ->whereNotNull('label');

        if ($request->boolean('somente_vinculo_por_cargo')) {
            $query->where('vinculo_todos_cargos', false);
        }

        if ($padraoTreinamentoId) {
            $padraoId = (int) $padraoTreinamentoId;
            $query->whereHas('PadroesTreinamento', function ($q) use ($padraoId) {
                $q->where('padroes_treinamento.id', $padraoId);
            });
        }

        return $query->where(function ($q) use ($busca) {
                $q->where('label', 'like', BuscaLike::contem($busca))
                    ->orWhere('label_reduzida', 'like', BuscaLike::contem($busca));
            })
            ->orderBy('label')
            ->take($quantidade)
            ->get()
            ->map(function ($item) {
                $nomes = $item->PadroesTreinamento->pluck('nome')->filter()->values();
                $item->padrao_nome = $nomes->isNotEmpty() ? $nomes->implode(', ') : 'Geral';
                $item->vinculo_todos_cargos = (bool) $item->vinculo_todos_cargos;
                if ($item->vinculo_todos_cargos) {
                    $item->label = $item->label . ' — todos os cargos';
                }

                return $item;
            });
    }

    public function cbosAtivos(Request $request)
    {
        $busca = trim((string) $request->query('busca', ''));
        if ($busca === '') {
            return response()->json([], 201);
        }

        $quantidade = $this->limiteRows($request);

        return Cbo::query()
            ->leftJoin('cbo_familias as familia', 'familia.codigo', '=', 'cbos.codigo_familia')
            ->where('cbos.ativo', true)
            ->where(function ($query) use ($busca) {
                $query->where('cbos.codigo', 'like', BuscaLike::prefixo($busca))
                    ->orWhere('cbos.codigo', 'like', BuscaLike::contem($busca))
                    ->orWhere('cbos.codigo_familia', 'like', BuscaLike::contem($busca))
                    ->orWhere('cbos.titulo', 'like', BuscaLike::contem($busca))
                    ->orWhere('familia.codigo', 'like', BuscaLike::contem($busca))
                    ->orWhere('familia.titulo', 'like', BuscaLike::contem($busca))
                    ->orWhere('familia.descricao_sumaria', 'like', BuscaLike::contem($busca));
            })
            ->orderByRaw('CASE WHEN cbos.codigo LIKE ? THEN 0 ELSE 1 END', [BuscaLike::prefixo($busca)])
            ->orderBy('cbos.codigo')
            ->take($quantidade)
            ->get([
                'cbos.id',
                'cbos.codigo',
                'cbos.titulo',
                'cbos.codigo_familia',
                'familia.titulo as familia',
                'familia.descricao_sumaria',
            ])
            ->map(function ($item) {
                $familia = $item->familia ?: 'Família não informada';
                $item->label = "{$item->codigo} - {$item->titulo} - {$familia}";
                return $item;
            });
    }

    //Weekly report ---------------------------------------
    public function buscarMembros(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 200);
        }
        $quantidade = (int) $request->query('rows', 10);
        $quantidade = max(1, min($quantidade, 30));

        $quadroRoute = $request->route('quadro');
        $quadroId = (int) (
            (is_object($quadroRoute) ? ($quadroRoute->id ?? 0) : $quadroRoute)
            ?? $request->query('quadro_id')
            ?? 0
        );

        // Mesma regra do Share: empresa + grupo (papel) ativo.
        if ($quadroId > 0) {
            $quadro = \App\Models\Quadro::query()->find($quadroId);
            if (!$quadro || !$quadro->temMembro(auth()->user())) {
                return response()->json(['msg' => 'Você não é membro deste quadro.'], 403);
            }
        }

        $query = User::query()
            ->whereAtivo(true)
            ->whereNull('deleted_at')
            ->whereEmpresaId(auth()->user()->empresa_id)
            ->where('grupo_id', '>', 0)
            ->whereIn('tipo', User::TIPOS_USUARIOS_GERENCIAIS)
            ->whereExists(function ($q) {
                $q->select(\DB::raw(1))
                    ->from('papeis')
                    ->whereColumn('papeis.id', 'users.grupo_id')
                    ->where('papeis.ativo', true);
            })
            ->where(function ($q) use ($busca) {
                $q->where('nome', 'like', BuscaLike::contem($busca))
                    ->orWhere('login', 'like', BuscaLike::contem($busca));
            });

        // Não listar quem já está no card (quando a rota traz a tarefa)
        $tarefaRoute = $request->route('tarefa');
        $tarefaId = (int) (is_object($tarefaRoute) ? ($tarefaRoute->id ?? 0) : ($tarefaRoute ?? 0));
        if ($tarefaId > 0) {
            $query->whereNotIn('id', function ($q) use ($tarefaId) {
                $q->select('user_id')
                    ->from('membros_tarefa')
                    ->where('tarefa_id', $tarefaId);
            });
        }

        return $query
            ->orderBy('nome')
            ->take($quantidade)
            ->get(['id', 'nome', 'login', 'tipo', 'grupo_id'])
            ->map(function ($item) {
                $item->label = $item->nome;
                return $item;
            });
    }

    public function buscaUsuariosAtivos(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 200);
        }
        $quantidade = $this->limiteRows($request);

        $busca = $request->query('busca');
        return User::whereAtivo(true)
            ->where('nome', 'like', BuscaLike::contem($busca))
            ->whereIn('tipo', User::TIPOS_USUARIOS_GERENCIAIS)
            ->whereEmpresaId(auth()->user()->empresa_id)
            ->with('GrupoCloud:id,nome')
            ->take($quantidade)
            ->get()
            ->map(function ($item) {
                $item->label = $item->nome . ' | ' . $item->tipo;
                return $item;
            });
    }

    //Ponto eletronico (ajustar jornadas)
    public function funcionarios(Request $request)
    {

        $quantidade = $this->limiteRows($request);
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 200);
        }
        return auth()->user()->Empresa->EmpresaFuncionarios()->select(['id', 'nome'])->where('nome', 'like', BuscaLike::contem($busca))
            ->take($quantidade)
            ->get()->map(function ($item) {
                $item->label = $item->nome;
                return $item;
            });
    }


    public function gestoresAtivos(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);

        $busca = $request->query('busca');

        $user = \App\Models\User::whereAtivo(true)->whereGestor(true)->whereEmpresaId(auth()->user()->empresa_id);

        return $user->where('nome', 'like', BuscaLike::contem($busca))
            ->take($quantidade)
            ->get()
            ->map(function ($item) {
                $item->label = $item->nome;
                return $item;
            });
    }

    public function documentosLegaisContrato(Request $request)
    {
        $busca = $request->query('busca');
        if ($busca == '') {
            return response()->json([], 201);
        }
        $quantidade = $this->limiteRows($request);

        $busca = $request->query('busca');

        $contratos = DocumentoContratos::select([
            'id',
            'dados_cadastrais->razao_social as razao_social',
            'dados_cadastrais->nome as nome',
            'dados_cadastrais->tipo as tipo'
        ]);

        return $contratos->where(function ($q) use ($busca) {
                $q->where('dados_cadastrais->razao_social', 'like', BuscaLike::contem($busca))
                    ->orWhere('dados_cadastrais->nome', 'like', BuscaLike::contem($busca));
            })
            ->take($quantidade)
            ->get()
            ->map(function ($item) {
                $item->label = $item->tipo == DocumentoContratos::TIPO_PESSOA_FISICA ? $item->nome : $item->razao_social;
                return $item;
            });
    }

    public function todosGestores(Request $request)
    {
        $user = \App\Models\User::select(['id', 'nome', 'login as email', 'empresa_id', 'ativo'])
            ->whereGestor(true)
            ->whereEmpresaId(auth()->user()->empresa_id)
            ->orderBy('nome');

        if ($request->query('ativo')) {
            $user->where('ativo', $request->query('ativo') == 'sim');
        }

        return $user->get();
    }

    private function limiteRows(Request $request, int $padrao = 20, int $maximo = 50): int
    {
        $quantidade = (int) $request->query('rows', $padrao);
        if ($quantidade < 1) {
            $quantidade = $padrao;
        }

        return min($quantidade, $maximo);
    }
}
