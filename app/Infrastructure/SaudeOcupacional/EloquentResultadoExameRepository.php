<?php

declare(strict_types=1);

namespace App\Infrastructure\SaudeOcupacional;

use App\Domain\SaudeOcupacional\Contracts\ResultadoExameRepository;
use App\Domain\SaudeOcupacional\Entities\ExameEncaminhamentoRef;
use App\Domain\SaudeOcupacional\Entities\ResultadoExameRegistro;
use App\Domain\SaudeOcupacional\Exceptions\ResultadoExameNaoEncontradoException;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\ExameFuncionario;
use App\Models\Examesesmt;

final class EloquentResultadoExameRepository implements ResultadoExameRepository
{
    public function buscarEncaminhamentoNoTenant(TenantId $tenantId, int $exameFuncionarioId): ?ExameEncaminhamentoRef
    {
        $exame = ExameFuncionario::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $exameFuncionarioId)
            ->first(['id', 'empresa_id', 'feedback_id', 'exame_tipo_id']);

        if (! $exame instanceof ExameFuncionario) {
            return null;
        }

        return new ExameEncaminhamentoRef(
            (int) $exame->id,
            TenantId::fromInt((int) $exame->empresa_id),
            (int) $exame->feedback_id,
            $exame->exame_tipo_id !== null ? (int) $exame->exame_tipo_id : null,
        );
    }

    public function buscarResultadoPorIdNoTenant(TenantId $tenantId, int $resultadoId): ?ResultadoExameRegistro
    {
        $modelo = Examesesmt::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $resultadoId)
            ->first();

        if (! $modelo instanceof Examesesmt) {
            return null;
        }

        return $this->toEntity($modelo);
    }

    public function encontrarIdResultadoPorExame(TenantId $tenantId, int $exameFuncionarioId): ?int
    {
        $id = Examesesmt::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('exame_funcionario_id', $exameFuncionarioId)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * @param  array<string, mixed>|null  $resultadoJson
     */
    public function criarResultado(
        TenantId $tenantId,
        ExameEncaminhamentoRef $encaminhamento,
        bool $exameRealizado,
        ?array $resultadoJson,
        ?string $dataRealizacaoBr,
        ?string $dataVencimentoBr,
        bool $marcarComoAtual,
        ?int $usuarioId,
    ): ResultadoExameRegistro {
        $modelo = Examesesmt::create([
            'empresa_id' => $tenantId->valor(),
            'exame_funcionario_id' => $encaminhamento->exameFuncionarioId(),
            'feedback_id' => $encaminhamento->feedbackId(),
            'exame_realizado' => $exameRealizado,
            'resultado' => $resultadoJson,
            'data_realizacao' => $exameRealizado ? $dataRealizacaoBr : null,
            'data_vencimento' => $exameRealizado ? $dataVencimentoBr : null,
            'vencido' => false,
            'atual' => false,
            'user_id' => $usuarioId,
        ]);

        if ($marcarComoAtual) {
            $this->marcarResultadoComoAtualNoTenant($tenantId, $encaminhamento->feedbackId(), $modelo, $usuarioId);
        }

        $modelo->refresh();

        return $this->toEntity($modelo);
    }

    /**
     * @param  array<string, mixed>|null  $resultadoJson
     */
    public function atualizarResultado(
        TenantId $tenantId,
        int $resultadoId,
        bool $exameRealizado,
        ?array $resultadoJson,
        ?string $dataRealizacaoBr,
        ?string $dataVencimentoBr,
        bool $recalcularVencimento,
        bool $marcarComoAtual,
        ?int $usuarioId,
    ): ResultadoExameRegistro {
        $modelo = Examesesmt::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $resultadoId)
            ->lockForUpdate()
            ->first();

        if (! $modelo instanceof Examesesmt) {
            throw new ResultadoExameNaoEncontradoException('Resultado de exame não encontrado.');
        }

        $dadosAtualizar = [
            'exame_realizado' => $exameRealizado,
            'resultado' => $resultadoJson,
            'user_id' => $usuarioId ?? $modelo->user_id,
        ];

        if ($exameRealizado) {
            if ($recalcularVencimento) {
                $dadosAtualizar['data_realizacao'] = $dataRealizacaoBr;
                $dadosAtualizar['data_vencimento'] = $dataVencimentoBr;
            }
        } else {
            $dadosAtualizar['data_realizacao'] = null;
            $dadosAtualizar['data_vencimento'] = null;
        }

        $modelo->update($dadosAtualizar);

        if ($marcarComoAtual && $modelo->feedback_id !== null) {
            $this->marcarResultadoComoAtualNoTenant($tenantId, (int) $modelo->feedback_id, $modelo, $usuarioId);
        }

        $modelo->refresh();

        return $this->toEntity($modelo);
    }

    private function marcarResultadoComoAtualNoTenant(
        TenantId $tenantId,
        int $feedbackId,
        Examesesmt $modelo,
        ?int $usuarioId,
    ): void {
        Examesesmt::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('feedback_id', $feedbackId)
            ->update(['atual' => 0]);

        $modelo->update([
            'atual' => 1,
            'user_id' => $usuarioId ?? $modelo->user_id,
        ]);
    }

    private function toEntity(Examesesmt $modelo): ResultadoExameRegistro
    {
        return new ResultadoExameRegistro(
            (int) $modelo->id,
            TenantId::fromInt((int) $modelo->empresa_id),
            (int) $modelo->exame_funcionario_id,
            (int) $modelo->feedback_id,
            (bool) $modelo->exame_realizado,
            (bool) $modelo->atual,
            (bool) $modelo->vencido,
            $modelo->data_realizacao_br,
            $modelo->data_vencimento_br,
        );
    }
}
