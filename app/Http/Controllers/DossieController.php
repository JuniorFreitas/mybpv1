<?php

namespace App\Http\Controllers;

use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Jobs\AssinaturaDigital\JobProcessarEnvioAssinatura;
use App\Models\Arquivo;
use App\Models\Cliente;
use App\Models\DocumentoParaAssinatura;
use App\Models\DossieTipo;
use App\Models\FeedbackCurriculo;
use App\Models\LogHistorico;
use App\Models\User;
use App\Scopes\ScopeOrderFeedback;
use App\Services\AssinaturaDigital\AssinaturaCotaService;
use App\Services\Dossie\DossiePdfService;
use App\Services\Dossie\DossieTipoService;
use App\Support\RuntimePublicId;
use DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use MasterTag\DataHora;

class DossieController extends Controller
{
    public function __construct(private DossieTipoService $dossieTipoService) {}

    public function show(Request $request, $feedback)
    {
        $feedback_id = (int) $feedback;
        $empresaId = (int) auth()->user()->empresa_id;
        $feedback = $this->feedbackDaEmpresa($feedback_id, $empresaId);
        $feedback->load(
            array_merge(
                $this->dossieTipoService->listarRelacionamentosEager($empresaId),
                ['Curriculo:id,nome,email,cpf', 'Curriculo.User:id,login', 'Curriculo.FotoTres']
            )
        );

        // Remove o prefixo 'get_documento_relacionado_' das chaves do objeto $feedback
        $formattedFeedback = [];
        foreach ($feedback->toArray() as $key => $value) {
            $formattedKey = preg_replace('/^get_documento_relacionado_/', '', $key);
            $formattedFeedback[$formattedKey] = $value;
        }

        $formattedFeedback['foto_tres'] = $feedback->Curriculo && $feedback->Curriculo->FotoTres
            ? $feedback->Curriculo->FotoTres->values()->all()
            : [];

        $tiposDocumento = $this->dossieTipoService->tiposDocumentoAssinatura($empresaId);
        $docs = empty($tiposDocumento)
            ? collect()
            : DocumentoParaAssinatura::withoutGlobalScopes()
                ->select(['id', 'token', 'status', 'arquivo_assinado_id', 'tipo_documento', 'documentable_id'])
                ->where('empresa_id', $empresaId)
                ->where('documentable_type', FeedbackCurriculo::class)
                ->where('documentable_id', $feedback_id)
                ->whereIn('tipo_documento', $tiposDocumento)
                ->orderBy('id', 'desc')
                ->get();

        $documentosParaAssinatura = [];
        foreach ($docs as $doc) {
            $tipoModelo = $this->dossieTipoService->tipoDocumentoParaTipoModelo($doc->tipo_documento, $empresaId);
            if (! isset($documentosParaAssinatura[$tipoModelo])) {
                $documentosParaAssinatura[$tipoModelo] = [
                    'id' => $doc->id,
                    'token' => $doc->token,
                    'status' => $doc->status,
                    'arquivo_assinado_id' => $doc->arquivo_assinado_id,
                    'tipo_documento' => $doc->tipo_documento,
                ];
            }
        }

        $formattedFeedback['public_id'] = RuntimePublicId::encode((int) $feedback_id);

        return [
            'dossie' => $formattedFeedback,
            'secoes' => $this->dossieTipoService->listarSecoes($empresaId),
            'relacionamentos' => $this->dossieTipoService->listarRelacionamentosFormatados($empresaId),
            'documentos_para_assinatura' => $documentosParaAssinatura,
        ];
    }

    public function store(Request $request, $feedback)
    {
        $empresaIdAuth = (int) auth()->user()->empresa_id;
        $feedback = $this->feedbackDaEmpresa((int) $feedback, $empresaIdAuth);
        $empresaId = (int) $feedback->empresa_id;
        $dados = $request->input();

        try {
            DB::beginTransaction();

            foreach ($this->dossieTipoService->listarChaves($empresaId) as $type) {
                $this->handleDocument($type, $dados, $feedback, $empresaId);
            }

            $this->handleFotoTresCurriculo($dados, $feedback);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            \Log::warning('Erro ao salvar dossiê', [
                'feedback_id' => $feedback->id,
                'empresa_id' => $empresaId,
                'user_id' => auth()->id(),
                'exception' => $e->getMessage(),
            ]);

            return response()->json(['msg' => 'Não foi possível salvar o dossiê. Tente novamente.'], 400);
        }
    }

