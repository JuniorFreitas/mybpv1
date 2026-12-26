<?php

namespace Tests\Unit\Support\Bench;

use App\Support\Bench\CatalogoListagens;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CatalogoListagensTest extends TestCase
{
    #[Test]
    public function catalogo_tem_p1_e_p4_e_aplica_pagina(): void
    {
        $todos = CatalogoListagens::todos();
        $this->assertArrayHasKey('avaliar', $todos);
        $this->assertArrayHasKey('portaria', $todos);
        $this->assertSame('/g/historico/atualizar', $todos['historico']['uri']);
        $this->assertSame('/g/curriculos/curriculos-selecionados/atualizar', $todos['curriculos-selecionados']['uri']);

        $filtrado = CatalogoListagens::filtrar(['portaria'], true, 20, 500);
        $this->assertArrayHasKey('portaria', $filtrado);
        $this->assertArrayHasKey('portaria-teto', $filtrado);
        $this->assertSame(20, $filtrado['portaria']['payload']['pages']);
        $this->assertSame(500, $filtrado['portaria-teto']['payload']['pages']);
        $this->assertArrayNotHasKey('avaliar', $filtrado);
    }
}
