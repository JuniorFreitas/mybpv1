<?php

namespace App\Http\Middleware;

use App\Domain\IntegrationHub\Services\InternalSignatureService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyIntegrationWorkerSignature
{
    public function __construct(
        private readonly InternalSignatureService $signatureService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $verification = $this->signatureService->verifyRequest($request);

        if (! $verification['ok']) {
            Log::warning('integration_hub.internal_auth_failed', [
                'reason' => $verification['error'],
                'path' => $request->path(),
                'method' => $request->method(),
            ]);

            return response()->json([
                'success' => false,
                'code' => strtoupper((string) $verification['error']),
                'msg' => 'Falha na autenticação do executor interno.',
            ], 401);
        }

        return $next($request);
    }
}
