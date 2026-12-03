<?php

namespace App\Jobs\Movimentacao\Concerns;

use App\Events\Notificacoes\NotificacaoEvent;
use App\Services\Exportacao\ExportacaoExecucaoLock;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Controle de execução das exportações de Planejamento / Movimentação:
 * - lock para não executar a mesma exportação em paralelo;
 * - aviso ao usuário (sem que uma falha de envio afete a exportação);
 * - aviso ao usuário quando o job falha definitivamente (sem expor detalhes do erro).
 *
 * Usado com a conexão de fila dedicada 'redis-exportacoes' (ver config/queue.php).
 */
trait ControlaExportacaoPrevista
{
    protected function adquirirExecucao(): ?Lock
    {
        $lock = app(ExportacaoExecucaoLock::class)->tentar(
            $this->userId . ':' . $this->nomeArquivo,
            (int) $this->timeout
        );

        if ($lock === null) {
            Log::info('Exportação prévia já está em processamento; execução duplicada ignorada.', [
                'arquivo' => $this->nomeArquivo,
            ]);
        }

        return $lock;
    }

    /**
     * Envia o aviso ao usuário. Falhas do envio (ex.: Pusher fora do ar) são só registradas:
     * não podem propagar, senão o job seria retentado e o arquivo gerado de novo.
     */
    protected function notificarUsuario(string $evento): void
    {
        try {
            Event::dispatch(new NotificacaoEvent([
                'user_id' => $this->userId,
                'local' => $this->local,
            ], $evento, NotificacaoEvent::TIPO_PADRAO));
        } catch (Throwable $exception) {
            // Só a classe da exceção vai para o log: a mensagem pode conter dados pessoais.
            Log::warning('Aviso de exportação prévia não foi enviado ao usuário.', [
                'arquivo' => $this->nomeArquivo,
                'user_id' => $this->userId,
                'evento' => $evento,
                'erro' => $exception::class,
            ]);
        }
    }

    public function failed(Throwable $exception): void
    {
        // Só a classe da exceção vai para o log: a mensagem pode conter dados pessoais.
        Log::error('Exportação prévia falhou após todas as tentativas.', [
            'arquivo' => $this->nomeArquivo,
            'user_id' => $this->userId,
            'erro' => $exception::class,
        ]);

        $this->notificarUsuario(NotificacaoEvent::EXPORTACAO_FALHOU);
    }
}