    private function handleDocument($type, $dados, $feedback, ?int $empresaId = null)
    {
        $deleteKey = $type.'Del';
        $secoesPorChave = collect($this->dossieTipoService->listarSecoes($empresaId))->keyBy('chave');
        $secao = $secoesPorChave->get($type);

        $label = $secao['label'] ?? strtoupper(str_replace('_', ' ', $type));
        $tipo = $secao['tipo'] ?? \Str::studly($type);
        $relacionamento = 'getDocumentoRelacionado'.$tipo;

        // Remove documentos marcados para exclusão
        if (isset($dados[$deleteKey])) {
            foreach ($dados[$deleteKey] as $id_anexo) {
                $arquivo = $this->arquivoDossieDoFeedback((int) $id_anexo, $feedback);
                if ($arquivo) {
                    $arquivo->excluir();
                    LogHistorico::createLog($feedback->id, "Removeu $label");
                }
            }
        }

        // Adiciona documentos
        if (isset($dados[$type])) {
            foreach ($dados[$type] as $anexo) {
                $arquivo = $this->arquivoTemporarioDoUsuario((int) ($anexo['id'] ?? 0), (string) ($anexo['chave'] ?? ''));
                if (! $arquivo) {
                    continue;
                }
                if (! empty($anexo['nome'])) {
                    $arquivo->nome = $anexo['nome'];
                    $arquivo->save();
                }
                $this->attachFileToFeedback($feedback, $relacionamento, $tipo, $label, $arquivo);
            }
        }
    }

    // Método privado para anexar arquivo ao feedback e registrar no log
    private function attachFileToFeedback($feedback, $relacionamento, $tipo, $label, $arquivo)
    {
        $arquivo->temporario = false;
        $arquivo->chave = '';
        $arquivo->save();

        $feedback->$relacionamento()->attach($arquivo->id, [
            'curriculo_id' => $feedback->curriculo_id,
            'tipo' => $tipo,
            'label' => $label,
        ]);

        LogHistorico::createLog($feedback->id, "Inseriu $label");
    }

    /**
     * Foto 3x4 do currículo (mesmo fluxo do processo de admissão: disco fotocurriculo + pivot documentos_curriculos).
     */
    private function handleFotoTresCurriculo(array $dados, FeedbackCurriculo $feedback): void
    {
        $curriculo = $feedback->Curriculo;
        if (! $curriculo) {
            return;
        }

        if (isset($dados['foto_tresDel'])) {
            foreach ($dados['foto_tresDel'] as $id_anexo) {
                $arquivo = Arquivo::query()
                    ->whereKey((int) $id_anexo)
                    ->where('disco', Arquivo::DISCO_FOTOCURRICULO)
                    ->first();
                if (! $arquivo) {
                    continue;
                }
                $vinculado = $curriculo->FotoTres()->where('arquivos.id', $arquivo->id)->exists();
                $temporarioProprio = $arquivo->temporario && (int) $arquivo->quem_enviou === (int) auth()->id();
                if (! $vinculado && ! $temporarioProprio) {
                    continue;
                }
                $arquivo->excluir();
                LogHistorico::createLog($feedback->id, 'Removeu FOTO 3X4');
            }
        }

        if (! isset($dados['foto_tres'])) {
            return;
        }

        foreach ($dados['foto_tres'] as $anexo) {
            $arquivo = $this->arquivoTemporarioDoUsuario(
                (int) ($anexo['id'] ?? 0),
                (string) ($anexo['chave'] ?? ''),
                Arquivo::DISCO_FOTOCURRICULO
            );
            if (! $arquivo) {
                continue;
            }
            if (! empty($anexo['nome'])) {
                $arquivo->nome = $anexo['nome'];
                $arquivo->save();
            }
            if ($curriculo->FotoTres()->where('arquivos.id', $arquivo->id)->exists()) {
                continue;
            }
            $arquivo->temporario = false;
            $arquivo->chave = '';
            $arquivo->save();
            $curriculo->FotoTres()->attach($arquivo->id, ['tipo' => 'foto3x4']);
            LogHistorico::createLog($feedback->id, 'Inseriu FOTO 3X4');
        }
    }

    // Anexos-------------------------------------------------
    public function uploadAnexos(Request $request)
    {
        return Arquivo::uploadAnexos($request, Arquivo::MIMEAPENASIMAGENSPDF, Arquivo::DISCO_DOSSIE);
    }

    public function uploadFotoTres(Request $request)
    {
        return Arquivo::uploadAnexos($request, Arquivo::MIMEAPENASIMAGENS, Arquivo::DISCO_FOTOCURRICULO);
    }

    public function anexoShow(Request $request, $arquivo)
    {
        $model = $this->autorizarArquivoDossie((string) $arquivo);

        return Arquivo::anexoShow(
            $model->disco ?: Arquivo::DISCO_DOSSIE,
            Arquivo::sanitizarPathStorage((string) $arquivo)
        );
    }

