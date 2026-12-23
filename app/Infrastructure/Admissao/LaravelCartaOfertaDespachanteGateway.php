<?php

declare(strict_types=1);

namespace App\Infrastructure\Admissao;

use App\Classes\ZapNotificacao;
use App\Domain\Admissao\Contracts\CartaOfertaDespachanteGateway;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Domain\Whatsapp\Enums\TipoMensagemWhatsapp;
use App\Domain\Whatsapp\Services\WhatsappMessageFactory;
use App\Http\Controllers\Api\IntegraSgiMybpController;
use App\Infrastructure\Whatsapp\WhatsappCurriculoTelefoneResolver;
use App\Infrastructure\Whatsapp\WhatsappNotificationGateService;
use App\Jobs\AssinaturaDigital\JobProcessarEnvioAssinatura;
use App\Jobs\Entrevista\JobEnvioDocumento;
use App\Models\CartaOferta;
use App\Models\Cliente;
use App\Services\Preadmissao\DocumentosPreAdmissaoAcessoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class LaravelCartaOfertaDespachanteGateway implements CartaOfertaDespachanteGateway
{
    public function despacharEnvioAssinatura(TenantId $tenantId, int $cartaOfertaId, int $usuarioId): void
    {
        JobProcessarEnvioAssinatura::dispatch(
            JobProcessarEnvioAssinatura::TIPO_CARTA_OFERTA,
            $tenantId->valor(),
            $usuarioId,
            ['carta_oferta_id' => $cartaOfertaId],
            [],
        );
    }

    public function sincronizarSgiSeNecessario(mixed $payloadSgi): void
    {
        IntegraSgiMybpController::integra($payloadSgi);
    }

    public function notificarPosAceiteRh(TenantId $tenantId, int $cartaOfertaId, int $usuarioId): void
    {
        try {
            $cartaOferta = CartaOferta::withoutGlobalScopes()
                ->where('empresa_id', $tenantId->valor())
                ->where('id', $cartaOfertaId)
                ->with(['Curriculo' => static fn ($q) => $q->withoutGlobalScopes()->select(['id', 'nome', 'email'])])
                ->first();

            if (! $cartaOferta instanceof CartaOferta) {
                return;
            }

            $empresaApelido = Cliente::withoutGlobalScopes()
                ->where('id', $tenantId->valor())
                ->value('apelido') ?: '';

            $urlDocumentos = app(DocumentosPreAdmissaoAcessoService::class)
                ->urlPublica($tenantId->valor(), (int) $cartaOferta->curriculo_id, $empresaApelido);

            if ($cartaOferta->Curriculo && $cartaOferta->Curriculo->email) {
                JobEnvioDocumento::dispatch([
                    'nome' => $cartaOferta->Curriculo->nome,
                    'email' => $cartaOferta->Curriculo->email,
                    'empresa_id' => $tenantId->valor(),
                    'url_documento' => $urlDocumentos,
                    'url_checklist' => route('download-checklist', ['empresa' => $empresaApelido]),
                ]);
            }

            $telefone = app(WhatsappCurriculoTelefoneResolver::class)
                ->resolverPrincipalWhatsapp((int) $cartaOferta->curriculo_id);

            if (
                $telefone
                && app(WhatsappNotificationGateService::class)->podeEnviar(
                    TipoMensagemWhatsapp::CartaOfertaGerencial,
                    $tenantId->valor(),
                )
            ) {
                $destino = $telefone->sonumero;
                if ((string) config('app.ambiente', 'local') !== 'prod') {
                    $zapTelAtivo = DB::table('zap_numeros')->where('ativo', true)->first();
                    $destino = $zapTelAtivo ? $zapTelAtivo->telefone : '559899023762';
                }

                $mensagemWhats = app(WhatsappMessageFactory::class)->render(
                    TipoMensagemWhatsapp::CartaOfertaGerencial,
                    $tenantId->valor(),
                    [
                        'nome_destinatario' => $cartaOferta->Curriculo->nome ?? '',
                        'url_documentos' => $urlDocumentos,
                    ]
                );

                (new ZapNotificacao)->enviar([
                    'enviado_id' => $usuarioId,
                    'telefone' => preg_replace('/[^0-9]/', '', (string) $destino),
                    'mensagem' => $mensagemWhats,
                    '_whatsapp_meta' => ZapNotificacao::meta(
                        TipoMensagemWhatsapp::CartaOfertaGerencial,
                        $tenantId->valor(),
                    ),
                    'anexo' => [
                        'arquivo' => CartaOferta::checklistArquivo($empresaApelido),
                        'tipo' => 'pdf',
                    ],
                ]);
            }
        } catch (Throwable) {
            Log::error('Falha na notificação pós-aceite da carta oferta', [
                'carta_id' => $cartaOfertaId,
                'empresa_id' => $tenantId->valor(),
            ]);
        }
    }
}
