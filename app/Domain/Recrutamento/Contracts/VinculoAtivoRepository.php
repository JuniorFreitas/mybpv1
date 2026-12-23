<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Contracts;

interface VinculoAtivoRepository
{
    /** Status da admissão ativa ligada ao feedback; null = sem admissão ativa. */
    public function statusAdmissaoAtiva(int $feedbackId): ?string;

    /**
     * Vínculo ativo da pessoa nesta empresa.
     *
     * @return array{feedback_id: int, status: string}|null
     */
    public function vinculoAtivoNaEmpresa(int $curriculoId, int $empresaId): ?array;
}
