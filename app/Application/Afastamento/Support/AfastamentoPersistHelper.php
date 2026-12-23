<?php

declare(strict_types=1);

namespace App\Application\Afastamento\Support;

use App\Application\Afastamento\DTOs\ItemAfastamentoInput;
use App\Domain\Afastamento\Contracts\AfastamentoAnexoGateway;
use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Afastamento\Entities\AfastamentoParaCriar;
use App\Domain\Afastamento\ValueObjects\AnexoTemporarioRef;
use App\Domain\Afastamento\ValueObjects\PeriodoAfastamento;
use App\Domain\Shared\ValueObjects\TenantId;

/**
 * Helper compartilhado entre os casos de uso de Afastamento para evitar duplicação
 * na conversão de entrada e na persistência com anexos.
 */
final class AfastamentoPersistHelper
{
    public static function montarParaCriar(
        ItemAfastamentoInput $item,
        int $feedbackId,
        ?int $usuarioId,
    ): AfastamentoParaCriar {
        $anexos = [];
        foreach ($item->anexos as $anexoRaw) {
            $ref = AnexoTemporarioRef::fromArray($anexoRaw);
            if ($ref !== null) {
                $anexos[] = $ref;
            }
        }

        return new AfastamentoParaCriar(
            feedbackId: $feedbackId,
            motivo: $item->motivo,
            periodo: PeriodoAfastamento::fromStringBr($item->periodo),
            observacao: $item->observacao,
            cadastradoPorId: $usuarioId,
            anexos: $anexos,
            anexosExcluirIds: $item->anexosDel,
        );
    }

    public static function gravarNovoComAnexos(
        AfastamentoRepository $repository,
        AfastamentoAnexoGateway $anexoGateway,
        AfastamentoParaCriar $dados,
        TenantId $tenantId,
    ): int {
        $afastamentoId = $repository->criar($dados, $tenantId);

        foreach ($dados->anexosExcluirIds as $anexoId) {
            $anexoGateway->excluirAnexoDoTenant($anexoId, $tenantId, $dados->cadastradoPorId);
        }

        foreach ($dados->anexos as $anexo) {
            $anexoGateway->anexarTemporario($afastamentoId, $anexo, $tenantId, $dados->cadastradoPorId);
        }

        return $afastamentoId;
    }
}
