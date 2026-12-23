<?php

declare(strict_types=1);

namespace App\Domain\Movimentacao\Enums;

enum TipoMovimentacao: string
{
    case DEMISSAO = 'demissao';
    case FERIAS = 'ferias';
    case MUDANCA_CARGO = 'mudanca_cargo';
    case TRANSFERENCIA = 'transferencia';
    case INTERMITENTE_FIXO = 'intermitente_fixo';
    case VALOR_EXTRA = 'valor_extra';
    case REQUISICAO_VAGA = 'requisicao_vaga';
    case ADMISSAO = 'admissao';

    /** Na etapa do gestor vale a regra da D-020; a Transferência tem fluxo próprio. */
    public function exigeGestorEscolhido(): bool
    {
        return $this !== self::TRANSFERENCIA;
    }
}
