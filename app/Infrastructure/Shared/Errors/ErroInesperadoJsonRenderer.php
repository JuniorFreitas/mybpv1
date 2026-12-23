<?php

namespace App\Infrastructure\Shared\Errors;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * E2-03 — Exceção não capturada numa requisição JSON da área web: responde 500 com mensagem
 * genérica + `codigo_erro` (o mesmo que o handler grava no log via `context`), sem o texto
 * técnico. Exceções que o Laravel já converte em resposta própria (404, 403, 419, 422…)
 * seguem o fluxo padrão. Com `APP_DEBUG=true` (local) mantém a página/JSON de depuração.
 */
final class ErroInesperadoJsonRenderer
{
    /** @var list<class-string<Throwable>> */
    private const TRATADAS_PELO_FRAMEWORK = [
        HttpExceptionInterface::class,
        HttpResponseException::class,
        ValidationException::class,
        AuthenticationException::class,
        AuthorizationException::class,
        ModelNotFoundException::class,
        RecordsNotFoundException::class,
        TokenMismatchException::class,
    ];

    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (config('app.debug') || ! ($request->expectsJson() || $request->is('api/*'))) {
            return null;
        }

        foreach (self::TRATADAS_PELO_FRAMEWORK as $classe) {
            if ($e instanceof $classe) {
                return null;
            }
        }

        $codigo = MensagemErroSegura::codigo();
        $mensagem = MensagemErroSegura::GENERICA.' Se o problema continuar, informe ao suporte o código '.$codigo.'.';

        return response()->json([
            'success' => false,
            'msg' => $mensagem,
            'message' => $mensagem,
            'codigo_erro' => $codigo,
        ], 500);
    }
}
