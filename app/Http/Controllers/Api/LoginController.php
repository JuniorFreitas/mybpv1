<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\MfaLoginService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function login(Request $request, MfaLoginService $mfaService)
    {
        $login = Str::lower(trim((string) $request->input('login', '')));
        $empresaId = $request->input('empresa_id');
        $senha = (string) $request->input('senha', '');

        $throttleKey = 'api-login:'.sha1($login.'|'.(string) $empresaId.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return response()->json([
                'msg' => 'Muitas tentativas de autenticação. Tente novamente em instantes.',
                'success' => false,
            ], 429);
        }

        if ($login === '' || $senha === '' || empty($empresaId)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return response()->json([
                'msg' => 'Usuário ou senha inválidos',
                'success' => false,
            ], 401);
        }

        $usuario = User::whereLogin($login)->whereEmpresaId($empresaId)->first();

        if (! $usuario || ! password_verify($senha, (string) $usuario->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return response()->json([
                'msg' => 'Usuário ou senha inválidos',
                'success' => false,
            ], 401);
        }

        if (! $usuario->ativo) {
            $usuario->tokens()->delete();
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return response()->json([
                'msg' => 'Usuário ou senha inválidos',
                'success' => false,
            ], 401);
        }

        if (in_array($usuario->tipo, [User::CANDIDATO, User::API], true)) {
            return response()->json([
                'msg' => 'Tipo de conta não autorizado para este endpoint.',
                'success' => false,
            ], 403);
        }

        $papel = $usuario->Papel;
        if (! $papel || ! $papel->ativo) {
            return response()->json([
                'msg' => 'Perfil de acesso inativo.',
                'success' => false,
            ], 403);
        }

        if ($papel->empresa_id !== null && (int) $papel->empresa_id !== (int) $usuario->empresa_id) {
            return response()->json([
                'msg' => 'Perfil de acesso inválido.',
                'success' => false,
            ], 403);
        }

        if ($mfaService->empresaExigeMfa($usuario)) {
            return response()->json([
                'msg' => 'Autenticação via /api/login desabilitada para empresas com MFA obrigatório. Utilize a API v3 (OAuth2 client_credentials).',
                'success' => false,
            ], 403);
        }

        if (method_exists($usuario, 'needsPasswordReset') && $usuario->needsPasswordReset()) {
            return response()->json([
                'msg' => 'É necessário alterar sua senha antes de autenticar via API.',
                'require_password_reset' => true,
                'success' => false,
            ], 403);
        }

        RateLimiter::clear($throttleKey);

        $habilidades = $papel->Habilidades->pluck('nome')->toArray();
        $expiraEm = now()->addMinutes((int) config('sanctum.expiration', 1440));
        $token = $usuario->createToken((string) $usuario->tipo, $habilidades, $expiraEm);

        return response()->json([
            'token' => $token->plainTextToken,
            'expires_at' => $expiraEm->toIso8601String(),
            'success' => true,
        ]);
    }

    public function logout(Request $request)
    {
        auth()->user()->tokens()->delete();

        return response()->json([]);
    }
}
