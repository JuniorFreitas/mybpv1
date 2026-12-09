<?php

namespace App\Services;

use App\Mail\Admissao\Historico\AvaliacaoNoventaVencimento\AvaliacaoNoventaVencimentoMail;
use App\Models\Admissao;
use App\Models\AvaliacaoNoventaVencimento;
use App\Models\Cliente;
use App\Models\FeedbackCurriculo;
use App\Models\TipoRecebeEmail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AvaliacaoNoventaService
{
    public const DIAS_ANTECEDENCIA = 30;
    public const MAX_AVALIACOES_PERMITIDAS = 2;
    /** Exibir no relatório apenas colaboradores com menos de 180 dias de admissão */
    public const DIAS_LIMITE_EXIBICAO = 180;

    public function buscarAvaliacoesVencendoOuVencidas(int $empresaId, ?int $diasAntecedencia = null, bool $incluirCompletas = false): Collection
    {
        $dias = $diasAntecedencia ?? self::DIAS_ANTECEDENCIA;
        $dataLimite = Carbon::today()->addDays($dias);
        $dataLimite180Dias = Carbon::today()->subDays(self::DIAS_LIMITE_EXIBICAO)->format('Y-m-d');

        return AvaliacaoNoventaVencimento::query()
            ->with([
                'FeedbackCurriculo:id,curriculo_id,empresa_id',
                'FeedbackCurriculo.Curriculo:id,nome',
                'FeedbackCurriculo.Admissao:id,feedback_id,status,centro_custo_id,cargo,funcao,data_admissao,prazo_experiencia',
                'FeedbackCurriculo.Admissao.CentroCusto:id,gestor_id,label',
                'FeedbackCurriculo.Admissao.CentroCusto.Gestor:id,nome,login',
                'qntFeedback',
            ])
            ->whereHas('FeedbackCurriculo', function ($query) use ($empresaId) {
                $query->where('empresa_id', $empresaId);
            })
            ->whereHas('FeedbackCurriculo.Admissao', function ($query) use ($dataLimite180Dias) {
                $query->where('status', Admissao::STATUS_ADMISSAO_ADMITIDO)
                    ->where('data_admissao', '>=', $dataLimite180Dias);
            })
            ->withCount('qntFeedback')
            ->having('qnt_feedback_count', $incluirCompletas ? '<=' : '<', self::MAX_AVALIACOES_PERMITIDAS)
            ->where(function ($query) use ($dataLimite) {
                $query->where('prazo_dia_inicial', '<=', $dataLimite)
                    ->orWhere('prazo_dia_final', '<=', $dataLimite);
            })
            ->orderBy('prazo_dia_inicial')
            ->orderBy('prazo_dia_final')
            ->orderBy('qnt_feedback_count')
            ->get();
    }

    /**
     * Agrupa vencimentos por Gestor do Centro de Custo do colaborador.
     * Retorna uma coleção onde cada item possui: ['gestor' => User(min), 'vencimentos' => array]
     */
    public function montarVencimentosPorGestor(Collection $avaliacoes, string $dataAtual): Collection
    {
        $grupos = [];
        $empresaId = (int) ($avaliacoes->first()?->FeedbackCurriculo?->empresa_id ?? 0);
        $elegiveis = $empresaId > 0
            ? User::withoutGlobalScopes()
                ->paraNotificacaoEmail(TipoRecebeEmail::AVALIACAO_90_DIAS, $empresaId)
                ->pluck('id')
                ->flip()
            : collect();

        foreach ($avaliacoes as $avaliacao) {
            $resultado = $this->verificarVencimento($avaliacao, $dataAtual);
            if (!$resultado || ($resultado['status'] ?? null) === 'COMPLETA') {
                continue;
            }

            $admissao = $avaliacao->FeedbackCurriculo->Admissao ?? null;
            $centro = $admissao ? $admissao->CentroCusto : null;
            $gestor = $centro ? $centro->Gestor : null; // User com id,nome,login
            if (!$gestor || !$elegiveis->has($gestor->id)) {
                continue;
            }

            $qntAvaliacoes = (int)($avaliacao->qnt_feedback_count ?? 0);
            $avaliacaoStatusLabel = $this->rotuloQuantidadeAvaliacoes($qntAvaliacoes);

            $centroLabel = $centro ? $centro->label : null;

            $item = [
                'colaborador' => $avaliacao->FeedbackCurriculo->Curriculo->nome ?? 'Nome não disponível',
                'cargo' => $avaliacao->FeedbackCurriculo->Admissao->cargo ?? null,
                'funcao' => $avaliacao->FeedbackCurriculo->Admissao->funcao ?? null,
                'centro_custo' => $centroLabel,
                'prazo_vencido' => $resultado['prazo'],
                'status' => $resultado['status'],
                'dias_atraso' => $resultado['dias_atraso'],
                'dias_para_vencer' => $resultado['dias_para_vencer'],
                'observacao' => $resultado['observacao'],
                'qnt_avaliacoes' => $qntAvaliacoes,
                'avaliacao_status' => $avaliacaoStatusLabel,
            ];

            $key = $gestor->id ?? $gestor->login;
            if (!isset($grupos[$key])) {
                $grupos[$key] = [
                    'gestor' => $gestor,
                    'vencimentos' => [],
                ];
            }
            $grupos[$key]['vencimentos'][] = $item;
        }

        return collect(array_values($grupos));
    }

    public function buscarUsuariosParaNotificacao(int $empresaId): Collection
    {
        return User::withoutGlobalScopes()
            ->paraNotificacaoEmail(TipoRecebeEmail::AVALIACAO_90_DIAS, $empresaId)
            ->select(['users.id', 'users.nome', 'users.login'])
            ->orderBy('users.nome')
            ->get();
    }

    public function buscarGestoresParaNotificacao(int $empresaId): Collection
    {
        return User::withoutGlobalScopes()
            ->paraNotificacaoEmail(TipoRecebeEmail::AVALIACAO_90_DIAS, $empresaId)
            ->where(function ($q) {
                $q->where('users.tipo', User::GESTOR)
                    ->orWhere('users.gestor', true);
            })
            ->select(['users.id', 'users.nome', 'users.login'])
            ->orderBy('users.nome')
            ->get();
    }

    public function montarVencimentos(Collection $avaliacoes, string $dataAtual, bool $gerarTokens = true): Collection
    {
        return $avaliacoes
            ->map(function ($avaliacao) use ($dataAtual, $gerarTokens) {
                $resultado = $this->verificarVencimento($avaliacao, $dataAtual);

                if (!$resultado) {
                    return null;
                }

                $qntAvaliacoes = (int)($avaliacao->qnt_feedback_count ?? 0);
                $avaliacaoStatusLabel = $this->rotuloQuantidadeAvaliacoes($qntAvaliacoes);

                $centro = $avaliacao->FeedbackCurriculo->Admissao->CentroCusto ?? null;
                $gestor = $centro ? $centro->Gestor : null;

                // Última definição sobre o colaborador (da última avaliação realizada)
                $definicaoContrato = $this->obterUltimaDefinicaoContrato($avaliacao);
                $avaliacaoCompleta = ($resultado['status'] ?? null) === 'COMPLETA'
                    || $this->avaliacaoEstaCompleta($qntAvaliacoes, $avaliacao, $definicaoContrato);

                // Token: opcionalmente gera/reutiliza em tempo de execução
                // Para não custar o carregamento do relatório, permitimos não gerar tokens aqui (apenas reutilizar se já houver válido)
                $tokenData = [];
                if (!$avaliacaoCompleta) {
                    if ($gerarTokens) {
                        $tokenData = $this->gerarOuRecuperarToken($avaliacao);
                    } else {
                        // Reutiliza token existente somente se ainda válido (não bloqueia com geração)
                        if (
                            $avaliacao->token_avaliacao &&
                            $avaliacao->token_expiracao &&
                            \Carbon\Carbon::parse($avaliacao->token_expiracao)->isFuture() &&
                            !$avaliacao->avaliacao_realizada
                        ) {
                            $tokenData = [
                                'token' => $avaliacao->token_avaliacao,
                                'url' => url("/avaliacao-de-experiencia/{$avaliacao->token_avaliacao}"),
                                'expiracao' => \Carbon\Carbon::parse($avaliacao->token_expiracao)
                            ];
                        }
                    }
                }

                $status = $avaliacaoCompleta ? 'COMPLETA' : $resultado['status'];
                $diasAtraso = $avaliacaoCompleta ? 0 : $resultado['dias_atraso'];
                $diasParaVencer = $avaliacaoCompleta ? 0 : $resultado['dias_para_vencer'];
                $observacao = $avaliacaoCompleta ? 'Avaliação completa' : $resultado['observacao'];

                $etapas = $this->montarCamposEtapasExperiencia($avaliacao, $qntAvaliacoes, $avaliacaoCompleta);

                return array_merge([
                    'feedback_id' => $avaliacao->feedback_id,
                    'colaborador' => $avaliacao->FeedbackCurriculo->Curriculo->nome ?? 'Nome não disponível',
                    'cargo' => $avaliacao->FeedbackCurriculo->Admissao->cargo ?? null,
                    'funcao' => $avaliacao->FeedbackCurriculo->Admissao->funcao ?? null,
                    'centro_custo' => $avaliacao->FeedbackCurriculo->Admissao->CentroCusto ? $avaliacao->FeedbackCurriculo->Admissao->CentroCusto->label : null,
                    'gestor_id' => $centro->gestor_id ?? ($gestor->id ?? null),
                    'gestor_nome' => $gestor->nome ?? null,
                    'gestor_login' => $gestor->login ?? null,
                    'prazo_vencido' => $resultado['prazo'],
                    'status' => $status,
                    'dias_atraso' => $diasAtraso,
                    'dias_para_vencer' => $diasParaVencer,
                    'observacao' => $observacao,
                    'qnt_avaliacoes' => $qntAvaliacoes,
                    'avaliacao_status' => $avaliacaoStatusLabel,
                    'definicao_contrato' => $definicaoContrato,
                    'token' => $tokenData['token'] ?? null,
                    'link_avaliacao' => $tokenData['url'] ?? null,
                ], $etapas);
            })
            ->filter()
            ->values();
    }

    /**
     * Retorna um único item no mesmo formato do relatório, para exibição individual (Histórico / Avaliação de Experiência).
     * Mesma regra do relatório: status, prazos, link (apenas reutiliza token existente, não gera novo).
     */
    public function getItemIndividualParaHistorico(int $feedbackId, int $empresaId): ?array
    {
        $avaliacao = AvaliacaoNoventaVencimento::query()
            ->where('feedback_id', $feedbackId)
            ->with([
                'FeedbackCurriculo:id,curriculo_id,empresa_id',
                'FeedbackCurriculo.Curriculo:id,nome',
                'FeedbackCurriculo.Admissao:id,feedback_id,status,centro_custo_id,cargo,funcao,data_admissao,prazo_experiencia',
                'FeedbackCurriculo.Admissao.CentroCusto:id,gestor_id,label',
                'FeedbackCurriculo.Admissao.CentroCusto.Gestor:id,nome,login',
                'qntFeedback',
            ])
            ->whereHas('FeedbackCurriculo', function ($q) use ($empresaId) {
                $q->where('empresa_id', $empresaId);
            })
            ->withCount('qntFeedback')
            ->first();

        if (!$avaliacao) {
            // Sem registro de vencimento (ex.: ainda não criado, tipo de contrato sem prazo) — monta item "Fora do prazo" para o card aparecer
            return $this->montarItemForaDoPrazo($feedbackId, $empresaId);
        }

        $dataAtual = (new \MasterTag\DataHora())->dataCompleta();
        $resultado = $this->verificarVencimento($avaliacao, $dataAtual);

        $qntAvaliacoes = (int) ($avaliacao->qnt_feedback_count ?? 0);
        $avaliacaoStatusLabel = $this->rotuloQuantidadeAvaliacoes($qntAvaliacoes);
        $definicaoContrato = $this->obterUltimaDefinicaoContrato($avaliacao);

        $centro = $avaliacao->FeedbackCurriculo->Admissao->CentroCusto ?? null;
        $gestor = $centro ? $centro->Gestor : null;

        $avaliacaoCompleta = ($resultado['status'] ?? null) === 'COMPLETA'
            || $this->avaliacaoEstaCompleta($qntAvaliacoes, $avaliacao, $definicaoContrato);

        $tokenData = [];
        if (!$avaliacaoCompleta &&
            $avaliacao->token_avaliacao &&
            $avaliacao->token_expiracao &&
            Carbon::parse($avaliacao->token_expiracao)->isFuture() &&
            !$avaliacao->avaliacao_realizada
        ) {
            $tokenData = [
                'token' => $avaliacao->token_avaliacao,
                'url' => url("/avaliacao-de-experiencia/{$avaliacao->token_avaliacao}"),
            ];
        }

        if (!$resultado) {
            // Prazo não vigente: sem data cadastrada ou fora do acompanhamento
            $prazo = $this->prazoPendenteParaExibicao($avaliacao, $qntAvaliacoes) ?: '—';
            $status = $avaliacaoCompleta ? 'COMPLETA' : 'FORA DO PRAZO';
            $resultado = [
                'prazo' => $prazo,
                'status' => $status,
                'dias_atraso' => 0,
                'dias_para_vencer' => 0,
                'observacao' => $avaliacaoCompleta
                    ? 'Avaliação completa'
                    : 'Fora do período de acompanhamento (prazo não vigente)',
            ];
        }

        $status = $avaliacaoCompleta ? 'COMPLETA' : $resultado['status'];
        $diasAtraso = $avaliacaoCompleta ? 0 : $resultado['dias_atraso'];
        $diasParaVencer = $avaliacaoCompleta ? 0 : $resultado['dias_para_vencer'];

        $etapas = $this->montarCamposEtapasExperiencia($avaliacao, $qntAvaliacoes, $avaliacaoCompleta);

        return array_merge([
            'feedback_id' => $avaliacao->feedback_id,
            'colaborador' => $avaliacao->FeedbackCurriculo->Curriculo->nome ?? 'Nome não disponível',
            'cargo' => $avaliacao->FeedbackCurriculo->Admissao->cargo ?? null,
            'funcao' => $avaliacao->FeedbackCurriculo->Admissao->funcao ?? null,
            'centro_custo' => $centro ? $centro->label : null,
            'gestor_id' => $gestor ? $gestor->id : null,
            'gestor_nome' => $gestor ? $gestor->nome : null,
            'gestor_login' => $gestor ? $gestor->login : null,
            'prazo_vencido' => $resultado['prazo'],
            'status' => $status,
            'dias_atraso' => $diasAtraso,
            'dias_para_vencer' => $diasParaVencer,
            'observacao' => $resultado['observacao'],
            'qnt_avaliacoes' => $qntAvaliacoes,
            'avaliacao_status' => $avaliacaoStatusLabel,
            'definicao_contrato' => $definicaoContrato,
            'token' => $tokenData['token'] ?? null,
            'link_avaliacao' => $tokenData['url'] ?? null,
        ], $etapas);
    }

    /**
     * Monta item "Fora do prazo" quando não existe vencimento ou para exibir o card no histórico.
     */
    private function montarItemForaDoPrazo(int $feedbackId, int $empresaId): ?array
    {
        $feedback = FeedbackCurriculo::query()
            ->where('id', $feedbackId)
            ->where('empresa_id', $empresaId)
            ->with([
                'Curriculo:id,nome',
                'Admissao:id,feedback_id,cargo,funcao,centro_custo_id',
                'Admissao.CentroCusto:id,gestor_id,label',
                'Admissao.CentroCusto.Gestor:id,nome,login',
            ])
            ->first();

        if (!$feedback || !$feedback->Admissao) {
            return null;
        }

        $admissao = $feedback->Admissao;
        $centro = $admissao->CentroCusto ?? null;
        $gestor = $centro ? $centro->Gestor : null;

        return [
            'feedback_id' => $feedbackId,
            'colaborador' => $feedback->Curriculo->nome ?? 'Nome não disponível',
            'cargo' => $admissao->cargo ?? null,
            'funcao' => $admissao->funcao ?? null,
            'centro_custo' => $centro ? $centro->label : null,
            'gestor_id' => $gestor ? $gestor->id : null,
            'gestor_nome' => $gestor ? $gestor->nome : null,
            'gestor_login' => $gestor ? $gestor->login : null,
            'prazo_vencido' => '—',
            'status' => 'FORA DO PRAZO',
            'dias_atraso' => 0,
            'dias_para_vencer' => 0,
            'observacao' => 'Fora do período de acompanhamento (prazo não vigente)',
            'qnt_avaliacoes' => 0,
            'avaliacao_status' => 'Nenhuma avaliação realizada',
            'definicao_contrato' => null,
            'token' => null,
            'link_avaliacao' => null,
            'prazo_experiencia' => $admissao->prazo_experiencia ?? null,
            'prazo_primeira' => null,
            'prazo_segunda' => null,
            'label_primeira' => '1ª avaliação',
            'label_segunda' => '2ª avaliação',
            'etapa_pendente' => null,
            'etapa_pendente_label' => null,
        ];
    }

    /**
     * Gera novo token ou recupera existente ainda válido
     */
    private function gerarOuRecuperarToken(AvaliacaoNoventaVencimento $avaliacao): array
    {
        Log::debug('gerarOuRecuperarToken chamado', [
            'feedback_id' => $avaliacao->feedback_id,
            'tem_token' => !empty($avaliacao->token_avaliacao),
            'token_expiracao' => $avaliacao->token_expiracao
        ]);

        // Se já tem token válido e não expirado, reutiliza
        if ($avaliacao->token_avaliacao &&
            $avaliacao->token_expiracao &&
            Carbon::parse($avaliacao->token_expiracao)->isFuture() &&
            !$avaliacao->avaliacao_realizada) {

            Log::debug('Reutilizando token existente', ['feedback_id' => $avaliacao->feedback_id]);

            return [
                'token' => $avaliacao->token_avaliacao,
                'url' => url("/avaliacao-de-experiencia/{$avaliacao->token_avaliacao}"),
                'expiracao' => Carbon::parse($avaliacao->token_expiracao)
            ];
        }

        // Gera novo token
        Log::debug('Gerando novo token', ['feedback_id' => $avaliacao->feedback_id]);
        return $this->gerarTokenAvaliacao($avaliacao->feedback_id, 60);
    }

    /**
     * Retorna a URL da logo da empresa (cliente) para uso em e-mails. Null se não houver logo.
     */
    public function obterLogoEmpresaUrl(int $empresaId): ?string
    {
        $cliente = Cliente::withoutGlobalScopes()->find($empresaId);
        if (!$cliente) {
            return null;
        }
        $logo = $cliente->Logo()->first();
        return $logo ? $logo->urlThumb : null;
    }

    public function enviarEmailVencimentos(User $usuario, array $vencimentos, int $empresaId, ?array $arquivoS3 = null): bool
    {
        if (!User::elegivelParaNotificacaoEmail((int) $usuario->id, TipoRecebeEmail::AVALIACAO_90_DIAS)) {
            Log::info('E-mail de Avaliação de Experiência não enviado: usuário sem check, inativo ou bloqueado', [
                'usuario_id' => $usuario->id,
                'empresa_id' => $empresaId,
            ]);

            return false;
        }

        try {
            $logoEmpresa = $this->obterLogoEmpresaUrl($empresaId);

            Mail::send(new AvaliacaoNoventaVencimentoMail([
                'usuario' => $usuario,
                'vencimentos' => $vencimentos,
                'empresa_id' => $empresaId,
                'arquivo_s3' => $arquivoS3,
                'logo_empresa' => $logoEmpresa,
            ]));

            Log::info('E-mail de notificação de Avaliação de Experiência enviado', [
                'usuario_id' => $usuario->id,
                'usuario_nome' => $usuario->nome,
                'usuario_email' => $usuario->login,
                'empresa_id' => $empresaId,
                'total_vencimentos' => count($vencimentos)
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('Erro ao enviar e-mail de Avaliação de Experiência', [
                'usuario_id' => $usuario->id,
                'usuario_nome' => $usuario->nome,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'empresa_id' => $empresaId
            ]);
            return false;
        }
    }

    /**
     * Retorna vencimentos ordenados para exportação (mesma lógica do relatório).
     * Se $filtros for informado, aplica os mesmos filtros da tela (sem filtro = total).
     *
     * @param int $empresaId
     * @param array $filtros opcional: status, nome, centroCusto, gestor, avaliacoes, cargo, funcao
     */
    public function getVencimentosOrdenadosParaExportacao(int $empresaId, array $filtros = []): array
    {
        $avaliacoes = $this->buscarAvaliacoesVencendoOuVencidas(
            $empresaId,
            self::DIAS_ANTECEDENCIA,
            true
        );
        $dataAtual = (new \MasterTag\DataHora())->dataCompleta();
        $vencimentos = $this->montarVencimentos($avaliacoes, $dataAtual, false);

        $ordemStatus = [
            'VENCIDO' => 1,
            'VENCE HOJE' => 2,
            'A VENCER' => 3,
            'COMPLETA' => 4,
        ];
        $vencimentos = $vencimentos->sortBy(function ($vencimento) use ($ordemStatus) {
            $status = $vencimento['status'] ?? 'COMPLETA';
            $prioridade = $ordemStatus[$status] ?? 999;
            $dias = 0;
            if ($status === 'VENCIDO') {
                $dias = $vencimento['dias_atraso'] ?? 0;
            } elseif ($status === 'A VENCER') {
                $dias = -($vencimento['dias_para_vencer'] ?? 0);
            }
            return [$prioridade, -$dias];
        })->values();

        if (!empty($filtros)) {
            $vencimentos = $this->aplicarFiltrosVencimentos($vencimentos, $filtros);
        }

        return $vencimentos->toArray();
    }

    /**
     * Aplica filtros à coleção de vencimentos (mesma lógica do controller/relatório).
     *
     * @param \Illuminate\Support\Collection $vencimentos
     * @param array $filtros status, nome, centroCusto, gestor, avaliacoes, cargo, funcao, definicao_contrato
     * @return \Illuminate\Support\Collection
     */
    public function aplicarFiltrosVencimentos($vencimentos, array $filtros): Collection
    {
        $status = strtoupper(trim((string) ($filtros['status'] ?? '')));
        $nome = trim((string) ($filtros['nome'] ?? ''));
        $centroCusto = trim((string) ($filtros['centroCusto'] ?? ''));
        $gestor = trim((string) ($filtros['gestor'] ?? ''));
        $avaliacoes = $filtros['avaliacoes'] ?? null;
        $cargo = trim((string) ($filtros['cargo'] ?? ''));
        $funcao = trim((string) ($filtros['funcao'] ?? ''));
        $definicaoContrato = trim((string) ($filtros['definicao_contrato'] ?? ''));

        return $vencimentos->filter(function ($v) use ($status, $nome, $centroCusto, $gestor, $avaliacoes, $cargo, $funcao, $definicaoContrato) {
            if ($status !== '' && ($v['status'] ?? '') !== $status) {
                return false;
            }
            if ($nome !== '' && stripos($v['colaborador'] ?? '', $nome) === false) {
                return false;
            }
            if ($avaliacoes !== '' && $avaliacoes !== null && (string) ($v['qnt_avaliacoes'] ?? '') !== (string) $avaliacoes) {
                return false;
            }
            if ($centroCusto !== '') {
                if ($centroCusto === '__SEM_CENTRO__' && (trim($v['centro_custo'] ?? '') !== '')) {
                    return false;
                }
                if ($centroCusto !== '__SEM_CENTRO__' && ($v['centro_custo'] ?? '') !== $centroCusto) {
                    return false;
                }
            }
            if ($gestor !== '') {
                if ($gestor === '__SEM_GESTOR__' && !empty(trim((string) ($v['gestor_id'] ?? '')))) {
                    return false;
                }
                if ($gestor !== '__SEM_GESTOR__' && (string) ($v['gestor_id'] ?? '') !== $gestor) {
                    return false;
                }
            }
            if ($cargo !== '' && ($v['cargo'] ?? '') !== $cargo) {
                return false;
            }
            if ($funcao !== '' && ($v['funcao'] ?? '') !== $funcao) {
                return false;
            }
            if ($definicaoContrato !== '' && ($v['definicao_contrato'] ?? '') !== $definicaoContrato) {
                return false;
            }
            return true;
        })->values();
    }

    public function gerarExcelS3(array $vencimentos, int $empresaId): ?array
    {
        $memoryInicial = memory_get_usage(true);

        try {
            // PhpSpreadsheet 5+ removeu Settings::setLibXmlLoaderOptions(); LIBXML_COMPACT não é mais configurável por essa API.

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Avaliações 90 Dias');

            $spreadsheet->getProperties()
                ->setCreator('Sistema MyBPIN')
                ->setTitle('Avaliações de 90 Dias - Vencimentos')
                ->setSubject('Avaliações')
                ->setDescription('Relatório de Avaliação de Experiência vencidas ou vencendo')
                ->setCategory('Relatórios');

            $cabecalhos = ['Colaborador', 'Cargo', 'Função', 'Centro de Custo', 'Gestor', 'Data de Vencimento', 'Status', 'Dias em Atraso', 'Observação', 'Avaliações Realizadas', 'Definição', 'Link Avaliação'];
            $coluna = 'A';
            foreach ($cabecalhos as $cabecalho) {
                $sheet->setCellValue($coluna . '1', $cabecalho);
                $coluna = str_increment($coluna);
            }

            $sheet->getStyle('A1:L1')->applyFromArray([
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4']
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ]);

            $linha = 2;
            $batchSize = 100;
            $contador = 0;

            foreach ($vencimentos as $venc) {
                $sheet->setCellValue('A' . $linha, $venc['colaborador']);
                $sheet->setCellValue('B' . $linha, $venc['cargo'] ?? '-');
                $sheet->setCellValue('C' . $linha, $venc['funcao'] ?? '-');
                $sheet->setCellValue('D' . $linha, $venc['centro_custo'] ?? '-');
                $sheet->setCellValue('E' . $linha, trim(($venc['gestor_nome'] ?? '-') . (!empty($venc['gestor_login']) ? ' ('.$venc['gestor_login'].')' : '')));
                $sheet->setCellValue('F' . $linha, $venc['prazo_vencido']);
                $sheet->setCellValue('G' . $linha, $venc['status']);
                $sheet->setCellValue('H' . $linha, $venc['dias_atraso'] > 0 ? $venc['dias_atraso'] : '-');
                $sheet->setCellValue('I' . $linha, $venc['observacao'] ?? '');
                $sheet->setCellValue('J' . $linha, $venc['avaliacao_status'] ?? '');
                $definicao = $venc['definicao_contrato'] ?? null;
                $sheet->setCellValue('K' . $linha, $definicao === 'prorroga' ? 'Prorroga o contrato' : ($definicao === 'finaliza' ? 'Finaliza o contrato' : '-'));
                $sheet->setCellValue('L' . $linha, $venc['link_avaliacao'] ?? '-');

                $linha++;
                $contador++;

                if ($contador % $batchSize === 0) {
                    gc_collect_cycles();
                }
            }

            $sheet->getColumnDimension('A')->setWidth(40); // Colaborador
            $sheet->getColumnDimension('B')->setWidth(28); // Cargo
            $sheet->getColumnDimension('C')->setWidth(28); // Função
            $sheet->getColumnDimension('D')->setWidth(36); // Centro de Custo
            $sheet->getColumnDimension('E')->setWidth(36); // Gestor
            $sheet->getColumnDimension('F')->setWidth(20); // Data de Vencimento
            $sheet->getColumnDimension('G')->setWidth(15); // Status
            $sheet->getColumnDimension('H')->setWidth(18); // Dias em Atraso
            $sheet->getColumnDimension('I')->setWidth(50); // Observação
            $sheet->getColumnDimension('J')->setWidth(28); // Avaliações Realizadas
            $sheet->getColumnDimension('K')->setWidth(22); // Definição
            $sheet->getColumnDimension('L')->setWidth(60); // Link Avaliação

            $nomeArquivo = 'avaliacao_experiencia_' . $empresaId . '_' . date('YmdHis') . '.xlsx';
            $caminhoTempLocal = sys_get_temp_dir() . '/' . $nomeArquivo;

            $writer = new Xlsx($spreadsheet);
            $writer->save($caminhoTempLocal);

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $writer);
            gc_collect_cycles();

            if (!file_exists($caminhoTempLocal)) {
                throw new \Exception('Arquivo Excel não foi criado');
            }

            $tamanhoArquivo = filesize($caminhoTempLocal);

            $caminhoS3 = 'relatorios/avaliacoes-90-dias/' . $nomeArquivo;
            $conteudoArquivo = file_get_contents($caminhoTempLocal);

            $uploadSuccess = Storage::disk('s3')->put($caminhoS3, $conteudoArquivo, [
                'visibility' => 'private',
                'ContentType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'ContentDisposition' => 'attachment; filename="' . $nomeArquivo . '"',
                'Metadata' => [
                    'empresa_id' => (string)$empresaId,
                    'data_geracao' => date('Y-m-d H:i:s'),
                    'tipo' => 'avaliacoes_90_dias'
                ]
            ]);

            if (!$uploadSuccess) {
                throw new \Exception('Falha ao fazer upload para S3');
            }

            // Grava também em disco-exportacao para aparecer na lista de exportações e download (padrão CIH)
            Storage::disk('disco-exportacao')->put($nomeArquivo, $conteudoArquivo, [
                'visibility' => 'private',
                'ContentType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'ContentDisposition' => 'attachment; filename="' . $nomeArquivo . '"',
            ]);

            $ttlMinutos = max(5, (int) config('filesystems.s3_temporary_url_ttl_minutes', 60));
            $urlTemporaria = Storage::disk('s3')->temporaryUrl($caminhoS3, now()->addMinutes($ttlMinutos));

            if (file_exists($caminhoTempLocal)) {
                unlink($caminhoTempLocal);
            }

            return [
                'url' => $urlTemporaria,
                'nome_arquivo' => $nomeArquivo,
                'caminho_s3' => $caminhoS3,
                'tamanho' => $tamanhoArquivo,
            ];
        } catch (\Exception $e) {
            Log::error('Erro ao gerar Excel S3', ['error' => $e->getMessage()]);

            if (isset($caminhoTempLocal) && file_exists($caminhoTempLocal)) {
                @unlink($caminhoTempLocal);
            }

            return null;
        }
    }

    private function verificarVencimento(AvaliacaoNoventaVencimento $avaliacao, string $dataAtual): ?array
    {
        $dataAtualCarbon = Carbon::createFromFormat('d/m/Y', $dataAtual)->startOfDay();
        $qntAvaliacoes = (int) ($avaliacao->qnt_feedback_count ?? 0);
        $definicaoContrato = $this->obterUltimaDefinicaoContrato($avaliacao);

        if ($this->avaliacaoEstaCompleta($qntAvaliacoes, $avaliacao, $definicaoContrato)) {
            return $this->resultadoAvaliacaoCompleta($avaliacao, $qntAvaliacoes);
        }

        // Com a 1ª avaliação feita (e contrato prorrogado), a data vigente é a da 2ª.
        if ($qntAvaliacoes >= 1) {
            if (empty($avaliacao->prazo_dia_final)) {
                return $this->resultadoAvaliacaoCompleta($avaliacao, $qntAvaliacoes);
            }

            return $this->montarResultadoPrazo(
                $avaliacao->prazo_dia_final,
                $dataAtualCarbon,
                'segunda'
            );
        }

        // Sem avaliações: acompanha a 1ª; se não houver, usa a 2ª.
        if (!empty($avaliacao->prazo_dia_inicial)) {
            return $this->montarResultadoPrazo(
                $avaliacao->prazo_dia_inicial,
                $dataAtualCarbon,
                'primeira'
            );
        }

        if (!empty($avaliacao->prazo_dia_final)) {
            return $this->montarResultadoPrazo(
                $avaliacao->prazo_dia_final,
                $dataAtualCarbon,
                'segunda'
            );
        }

        return null;
    }

    private function montarResultadoPrazo(string $prazoBr, Carbon $dataAtualCarbon, string $tipoAvaliacao): array
    {
        $prazo = Carbon::createFromFormat('d/m/Y', $prazoBr)->startOfDay();
        $diasAtraso = 0;
        $diasParaVencer = 0;

        if ($prazo->lt($dataAtualCarbon)) {
            $diasAtraso = (int) $dataAtualCarbon->diffInDays($prazo);
            $status = 'VENCIDO';
        } elseif ($prazo->equalTo($dataAtualCarbon)) {
            $status = 'VENCE HOJE';
        } else {
            $diasParaVencer = (int) $prazo->diffInDays($dataAtualCarbon);
            $status = 'A VENCER';
        }

        // Carbon 3 pode devolver diferença assinada; status usa valor absoluto.
        $diasAtraso = abs($diasAtraso);
        $diasParaVencer = abs($diasParaVencer);

        return [
            'prazo' => $prazoBr,
            'status' => $status,
            'dias_atraso' => $diasAtraso,
            'dias_para_vencer' => $diasParaVencer,
            'observacao' => $this->gerarObservacaoCompleta($diasAtraso, $diasParaVencer, $tipoAvaliacao),
        ];
    }

    private function resultadoAvaliacaoCompleta(AvaliacaoNoventaVencimento $avaliacao, int $qntAvaliacoes): array
    {
        $prazo = $qntAvaliacoes >= 1 && !empty($avaliacao->prazo_dia_final)
            ? $avaliacao->prazo_dia_final
            : ($avaliacao->prazo_dia_inicial ?: $avaliacao->prazo_dia_final ?: '—');

        return [
            'prazo' => $prazo,
            'status' => 'COMPLETA',
            'dias_atraso' => 0,
            'dias_para_vencer' => 0,
            'observacao' => 'Avaliação completa',
        ];
    }

    private function avaliacaoEstaCompleta(int $qntAvaliacoes, AvaliacaoNoventaVencimento $avaliacao, ?string $definicaoContrato): bool
    {
        if ($qntAvaliacoes >= self::MAX_AVALIACOES_PERMITIDAS) {
            return true;
        }

        // 1ª avaliação com "finaliza" encerra o ciclo; sem prazo final também não há 2ª.
        if ($qntAvaliacoes >= 1) {
            if ($definicaoContrato === 'finaliza') {
                return true;
            }

            if (empty($avaliacao->prazo_dia_final)) {
                return true;
            }
        }

        return false;
    }

    public function cicloEstaCompleto(AvaliacaoNoventaVencimento $avaliacao, ?int $qntAvaliacoes = null): bool
    {
        $quantidade = $qntAvaliacoes ?? (int) ($avaliacao->qnt_feedback_count ?? 0);
        $definicaoContrato = $this->obterUltimaDefinicaoContrato($avaliacao);

        return $this->avaliacaoEstaCompleta($quantidade, $avaliacao, $definicaoContrato);
    }

    private function obterUltimaDefinicaoContrato(AvaliacaoNoventaVencimento $avaliacao): ?string
    {
        if (!$avaliacao->relationLoaded('qntFeedback')) {
            $avaliacao->load('qntFeedback');
        }

        $ultimaQuantidade = $avaliacao->qntFeedback
            ->sortByDesc('quantidade_avaliacao')
            ->first();

        if (!$ultimaQuantidade || empty($ultimaQuantidade->definicao_contrato)) {
            return null;
        }

        return (string) $ultimaQuantidade->definicao_contrato;
    }

    private function rotuloQuantidadeAvaliacoes(int $qntAvaliacoes): string
    {
        if ($qntAvaliacoes <= 0) {
            return 'Nenhuma avaliação realizada';
        }

        if ($qntAvaliacoes === 1) {
            return '1ª avaliação realizada';
        }

        return '2ª avaliação realizada';
    }

    private function montarCamposEtapasExperiencia(
        AvaliacaoNoventaVencimento $avaliacao,
        int $qntAvaliacoes,
        bool $avaliacaoCompleta
    ): array {
        $prazoExperiencia = $avaliacao->FeedbackCurriculo->Admissao->prazo_experiencia ?? null;
        [$diasPrimeira, $diasSegunda] = $this->diasEtapasPrazoExperiencia($prazoExperiencia);

        $labelPrimeira = $diasPrimeira
            ? "1ª avaliação ({$diasPrimeira} dias)"
            : '1ª avaliação';
        $labelSegunda = ($diasPrimeira && $diasSegunda)
            ? '2ª avaliação (' . ($diasPrimeira + $diasSegunda) . ' dias)'
            : '2ª avaliação';

        $etapaPendente = null;
        $etapaLabel = null;
        if (!$avaliacaoCompleta) {
            if ($qntAvaliacoes <= 0) {
                $etapaPendente = 'primeira';
                $etapaLabel = $labelPrimeira;
            } elseif (!empty($avaliacao->prazo_dia_final)) {
                $etapaPendente = 'segunda';
                $etapaLabel = $labelSegunda;
            }
        }

        return [
            'prazo_experiencia' => $prazoExperiencia,
            'prazo_primeira' => $avaliacao->prazo_dia_inicial ?: null,
            'prazo_segunda' => $avaliacao->prazo_dia_final ?: null,
            'label_primeira' => $labelPrimeira,
            'label_segunda' => $labelSegunda,
            'etapa_pendente' => $etapaPendente,
            'etapa_pendente_label' => $etapaLabel,
        ];
    }

    /**
     * @return array{0: ?int, 1: ?int}
     */
    private function diasEtapasPrazoExperiencia(?string $prazoExperiencia): array
    {
        if (!$prazoExperiencia || !str_contains($prazoExperiencia, '+')) {
            return [null, null];
        }

        [$primeira, $segunda] = array_pad(explode('+', $prazoExperiencia, 2), 2, null);
        $diasPrimeira = is_numeric($primeira) ? (int) $primeira : null;
        $diasSegunda = is_numeric($segunda) ? (int) $segunda : null;

        return [$diasPrimeira, $diasSegunda];
    }

    private function prazoPendenteParaExibicao(AvaliacaoNoventaVencimento $avaliacao, int $qntAvaliacoes): ?string
    {
        if ($qntAvaliacoes >= 1) {
            return $avaliacao->prazo_dia_final ?: $avaliacao->prazo_dia_inicial;
        }

        return $avaliacao->prazo_dia_inicial ?: $avaliacao->prazo_dia_final;
    }

    private function gerarObservacaoCompleta(int $diasAtraso, int $diasParaVencer, string $tipoAvaliacao): string
    {
        $avaliacao = $tipoAvaliacao === 'primeira' ? '1ª Avaliação' : '2ª Avaliação';

        if ($diasAtraso > 0) {
            if ($diasAtraso <= 7) {
                return "$avaliacao - Atenção: Poucos dias de atraso";
            }
            if ($diasAtraso <= 15) {
                return "$avaliacao - Urgente: Atraso moderado";
            }
            return "$avaliacao - CRÍTICO: Atraso significativo";
        }

        if ($diasParaVencer > 0) {
            if ($diasParaVencer <= 7) {
                return "$avaliacao - Urgente: Vence em menos de 1 semana";
            }
            if ($diasParaVencer <= 15) {
                return "$avaliacao - Atenção: Vence em {$diasParaVencer} dias";
            }
            return "$avaliacao - Vence em {$diasParaVencer} dias";
        }

        return "$avaliacao - Vence hoje";
    }

    public static function formatBytes($bytes, $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * Gera token único para acesso público à avaliação
     *
     * @param int $feedbackId
     * @param int $diasValidade (padrão: 60 dias)
     * @return array ['token' => string, 'expiracao' => Carbon]
     */
    public function gerarTokenAvaliacao(int $feedbackId, int $diasValidade = 60): ?array
    {
        $token = bin2hex(random_bytes(32)); // 64 caracteres hexadecimais
        $expiracao = Carbon::now()->addDays($diasValidade);

    // Em contextos fora de request (ex.: queue), escopos globais de empresa podem depender de auth(); desabilita-os
    $vencimento = AvaliacaoNoventaVencimento::withoutGlobalScopes()
        ->where('feedback_id', $feedbackId)
        ->with('qntFeedback')
        ->withCount('qntFeedback')
        ->first();

        if ($vencimento) {
            $qntAvaliacoes = (int) ($vencimento->qnt_feedback_count ?? $vencimento->qntFeedback->count());
            if ($this->cicloEstaCompleto($vencimento, $qntAvaliacoes)) {
                Log::info('gerarTokenAvaliacao: ciclo já completo, bloqueando geração', [
                    'feedback_id' => $feedbackId,
                    'qnt_avaliacoes' => $qntAvaliacoes,
                ]);
                return null;
            }

            $vencimento->update([
                'token_avaliacao' => $token,
                'token_expiracao' => $expiracao,
                'avaliacao_realizada' => false
            ]);

            Log::info('Token de avaliação gerado', [
                'feedback_id' => $feedbackId,
                'token' => substr($token, 0, 10) . '...',
                'expiracao' => $expiracao->format('Y-m-d H:i:s')
            ]);
            return [
                'token' => $token,
                'expiracao' => $expiracao,
                'url' => url("/avaliacao-de-experiencia/{$token}")
            ];
        }

        Log::warning('gerarTokenAvaliacao: vencimento não encontrado para feedback', [
            'feedback_id' => $feedbackId,
        ]);
        return null;
    }

    /**
     * Valida token de avaliação e retorna dados se válido
     *
     * @param string $token
     * @return array|null ['valid' => bool, 'vencimento' => AvaliacaoNoventaVencimento|null, 'mensagem' => string]
     */
    public function validarTokenAvaliacao(string $token, $empresaId = null): ?array
    {
        $vencimento = AvaliacaoNoventaVencimento::where('token_avaliacao', $token)
            ->with('qntFeedback')
            ->withCount('qntFeedback')
            ->with([
                'FeedbackCurriculo:id,curriculo_id,empresa_id',
                'FeedbackCurriculo.Curriculo:id,nome',
                'FeedbackCurriculo.Admissao:id,feedback_id,status,centro_custo_id,cargo,funcao',
                'FeedbackCurriculo.Admissao.CentroCusto:id,gestor_id,label',
                'FeedbackCurriculo.Admissao.CentroCusto.Gestor:id,nome,login'
            ])
            ->when($empresaId, function ($query) use ($empresaId) {
                $query->whereHas('FeedbackCurriculo', function ($q) use ($empresaId) {
                    $q->where('empresa_id', $empresaId);
                });
            })
            ->first();

        if (!$vencimento) {
            return [
                'valid' => false,
                'vencimento' => null,
                'mensagem' => 'Token inválido ou não encontrado'
            ];
        }

        // Verifica se token expirou
        if ($vencimento->token_expiracao && Carbon::parse($vencimento->token_expiracao)->isPast()) {
            return [
                'valid' => false,
                'vencimento' => $vencimento,
                'mensagem' => 'Token expirado. Solicite um novo link ao RH.'
            ];
        }

        // Verifica se avaliação já foi realizada
        if ($vencimento->avaliacao_realizada) {
            return [
                'valid' => false,
                'vencimento' => $vencimento,
                'mensagem' => 'Esta avaliação já foi realizada anteriormente.'
            ];
        }

        $qntAvaliacoes = (int) ($vencimento->qnt_feedback_count ?? $vencimento->qntFeedback->count());
        if ($this->cicloEstaCompleto($vencimento, $qntAvaliacoes)) {
            return [
                'valid' => false,
                'vencimento' => $vencimento,
                'mensagem' => 'Ciclo de avaliação já foi concluído para este colaborador.'
            ];
        }

        return [
            'valid' => true,
            'vencimento' => $vencimento,
            'mensagem' => 'Token válido'
        ];
    }

    /**
     * Marca avaliação como realizada via token
     *
     * @param string $token
     * @return bool
     */
    public function marcarAvaliacaoRealizada(string $token): bool
    {
        try {
            $vencimento = AvaliacaoNoventaVencimento::where('token_avaliacao', $token)
                ->with('qntFeedback')
                ->withCount('qntFeedback')
                ->first();

            if (!$vencimento) {
                return false;
            }

            $qntAvaliacoes = (int) ($vencimento->qnt_feedback_count ?? $vencimento->qntFeedback->count());
            $definicaoContrato = $this->obterUltimaDefinicaoContrato($vencimento);
            $completa = $this->avaliacaoEstaCompleta($qntAvaliacoes, $vencimento, $definicaoContrato);

            // Se ainda falta a 2ª avaliação, libera o flag e invalida o token usado
            // para o RH gerar um novo link apontando para o próximo prazo.
            if ($completa) {
                $vencimento->update(['avaliacao_realizada' => true]);
            } else {
                $vencimento->update([
                    'avaliacao_realizada' => false,
                    'token_avaliacao' => null,
                    'token_expiracao' => null,
                ]);
            }

            Log::info('Avaliação marcada como realizada via token', [
                'feedback_id' => $vencimento->feedback_id,
                'token' => substr($token, 0, 10) . '...',
                'completa' => $completa,
                'qnt_avaliacoes' => $qntAvaliacoes,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Erro ao marcar avaliação como realizada', [
                'token' => substr($token, 0, 10) . '...',
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Regenera token expirado
     *
     * @param int $feedbackId
     * @param int $diasValidade
     * @return array|null
     */
    public function regenerarToken(int $feedbackId, int $diasValidade = 60): ?array
    {
        $vencimento = AvaliacaoNoventaVencimento::where('feedback_id', $feedbackId)
            ->with('qntFeedback')
            ->withCount('qntFeedback')
            ->first();

        if (!$vencimento) {
            return null;
        }

        $qntAvaliacoes = (int) ($vencimento->qnt_feedback_count ?? $vencimento->qntFeedback->count());
        if ($this->cicloEstaCompleto($vencimento, $qntAvaliacoes)) {
            Log::info('regenerarToken: ciclo já completo, bloqueando regeneração', [
                'feedback_id' => $feedbackId,
                'qnt_avaliacoes' => $qntAvaliacoes,
            ]);
            return null;
        }

        // Reseta o flag de avaliação realizada ao regenerar
        $vencimento->update(['avaliacao_realizada' => false]);

        return $this->gerarTokenAvaliacao($feedbackId, $diasValidade);
    }
}
