<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Security\SafeOutboundUrl;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SafeOutboundUrlTest extends TestCase
{
    #[Test]
    public function permite_https_em_host_autorizado_e_bloqueia_ssrf(): void
    {
        $guard = new SafeOutboundUrl;
        $allowed = ['generativelanguage.googleapis.com'];

        $this->assertTrue($guard->isAllowed('https://generativelanguage.googleapis.com/v1beta/models', $allowed));
        $this->assertFalse($guard->isAllowed('http://generativelanguage.googleapis.com/v1beta/models', $allowed, requireHttps: true));
        $this->assertTrue($guard->isAllowed('http://generativelanguage.googleapis.com/v1beta/models', $allowed, requireHttps: false));
        $this->assertFalse($guard->isAllowed('https://evil.example.com/hook', $allowed));
        $this->assertFalse($guard->isAllowed('https://localhost/admin', ['localhost']));
        $this->assertFalse($guard->isAllowed('https://169.254.169.254/latest/meta-data', ['169.254.169.254']));
        $this->assertFalse($guard->isAllowed('https://10.0.0.5/internal', ['10.0.0.5']));
        $this->assertFalse($guard->isAllowed('ftp://generativelanguage.googleapis.com/file', $allowed, requireHttps: false));
        $this->assertFalse($guard->isAllowed('url-invalida', $allowed));
        $this->assertFalse($guard->isAllowed('https://generativelanguage.googleapis.com/x', []));
    }
}
