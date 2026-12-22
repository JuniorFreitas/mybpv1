<?php

namespace App\Services\Log;

use App\Infrastructure\Shared\Log\SanitizadorDadosSensiveis;
use MasterTag\TelegramBotHandler;
use Monolog\LogRecord;

class LogTelegram extends TelegramBotHandler
{
    protected function write(LogRecord $record): void
    {
        $userAutenticado = 'USUÁRIO - Não autenticado';
        if (auth()->check()) {
            $userAutenticado = 'USUÁRIO ID - '.(int) auth()->id().' - Empresa ID '.(int) auth()->user()->empresa_id;
        }

        $mensagem = config('app.name')." | [{$record->level->getName()}] - data: {$record->datetime->format('d/m/Y H:i:s')} - mensagem: {$record->message}";
        if (isset($record->context['exception'])) {
            $mensagem .= " - Arquivo: {$record->context['exception']->getFile()} - Linha: {$record->context['exception']->getLine()}\n";
            $mensagem .= \Request::url()."\n";
            $mensagem .= $userAutenticado;
        }
        // Mensagens de exceção (ex.: QueryException com bindings) podem trazer CPF/e-mail.
        $mensagem = SanitizadorDadosSensiveis::mascararTexto($mensagem);

        parent::write($record->with(formatted: $mensagem));
    }
}
