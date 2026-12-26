<?php

namespace App\Services\Recrutamento;

use App\Models\Curriculo;
use App\Scopes\ScopeOrderFeedback;
use App\Support\BuscaLike;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use MasterTag\DataHora;

/**
 * Recorte de recrutamento da empresa logada: pessoa e vaga aberta do mesmo tenant.
 */
class RecrutamentoCurriculoQuery
{
    public function empresaId(): int
    {
        $empresaId = (int) (auth()->user()->empresa_id ?? 0);
        abort_if($empresaId <= 0, 403);

        return $empresaId;
    }

    public function base(): Builder
    {
        $empresaId = $this->empresaId();

        return Curriculo::query()
            ->withoutGlobalScope(\App\Scopes\ScopeEmpresa::class)
            ->join('users as recrutamento_pessoa', function ($join) use ($empresaId) {
                $join->on('recrutamento_pessoa.id', '=', 'curriculos.id')
                    ->where('recrutamento_pessoa.empresa_id', '=', $empresaId)
                    ->whereNull('recrutamento_pessoa.deleted_at');
            })
            ->join('vagas_abertas as recrutamento_vaga', function ($join) use ($empresaId) {
                $join->on('recrutamento_vaga.id', '=', 'curriculos.vaga_pretendida')
                    ->where('recrutamento_vaga.empresa_id', '=', $empresaId);
            });
    }

    public function encontrarNaEmpresa(int $id): Curriculo
    {
        return $this->base()
            ->select('curriculos.*')
            ->where('curriculos.id', $id)
            ->firstOrFail();
    }

    public function carregarEdicao(int $id): Curriculo
    {
        $empresaId = $this->empresaId();

        $curriculo = $this->base()
            ->select([
                'curriculos.id',
                'curriculos.cpf',
                'curriculos.rg',
                'curriculos.orgao_expeditor',
                'curriculos.nome',
                'curriculos.estado_civil',
                'curriculos.cnh',
                'curriculos.nascimento',
                'curriculos.logradouro',
                'curriculos.end_numero',
                'curriculos.complemento',
                'curriculos.bairro',
                'curriculos.municipio',
                'curriculos.uf',
                'curriculos.cep',
                'curriculos.email',
                'curriculos.formacao',
                'curriculos.formacao_instituicao',
                'curriculos.formacao_curso',
                'curriculos.formacao_status',
                'curriculos.vaga_pretendida',
                'curriculos.municipio_id',
                'curriculos.pcd',
                'curriculos.cid',
                'curriculos.viajar',
                'curriculos.lido',
                'curriculos.usuario_lido',
                'curriculos.datalido',
                'curriculos.filiacao_pai',
                'curriculos.filiacao_mae',
                'curriculos.sexo',
            ])
            ->where('curriculos.id', $id)
            ->firstOrFail();

        $curriculo->load([
            'Atualizacao' => fn ($atualizacao) => $atualizacao->select(['curriculo_id', 'created_at', 'updated_at']),
            'Qualificacoes' => fn ($qualificacao) => $qualificacao->select([
                'id', 'curriculo_id', 'nome', 'instituicao', 'mes_conclusao', 'ano_conclusao',
            ]),
            'Experiencias' => fn ($experiencia) => $experiencia->select([
                'id', 'curriculo_id', 'empresa', 'cargo', 'principais_atv',
                'data_inicio', 'data_fim', 'referencia_nome', 'referencia_telefone',
            ]),
            'VagaAberta' => fn ($vaga) => $vaga->where('empresa_id', $empresaId)->select(['id', 'vaga_id', 'municipio_id']),
            'VagaAberta.VagaSelecionada' => fn ($vaga) => $vaga->where('empresa_id', $empresaId)->select(['id', 'nome']),
            'Formacao' => fn ($formacao) => $formacao->select(['id', 'tipo']),
            'Telefones' => fn ($telefone) => $telefone->select([
                'id', 'curriculo_id', 'tipo', 'pais', 'numero', 'ramal', 'detalhe', 'principal',
            ]),
            'Usuario' => fn ($usuario) => $usuario->where('empresa_id', $empresaId)->select(['id', 'nome']),
            'FeedBack' => function ($feedback) use ($empresaId) {
                $feedback->withoutGlobalScope(ScopeOrderFeedback::class)
                    ->where('empresa_id', $empresaId)
                    ->select([
                        'id',
                        'curriculo_id',
                        'empresa_id',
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
                    ])
                    ->with([
                        'VagaAberta' => fn ($vaga) => $vaga->where('empresa_id', $empresaId)->select(['id', 'vaga_id', 'municipio_id']),
                        'VagaAberta.VagaSelecionada' => fn ($vaga) => $vaga->where('empresa_id', $empresaId)->select(['id', 'nome']),
                        'VagaAberta.VagaSelecionada.SimuladoVaga' => fn ($simulado) => $simulado->select(['id', 'vaga_id']),
                        'VagaAberta.Municipio:id,nome,uf',
                    ]);
            },
        ]);

        return $curriculo;
    }

