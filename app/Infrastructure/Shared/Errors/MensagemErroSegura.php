<?php

namespace App\Infrastructure\Shared\Errors;

use App\Infrastructure\Shared\Log\SanitizadorDadosSensiveis;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * E2-03 — Decide o que o usuário pode ler quando uma exceção vira resposta HTTP (regra D-015).
 *
 * Mostra a mensagem original só quando ela foi escrita para o usuário:
 *  - exceções do próprio sistema (`App\...`, ex.: `VinculoAtivoException`);
 *  - `throw new \Exception|\RuntimeException|\DomainException|... ('texto')` lançada dentro de `app/`
 *    (classe base exata: subclasses do framework/vendor, como `QueryException`, não contam);
 *  - `abort(4xx, 'texto')` / `HttpException` com status < 500, validação e autorização.
 *
 * Qualquer outra (SQL com bindings, erro de PHP, HTTP de terceiros, arquivo, vendor) vira uma
 * mensagem genérica com um código curto; o detalhe técnico vai para o log, mascarado, com o
 * mesmo código, para o suporte achar a ocorrência.
 *
 * - `paraUsuario()`: resposta HTTP (o código é o mesmo durante o request e no log do handler).
 * - `paraGravar()` (E2-15): texto que um job/importação grava em coluna, cache ou relatório para
 *   o usuário ler depois. Gera um código novo a cada erro: num worker de fila o request é um só
 *   durante a vida do processo, e o código de `codigo()` se repetiria entre jobs.
 */
final class MensagemErroSegura
{
    public const GENERICA = 'Não foi possível concluir a operação.';

    private const ATRIBUTO_REQUEST = 'mybp_codigo_erro';

    /** Classes base que, lançadas pelo código de `app/`, carregam texto escrito para o usuário. */
    private const CLASSES_BASE_DE_NEGOCIO = [
        \Exception::class,
        \RuntimeException::class,
        \DomainException::class,
        \InvalidArgumentException::class,
        \LogicException::class,
        \UnexpectedValueException::class,
        \LengthException::class,
        \OutOfRangeException::class,
    ];

    public static function paraUsuario(Throwable $e, ?string $generica = null): string
    {
        return self::montar($e, $generica, fn (): string => self::codigo(), 'http');
    }

    public static function paraGravar(Throwable $e, ?string $generica = null): string
    {
        return self::montar($e, $generica, fn (): string => self::novoCodigo(), 'segundo_plano');
    }

    public static function mensagemEhSegura(Throwable $e): bool
    {
        if ($e instanceof ValidationException || $e instanceof AuthorizationException) {
            return true;
        }

        if ($e instanceof HttpExceptionInterface) {
            return $e->getStatusCode() < 500;
        }

        if (str_starts_with(get_class($e), 'App\\')) {
            return true;
        }

        return in_array(get_class($e), self::CLASSES_BASE_DE_NEGOCIO, true)
            && self::lancadaPeloSistema($e);
    }

    /** Código curto do erro no request atual (o mesmo no log e na resposta). */
    public static function codigo(): string
    {
        $request = app()->bound('request') ? request() : null;
        $codigo = $request?->attributes->get(self::ATRIBUTO_REQUEST);

        if (! is_string($codigo) || $codigo === '') {
            $codigo = self::novoCodigo();
            $request?->attributes->set(self::ATRIBUTO_REQUEST, $codigo);
        }

        return $codigo;
    }

    /**
     * @param  callable(): string  $codigo  só é chamado quando a mensagem precisa ser ocultada
     */
    private static function montar(Throwable $e, ?string $generica, callable $codigo, string $contexto): string
    {
        if (self::mensagemEhSegura($e)) {
            $mensagem = trim($e->getMessage());
            if ($mensagem !== '') {
                return $mensagem;
            }
        }

        $codigo = $codigo();
        self::registrar($e, $codigo, $contexto);

        return ($generica ?? self::GENERICA).' Se o problema continuar, informe ao suporte o código '.$codigo.'.';
    }

    private static function novoCodigo(): string
    {
        return strtoupper(Str::random(8));
    }

    private static function lancadaPeloSistema(Throwable $e): bool
    {
        $arquivo = str_replace('\\', '/', $e->getFile());
        $app = str_replace('\\', '/', app_path()).'/';

        return str_starts_with($arquivo, $app);
    }

    private static function registrar(Throwable $e, string $codigo, string $contexto): void
    {
        Log::warning('Erro ocultado do usuário', [
            'codigo_erro' => $codigo,
            'contexto' => $contexto,
            'excecao' => get_class($e),
            'mensagem' => SanitizadorDadosSensiveis::mascararTexto($e->getMessage()),
            'origem' => self::caminhoRelativo($e->getFile()).':'.$e->getLine(),
            'rota' => $contexto === 'http' && app()->bound('request') ? request()->path() : null,
            'usuario_id' => auth()->id(),
        ]);
    }

    private static function caminhoRelativo(string $arquivo): string
    {
        $base = str_replace('\\', '/', base_path()).'/';
        $arquivo = str_replace('\\', '/', $arquivo);

        return str_starts_with($arquivo, $base) ? substr($arquivo, strlen($base)) : basename($arquivo);
    }
}
