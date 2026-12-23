<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Shared;

use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Infrastructure\Shared\LaravelTenantContext;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LaravelTenantContextTest extends TestCase
{
    #[Test]
    public function resolve_tenant_e_usuario_do_usuario_autenticado(): void
    {
        $user = new User;
        $user->forceFill(['id' => 42, 'empresa_id' => 15, 'nome' => 'Tester']);
        Auth::setUser($user);

        $context = new LaravelTenantContext;

        $this->assertSame(15, $context->tenantIdAtual()->valor());
        $this->assertSame(42, $context->usuarioIdAtual());
    }

    #[Test]
    public function lanca_excecao_quando_nao_ha_usuario_autenticado(): void
    {
        Auth::logout();

        $context = new LaravelTenantContext;
        $this->assertNull($context->usuarioIdAtual());

        $this->expectException(TenantNaoResolvidoException::class);
        $context->tenantIdAtual();
    }

    #[Test]
    public function lanca_excecao_quando_usuario_nao_tem_empresa_valida(): void
    {
        $user = new User;
        $user->forceFill(['id' => 7, 'empresa_id' => 0]);
        Auth::setUser($user);

        $context = new LaravelTenantContext;

        $this->expectException(TenantNaoResolvidoException::class);
        $context->tenantIdAtual();
    }
}