    public function carregarPdf(int $id): Curriculo
    {
        $empresaId = $this->empresaId();

        $curriculo = $this->base()
            ->select([
                'curriculos.id',
                'curriculos.nome',
                'curriculos.sexo',
                'curriculos.estado_civil',
                'curriculos.nascimento',
                'curriculos.cpf',
                'curriculos.cnh',
                'curriculos.pcd',
                'curriculos.viajar',
                'curriculos.logradouro',
                'curriculos.end_numero',
                'curriculos.complemento',
                'curriculos.bairro',
                'curriculos.cep',
                'curriculos.municipio',
                'curriculos.uf',
                'curriculos.email',
                'curriculos.formacao',
                'curriculos.formacao_curso',
                'curriculos.formacao_status',
                'curriculos.formacao_instituicao',
                'curriculos.vaga_pretendida',
                'curriculos.municipio_id',
                'curriculos.uf_vaga',
            ])
            ->where('curriculos.id', $id)
            ->firstOrFail();

        $curriculo->setAppends(['endereco_completo']);
        $curriculo->load([
            'Telefones' => fn ($telefone) => $telefone->select(['id', 'curriculo_id', 'tipo', 'numero']),
            'Formacao' => fn ($formacao) => $formacao->select(['id', 'tipo']),
            'Experiencias' => fn ($experiencia) => $experiencia->select([
                'id', 'curriculo_id', 'empresa', 'cargo', 'principais_atv',
                'data_inicio', 'data_fim', 'referencia_nome', 'referencia_telefone',
            ]),
            'Qualificacoes' => fn ($qualificacao) => $qualificacao->select([
                'id', 'curriculo_id', 'nome', 'instituicao', 'mes_conclusao', 'ano_conclusao',
            ]),
            'VagaAberta' => fn ($vaga) => $vaga->where('empresa_id', $empresaId)->select(['id', 'vaga_id']),
            'VagaAberta.Vaga' => fn ($vaga) => $vaga->where('empresa_id', $empresaId)->select(['id', 'nome']),
            'Cidade' => fn ($cidade) => $cidade->select(['id', 'nome', 'uf']),
        ]);

        return $curriculo;
    }

    public function listagem(Request $request): Builder
    {
        $empresaId = $this->empresaId();

        $query = $this->base()
            ->select([
                'curriculos.id',
                'curriculos.cpf',
                'curriculos.nome',
                'curriculos.vaga_pretendida',
                'curriculos.pcd',
                'curriculos.uf_vaga',
                'curriculos.lido',
                'curriculos.created_at',
            ])
            ->with([
                'VagaAberta' => fn ($vaga) => $vaga->where('empresa_id', $empresaId)->select(['id', 'vaga_id', 'municipio_id']),
                'VagaAberta.VagaSelecionada' => fn ($vaga) => $vaga->where('empresa_id', $empresaId)->select(['id', 'nome']),
                'VagaAberta.Municipio:id,nome,uf',
                'FeedBack' => function ($feedback) use ($empresaId) {
                    $feedback->withoutGlobalScope(ScopeOrderFeedback::class)
                        ->where('empresa_id', $empresaId)
                        ->select(['id', 'curriculo_id', 'interesse', 'selecionado', 'contato_realizado']);
                },
            ])
            ->withCount([
                'Experiencias as experiencias_count',
                'Qualificacoes as qualificacoes_count',
            ]);

        $this->aplicarSemParecerRh($query);
        $this->aplicarFiltros($query, $request);

        return $query->orderByDesc('curriculos.created_at');
    }

