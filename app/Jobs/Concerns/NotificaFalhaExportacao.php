<?php

namespace App\Jobs\Concerns;

use App\Events\Notificacoes\NotificacaoEvent;
use App\Infrastructure\Shared\Log\SanitizadorDadosSensiveis;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * E2-16 — Avisa o usuário (sino de notificações) que a exportação falhou de vez.
 * Use no `failed()` do job. O aviso não leva detalhe técnico: ele fica no log do próprio job.
 */
trait NotificaFalhaExportacao
{
    protected function notificarFalhaExportacao(mixed $userId, string $local): void
    {
        if (! is_numeric($userId) || (int) $userId <= 0) {
            return;
        }

        try {
            Event::dispatch(new NotificacaoEvent([
                'user_id' => (int) $userId,
                'local' => $local,
            ], NotificacaoEvent::EXPORTACAO_FALHA, NotificacaoEvent::TIPO_PADRAO));
        } catch (Throwable $e) {
            // O aviso não pode derrubar o failed() (ex.: Reverb fora do ar).
            Log::warning('Exportação: não foi possível avisar a falha ao usuário', [
                'job' => static::class,
                'user_id' => (int) $userId,
                'erro' => SanitizadorDadosSensiveis::mascararTexto($e->getMessage()),
            ]);
        }
    }
}