    public function anexoDelete(Request $request, $arquivo)
    {
        $model = $this->autorizarArquivoDossie((string) $arquivo, true);

        return Arquivo::anexoDelete($model->disco ?: Arquivo::DISCO_DOSSIE, Arquivo::sanitizarPathStorage((string) $arquivo));
    }

    // anexo ou foto
    public function download(Request $request, $arquivo)
    {
        $model = $this->autorizarArquivoDossie((string) $arquivo);

        return Arquivo::anexoDownload($model->disco ?: Arquivo::DISCO_DOSSIE, Arquivo::sanitizarPathStorage((string) $arquivo));
    }

    //    DOWNLOAD MODELOS DE IMPRESSÃO COM OS DADOS DOS FUNCIONÁRIOS

    public function downloadModelo(DossiePdfService $dossiePdfService, string $tipo_modelo, string $publicId)
    {
        try {
            $feedbackId = RuntimePublicId::decode($publicId);
        } catch (\InvalidArgumentException $e) {
            abort(404);
        }

        $empresaIdAuth = (int) (auth()->user()->empresa_id ?? 0);
        $colaborador = $this->feedbackDaEmpresa($feedbackId, $empresaIdAuth);
        $colaborador->load([
            'Curriculo.User',
            'Admissao.DadosAdmissoes',
            'VagaAberta.VagaSelecionada',
        ]);

        if (! $colaborador->Curriculo?->User || ! $colaborador->Admissao) {
            abort(404, 'Registro não encontrado para geração do modelo.');
        }

        $tipoDossie = $this->dossieTipoService->porTipoModelo($tipo_modelo, (int) $colaborador->empresa_id);
        if (! $tipoDossie || (! (bool) $tipoDossie->tem_modelo && ! (bool) $tipoDossie->modelo_arquivo_id)) {
            abort(404, 'Modelo de dossiê não disponível para esta empresa.');
        }

        $cliente = Cliente::whereId($colaborador->Curriculo->User->empresa_id)->first();
        if (! $cliente) {
            abort(404, 'Empresa do colaborador não encontrada.');
        }

        $arquivoModelo = $this->dossieTipoService->modeloArquivo($tipo_modelo, (int) $colaborador->empresa_id);
        if ($arquivoModelo && $arquivoModelo->file) {
            $this->autorizarArquivoModeloTipo($arquivoModelo, (int) $colaborador->empresa_id);

            return Arquivo::anexoDownload($arquivoModelo->disco ?: Arquivo::DISCO_DOSSIE, $arquivoModelo->file);
        }

        $solicitante = User::select('nome')->find(auth()->id());
        $pdf = $dossiePdfService->gerar(
            $colaborador,
            $cliente,
            $tipo_modelo,
            $solicitante?->nome ?? 'Sistema'
        );

        return $pdf->stream($tipo_modelo.(new DataHora)->nomeUnico().'.pdf');
    }

    /**
     * Envia documento do dossiê para assinatura digital.
     * Fluxo assíncrono: valida e enfileira job para gerar PDF/criar envio em background.
     */
    public function enviarParaAssinatura(Request $request)
    {
        $empresaIdAuth = (int) auth()->user()->empresa_id;
        $tiposModeloValidos = $this->dossieTipoService->tiposModeloAssinatura($empresaIdAuth);
        $request->validate([
            'tipo_modelo' => 'required|string|in:'.implode(',', $tiposModeloValidos ?: ['__nenhum__']),
            'curriculo_id' => 'required|integer',
            'feedback_id' => 'required|integer',
            'signatarios' => 'required|array|min:1',
            'signatarios.*.email' => 'required|email',
            'signatarios.*.nome' => 'required|string|max:255',
            'signatarios.*.cpf' => 'nullable|string|max:14',
            'signatarios.*.user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('empresa_id', $empresaIdAuth)),
            ],
        ]);

        $colaborador = FeedbackCurriculo::with(['Curriculo', 'Admissao'])
            ->whereCurriculoId($request->curriculo_id)
            ->whereId($request->feedback_id)
            ->where('empresa_id', $empresaIdAuth)
            ->first();
        if (! $colaborador) {
            return response()->json(['success' => false, 'message' => 'Registro não encontrado.'], 404);
        }
        if (! $colaborador->Admissao) {
            return response()->json(['success' => false, 'message' => 'É necessário existir admissão vinculada ao colaborador para enviar documento para assinatura.'], 400);
        }
        if (! $colaborador->Curriculo) {
            return response()->json(['success' => false, 'message' => 'Dados do currículo não encontrados.'], 400);
        }

