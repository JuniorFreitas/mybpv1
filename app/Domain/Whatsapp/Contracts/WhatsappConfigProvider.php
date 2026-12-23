<?php

declare(strict_types=1);

namespace App\Domain\Whatsapp\Contracts;

use App\Domain\Whatsapp\Enums\TipoMensagemWhatsapp;

interface WhatsappConfigProvider
{
    /**
     * @return array{nome_exibicao: string, telefone_contato: string, endereco_completo: string, texto_assinatura: ?string}
     */
    public function resolveContactData(int $empresaId): array;

    public function getTemplateCorpo(int $empresaId, TipoMensagemWhatsapp $tipo): string;

    public function isModuloHabilitado(int $empresaId, string $modulo): bool;
}
