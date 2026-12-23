<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Recrutamento;

use App\Domain\Recrutamento\ValueObjects\FatosVagaParaDescricao;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FatosVagaParaDescricaoTest extends TestCase
{
    #[Test]
    public function filtra_campos_vazios_ou_nulos_e_normaliza_espacos(): void
    {
        $fatos = new FatosVagaParaDescricao(
            tituloVaga: '  Analista de RH  ',
            cargo: 'Analista',
            cbo: '   ',
            resumoOcupacao: 'Recrutamento e seleção.',
            cidade: null,
            uf: 'MA',
        );

        $this->assertSame([
            'titulo_vaga' => 'Analista de RH',
            'cargo' => 'Analista',
            'resumo_ocupacao' => 'Recrutamento e seleção.',
            'uf' => 'MA',
        ], $fatos->toArrayFiltrado());
    }
}
