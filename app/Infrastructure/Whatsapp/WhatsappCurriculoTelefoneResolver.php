<?php

namespace App\Infrastructure\Whatsapp;

use App\Domain\Whatsapp\ValueObjects\TelefoneWhatsapp;
use App\Models\TelefoneCurriculo;

class WhatsappCurriculoTelefoneResolver
{
    public function telefonePrincipalPermiteWhatsapp(?TelefoneCurriculo $telefone): bool
    {
        if ($telefone === null) {
            return false;
        }

        if ($telefone->tipo !== TelefoneCurriculo::TIPO_WHATS) {
            return false;
        }

        return TelefoneWhatsapp::fromRaw((string) $telefone->numero)->ehValido();
    }

    public function resolverPrincipalWhatsapp(int $curriculoId): ?TelefoneCurriculo
    {
        $telefone = TelefoneCurriculo::query()
            ->select(['id', 'curriculo_id', 'tipo', 'numero', 'pais', 'principal'])
            ->where('curriculo_id', $curriculoId)
            ->where('principal', true)
            ->first();

        return $this->telefonePrincipalPermiteWhatsapp($telefone) ? $telefone : null;
    }
}