    public function exportacao(Request $request): Builder
    {
        $query = $this->base()
            ->select([
                'curriculos.id',
                'curriculos.cpf',
                'curriculos.rg',
                'curriculos.orgao_expeditor',
                'curriculos.nome',
                'curriculos.nascimento',
                'curriculos.logradouro',
                'curriculos.complemento',
                'curriculos.bairro',
                'curriculos.municipio',
                'curriculos.email',
                'curriculos.vaga_pretendida',
                'curriculos.pcd',
                'curriculos.uf_vaga',
                'curriculos.municipio_id',
                'curriculos.sexo',
                'curriculos.estado_civil',
                'curriculos.lido',
                'curriculos.created_at',
            ])
            ->with(
                'VagaAberta.VagaSelecionada',
                'VagaAberta.Municipio:id,nome,uf',
                'FeedBack:id,curriculo_id,interesse,selecionado,contato_realizado'
            )
            ->withCount([
                'Experiencias as experiencias_count',
                'Qualificacoes as qualificacoes_count',
            ]);

        $this->aplicarSemParecerRh($query);
        $this->aplicarFiltros($query, $request);

        return $query->orderByDesc('curriculos.created_at');
    }

    private function aplicarSemParecerRh(Builder $query): void
    {
        $empresaId = $this->empresaId();

        $query->whereDoesntHave('FeedBack', function ($feedback) use ($empresaId) {
            $feedback->withoutGlobalScope(ScopeOrderFeedback::class)
                ->where('empresa_id', $empresaId)
                ->whereHas('parecerRh');
        });
    }

    private function aplicarFiltros(Builder $query, Request $request): void
    {
        $filtroPeriodo = filter_var($request->input('filtroPeriodo'), FILTER_VALIDATE_BOOLEAN);
        if ($filtroPeriodo) {
            if ($request->filled('dataInicio') && $request->filled('dataFim')) {
                $dataInicio = new DataHora($request->dataInicio . ' 00:00:00');
                $dataFim = new DataHora($request->dataFim . ' 23:59:59');
                $query->where('curriculos.updated_at', '>=', $dataInicio->dataHoraInsert())
                    ->where('curriculos.updated_at', '<=', $dataFim->dataHoraInsert());
            } elseif ($request->filled('periodo') && str_contains((string) $request->periodo, ' até ')) {
                $this->aplicarPeriodo($query, (string) $request->periodo);
            }
        }

        if ($request->filled('campoBusca')) {
            $query->where('curriculos.nome', 'like', BuscaLike::contem($request->campoBusca));
        }

        if ($request->filled('campoCPF')) {
            $query->where('curriculos.cpf', 'like', BuscaLike::contem($request->campoCPF));
        }

        if ($request->filled('campoVaga')) {
            $query->where('recrutamento_vaga.id', (int) $request->campoVaga);
        }

        if ($request->filled('campoLido')) {
            $query->where('curriculos.lido', $request->campoLido == 'true');
        }

        if ($request->filled('campoUf')) {
            $query->where('curriculos.uf_vaga', $request->campoUf);
        }

        if ($request->filled('campoPcd')) {
            $query->where('curriculos.pcd', $request->campoPcd == 'true');
        }
    }

    private function aplicarPeriodo(Builder $query, string $periodo): void
    {
        $periodoParts = explode(' até ', $periodo);
        $dataInicio = new DataHora($periodoParts[0] . ' 00:00:00');
        $dataFim = new DataHora($periodoParts[1] . ' 23:59:59');

        $query->where('curriculos.updated_at', '>=', $dataInicio->dataHoraInsert())
            ->where('curriculos.updated_at', '<=', $dataFim->dataHoraInsert());
    }
}
