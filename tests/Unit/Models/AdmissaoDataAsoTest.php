<?php

namespace Tests\Unit\Models;

use App\Models\Admissao;
use Tests\TestCase;

/**
 * E1-11: setDataAsoAttribute gravava null sempre (faltava o else).
 */
class AdmissaoDataAsoTest extends TestCase
{
    public function test_data_iso_e_preservada(): void
    {
        $admissao = new Admissao;
        $admissao->data_aso = '2026-03-15';

        $this->assertSame('2026-03-15', $admissao->getAttributes()['data_aso']);
    }

    public function test_data_brasileira_e_convertida(): void
    {
        $admissao = new Admissao;
        $admissao->data_aso = '15/03/2026';

        $this->assertSame('2026-03-15', $admissao->getAttributes()['data_aso']);
    }

    public function test_valores_vazios_viram_null(): void
    {
        foreach ([null, '', 'aaaa-mm-dd'] as $valor) {
            $admissao = new Admissao;
            $admissao->data_aso = $valor;

            $this->assertNull($admissao->getAttributes()['data_aso'], 'Valor: '.var_export($valor, true));
        }
    }
}