        $empresaId = (int) $colaborador->empresa_id;
        try {
            app(AssinaturaCotaService::class)->validarDisponibilidadeOrFail($empresaId);
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => MensagemErroSegura::paraUsuario($e)], 422);
        }
        $tipo_modelo = $request->tipo_modelo;
        JobProcessarEnvioAssinatura::dispatch(
            JobProcessarEnvioAssinatura::TIPO_DOSSIE,
            $empresaId,
            auth()->id(),
            [
                'tipo_modelo' => $tipo_modelo,
                'curriculo_id' => (int) $request->curriculo_id,
                'feedback_id' => (int) $request->feedback_id,
            ],
            $request->signatarios
        );

        \Log::info('AssinaturaDigital [dossie]: envio enfileirado', ['feedback_id' => $request->feedback_id, 'tipo' => $tipo_modelo]);

        return response()->json([
            'success' => true,
            'message' => 'Solicitação recebida. O documento será processado e enviado para assinatura.',
        ], 202);
    }

    private function feedbackDaEmpresa(int $feedbackId, int $empresaIdAuth): FeedbackCurriculo
    {
        if ($empresaIdAuth <= 0 || $feedbackId <= 0) {
            abort(404, 'Registro não encontrado.');
        }

        $feedback = FeedbackCurriculo::withoutGlobalScope(ScopeOrderFeedback::class)
            ->whereKey($feedbackId)
            ->where('empresa_id', $empresaIdAuth)
            ->first();

        if (! $feedback) {
            abort(404, 'Registro não encontrado.');
        }

        return $feedback;
    }

    /**
     * Autoriza anexo do disco dossiê: temporário só do uploader; permanente via pivot dossie da empresa
     * ou modelo vinculado a tipo acessível à empresa.
     */
    private function autorizarArquivoDossie(string $arquivo, bool $somenteTemporario = false): Arquivo
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $path = Arquivo::sanitizarPathStorage($arquivo);
        $model = Arquivo::query()
            ->where('disco', Arquivo::DISCO_DOSSIE)
            ->where(function ($query) use ($path) {
                $query->where('file', $path)->orWhere('thumb', $path);
            })
            ->first();

        if (! $model) {
            abort(404);
        }

        if ($model->temporario) {
            if ((int) $model->quem_enviou === (int) $user->id) {
                return $model;
            }
            abort(404);
        }

        if ($somenteTemporario) {
            abort(404);
        }

        $autorizado = DB::table('dossie as d')
            ->join('feedback_curriculos as f', 'f.id', '=', 'd.feedback_id')
            ->where('d.arquivo_id', $model->id)
            ->where('f.empresa_id', $user->empresa_id)
            ->whereNull('f.deleted_at')
            ->exists();

        if (! $autorizado) {
            $autorizado = DossieTipo::query()
                ->where('modelo_arquivo_id', $model->id)
                ->where(function ($query) use ($user) {
                    $query->whereNull('empresa_id')->orWhere('empresa_id', $user->empresa_id);
                })
                ->exists();
        }

        if (! $autorizado) {
            abort(404);
        }

        return $model;
    }

    private function autorizarArquivoModeloTipo(Arquivo $arquivo, int $empresaId): void
    {
        $ok = DossieTipo::query()
            ->where('modelo_arquivo_id', $arquivo->id)
            ->where(function ($query) use ($empresaId) {
                $query->whereNull('empresa_id')->orWhere('empresa_id', $empresaId);
            })
            ->exists();

        if (! $ok) {
            abort(404, 'Modelo de dossiê não disponível para esta empresa.');
        }
    }

    private function arquivoDossieDoFeedback(int $arquivoId, FeedbackCurriculo $feedback): ?Arquivo
    {
        if ($arquivoId <= 0) {
            return null;
        }

        $vinculado = DB::table('dossie')
            ->where('arquivo_id', $arquivoId)
            ->where('feedback_id', $feedback->id)
            ->exists();

        if (! $vinculado) {
            return null;
        }

        return Arquivo::query()->whereKey($arquivoId)->where('disco', Arquivo::DISCO_DOSSIE)->first();
    }

    private function arquivoTemporarioDoUsuario(int $arquivoId, string $chave, string $disco = Arquivo::DISCO_DOSSIE): ?Arquivo
    {
        if ($arquivoId <= 0 || $chave === '') {
            return null;
        }

        return Arquivo::query()
            ->whereKey($arquivoId)
            ->where('chave', $chave)
            ->where('disco', $disco)
            ->where('temporario', true)
            ->where('quem_enviou', auth()->id())
            ->first();
    }
}
