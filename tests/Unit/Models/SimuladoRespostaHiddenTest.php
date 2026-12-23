<?php

namespace Tests\Unit\Models;

use App\Models\SimuladoResposta;
use Tests\TestCase;

class SimuladoRespostaHiddenTest extends TestCase
{
    public function testCampoCorretoFicaOcultoNaSerializacaoJson(): void
    {
        $resposta = new SimuladoResposta([
            'simulado_pergunta_id' => 1,
            'resposta' => 'Alternativa A',
            'correto' => true,
        ]);
        $resposta->id = 10;

        $json = $resposta->toArray();

        $this->assertArrayNotHasKey('correto', $json);
        $this->assertTrue($resposta->correto);
    }
}
