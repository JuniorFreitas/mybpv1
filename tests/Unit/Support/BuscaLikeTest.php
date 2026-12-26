<?php

namespace Tests\Unit\Support;

use App\Support\BuscaLike;
use PHPUnit\Framework\TestCase;

class BuscaLikeTest extends TestCase
{
    public function test_escapa_curingas_do_like(): void
    {
        $this->assertSame('%ana\\%\\_\\\\%', BuscaLike::contem('ana%_\\'));
        $this->assertSame('10\\%%', BuscaLike::prefixo('10%'));
    }

    public function test_id_so_quando_o_texto_e_numerico(): void
    {
        $this->assertSame(42, BuscaLike::idNumerico('42'));
        $this->assertNull(BuscaLike::idNumerico('42a'));
        $this->assertNull(BuscaLike::idNumerico(''));
    }
}
