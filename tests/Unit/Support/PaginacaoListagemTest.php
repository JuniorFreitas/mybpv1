<?php

namespace Tests\Unit\Support;

use App\Support\PaginacaoListagem;
use PHPUnit\Framework\TestCase;

class PaginacaoListagemTest extends TestCase
{
    public function test_sem_valor_usa_o_padrao_do_laravel(): void
    {
        $this->assertSame(15, PaginacaoListagem::porPagina(null));
        $this->assertSame(15, PaginacaoListagem::porPagina(''));
        $this->assertSame(15, PaginacaoListagem::porPagina('abc'));
        $this->assertSame(15, PaginacaoListagem::porPagina(-5));
    }

    public function test_valor_valido_e_respeitado(): void
    {
        $this->assertSame(20, PaginacaoListagem::porPagina('20'));
        $this->assertSame(50, PaginacaoListagem::porPagina(50));
    }

    public function test_valor_acima_do_teto_e_limitado(): void
    {
        $this->assertSame(PaginacaoListagem::MAXIMO, PaginacaoListagem::porPagina('5000'));
        $this->assertSame(100, PaginacaoListagem::porPagina(999999));
    }
}
