<?php

use App\Http\Middleware\ApiToken;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CarregaHabilidades;
use App\Http\Middleware\CheckPasswordReset;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\EnsureApiExternaScope;
use App\Http\Middleware\EnsureApiExternaUser;
use App\Http\Middleware\ExigirPermissaoDaAcao;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\LimitarFiltros;
use App\Http\Middleware\PreventRequestsDuringMaintenance;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\SecureHeaders;
use App\Http\Middleware\TemHabilidade;
use App\Http\Middleware\TrimStrings;
use App\Http\Middleware\TrustProxies;
use App\Http\Middleware\UsuarioAtivo;
use App\Http\Middleware\VerificaAssinaturaDigitalHabilitada;
use App\Http\Middleware\VerifyCsrfToken;
use App\Infrastructure\Shared\Errors\ErroInesperadoJsonRenderer;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Support\ApiExterna\ApiExternaExceptionRenderer;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php'
    )
    ->withSchedule(function (Schedule $schedule) {
        require __DIR__.'/../routes/schedule.php';
    })
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append([
            TrustProxies::class,
            HandleCors::class,
            PreventRequestsDuringMaintenance::class,
            ValidatePostSize::class,
            TrimStrings::class,
            ConvertEmptyStringsToNull::class,
            SecureHeaders::class,
        ]);

        $middleware->group('web', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            VerifyCsrfToken::class,
            SubstituteBindings::class,
        ]);

        $middleware->group('api', [
            EnsureFrontendRequestsAreStateful::class,
            'throttle:60,1',
            SubstituteBindings::class,
        ]);

        $middleware->alias([
            'auth' => Authenticate::class,
            'auth.basic' => AuthenticateWithBasicAuth::class,
            'bindings' => SubstituteBindings::class,
            'cache.headers' => SetCacheHeaders::class,
            'can' => Authorize::class,
            'guest' => RedirectIfAuthenticated::class,
            'password.confirm' => RequirePassword::class,
            'signed' => ValidateSignature::class,
            'throttle' => ThrottleRequests::class,
            'verified' => EnsureEmailIsVerified::class,
            'habilidades' => CarregaHabilidades::class,
            'permissao.acao' => ExigirPermissaoDaAcao::class,
            'filtros.seguros' => LimitarFiltros::class,
            'check.password.reset' => CheckPasswordReset::class,
            'can.sanctum' => TemHabilidade::class,
            'usuario.ativo' => UsuarioAtivo::class,
            'apitoken' => ApiToken::class,
            'assinatura.digital.habilitada' => VerificaAssinaturaDigitalHabilitada::class,
            'api.externa.user' => EnsureApiExternaUser::class,
            'api.externa.scope' => EnsureApiExternaScope::class,
            'force.json' => ForceJsonResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Link com identificador cifrado adulterado ou de outra instalação: não existe (404), não é erro do servidor.
        $exceptions->render(fn (DecryptException $e, $request) => $request->expectsJson()
            ? response()->json(['msg' => 'Registro não encontrado.'], 404)
            : response('Registro não encontrado.', 404));

        // Qualquer /api/* deve renderizar erro em JSON (não página HTML/Whoops).
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            return ApiExternaExceptionRenderer::render($e, $request);
        });

        // Erro não capturado em requisição JSON: mensagem genérica com código, sem detalhe técnico.
        $exceptions->context(fn () => ['codigo_erro' => MensagemErroSegura::codigo()]);

        $exceptions->render(function (Throwable $e, Request $request) {
            return ErroInesperadoJsonRenderer::render($e, $request);
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                // Sem retry_after no body: evita vazar timing do rate limit
                return response()->json([
                    'success' => false,
                    'msg' => 'Muitas tentativas',
                    'message' => 'Por segurança, tente novamente mais tarde.',
                ], 429);
            }

            // HTML: usa resources/views/errors/429.blade.php
            return null;
        });
    })
    ->create();
