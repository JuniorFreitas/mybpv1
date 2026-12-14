<?php

namespace Tests\Unit\Support;

use App\Support\EnderecoCompleto;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EnderecoCompletoTest extends TestCase
{
    #[Test]
    public function remove_rua_duplicada_no_complemento_caso_coimbra(): void
    {
        $endereco = EnderecoCompleto::montar(
            'Rua Estrela do Mar',
            null,
            'R ESTRELA DO MAR, QDA 08 LOTE 40',
            'Calhau',
            '65071-350',
            'São Luís',
            'MA'
        );

        $this->assertSame(
            'Rua Estrela do Mar, QDA 08 LOTE 40, S/N, Calhau, 65071-350, São Luís-MA',
            $endereco
        );
    }

    #[Test]
    public function mantem_complemento_quando_nao_e_a_mesma_rua(): void
    {
        $endereco = EnderecoCompleto::montar(
            'Rua Estrela do Mar',
            '100',
            'QDA 08 LOTE 40',
            'Calhau',
            '65071-350',
            'São Luís',
            'MA'
        );

        $this->assertSame(
            'Rua Estrela do Mar, QDA 08 LOTE 40, 100, Calhau, 65071-350, São Luís-MA',
            $endereco
        );
    }

    #[Test]
    public function omite_complemento_vazio_apos_remover_duplicata(): void
    {
        $endereco = EnderecoCompleto::montar(
            'Av. Beira Mar',
            '50',
            'AV BEIRA MAR',
            'Centro',
            '65000-000',
            'São Luís',
            'MA'
        );

        $this->assertSame(
            'Av. Beira Mar, 50, Centro, 65000-000, São Luís-MA',
            $endereco
        );
    }

    #[Test]
    public function monta_sem_complemento(): void
    {
        $endereco = EnderecoCompleto::montar(
            'Rua A',
            '10',
            null,
            'Centro',
            '65000-000',
            'São Luís',
            'MA'
        );

        $this->assertSame(
            'Rua A, 10, Centro, 65000-000, São Luís-MA',
            $endereco
        );
    }
}
