<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\ValueObjects\TenantId;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TenantIdTest extends TestCase
{
    #[Test]
    public function cria_tenant_id_positivo_e_compara_igualdade(): void
    {
        $a = TenantId::fromInt(10);
        $b = TenantId::fromInt(10);
        $c = TenantId::fromInt(20);

        $this->assertSame(10, $a->valor());
        $this->assertSame('10', (string) $a);
        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
    }

    #[Test]
    public function rejeita_tenant_id_zero_ou_negativo(): void
    {
        $this->expectException(InvalidArgumentException::class);
        TenantId::fromInt(0);
    }

    #[Test]
    public function rejeita_tenant_id_negativo(): void
    {
        $this->expectException(InvalidArgumentException::class);
        TenantId::fromInt(-5);
    }
}
