<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Ponto\RelatorioSinteticoExportacaoRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RelatorioSinteticoExportacaoRequestTest extends TestCase
{
    private function validar(array $dados): \Illuminate\Validation\Validator
    {
        return Validator::make($dados, (new RelatorioSinteticoExportacaoRequest())->rules());
    }

    public function test_aceita_mes_ano_e_lotacao_validos(): void
    {
        $this->assertTrue($this->validar([
            'mes' => '03',
            'ano' => '2026',
            'campo_cnpj' => '12345678000190',
        ])->passes());
    }

    public function test_aceita_sem_lotacao(): void
    {
        $this->assertTrue($this->validar(['mes' => '12', 'ano' => '2026'])->passes());
    }

    public function test_rejeita_mes_fora_do_intervalo_ou_nao_numerico(): void
    {
        foreach (['0', '13', 'abc', "1' OR 1=1"] as $mes) {
            $validator = $this->validar(['mes' => $mes, 'ano' => '2026']);
            $this->assertTrue($validator->fails(), "mes={$mes}");
            $this->assertArrayHasKey('mes', $validator->errors()->toArray());
        }
    }

    public function test_rejeita_ano_invalido(): void
    {
        foreach (['26', '20266', 'abcd', '1999'] as $ano) {
            $validator = $this->validar(['mes' => '01', 'ano' => $ano]);
            $this->assertTrue($validator->fails(), "ano={$ano}");
            $this->assertArrayHasKey('ano', $validator->errors()->toArray());
        }
    }

    public function test_rejeita_campos_obrigatorios_ausentes(): void
    {
        $erros = $this->validar([])->errors()->toArray();

        $this->assertArrayHasKey('mes', $erros);
        $this->assertArrayHasKey('ano', $erros);
    }

    public function test_rejeita_lotacao_com_caracteres_nao_numericos(): void
    {
        foreach (['12.345.678/0001-90', 'abc', '123456789012345'] as $cnpj) {
            $validator = $this->validar(['mes' => '01', 'ano' => '2026', 'campo_cnpj' => $cnpj]);
            $this->assertTrue($validator->fails(), "campo_cnpj={$cnpj}");
        }
    }

    public function test_rejeita_status_desconhecido(): void
    {
        $this->assertTrue($this->validar(['mes' => '01', 'ano' => '2026', 'status' => 'todos'])->fails());
    }
}
