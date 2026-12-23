<?php

declare(strict_types=1);

namespace App\Domain\SaudeOcupacional\Contracts;

use App\Domain\SaudeOcupacional\Entities\ExameEncaminhamentoRef;
use App\Domain\SaudeOcupacional\Entities\ResultadoExameRegistro;
use App\Domain\Shared\ValueObjects\TenantId;

interface ResultadoExameRepository
{
    public function buscarEncaminhamentoNoTenant(TenantId $tenantId, int $exameFuncionarioId): ?ExameEncaminhamentoRef;

    public function buscarResultadoPorIdNoTenant(TenantId $tenantId, int $resultadoId): ?ResultadoExameRegistro;

    public function encontrarIdResultadoPorExame(TenantId $tenantId, int $exameFuncionarioId): ?int;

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
    ): ResultadoExameRegistro;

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
    ): ResultadoExameRegistro;
}
