<?php

namespace Tests\Unit\Http;

use App\Http\Requests\Recrutamento\UpdateRecrutamentoRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DataDaEntrevistaTest extends TestCase
{
    public static function datas(): array
    {
        return [
            'dia/mês/ano' => ['21/12/2026 às 17:00', 'true', true],
            'mês/dia/ano, como o erro em produção' => ['12/21/2026 às 17:00', 'true', false],
            'sem interesse não valida a data' => ['12/21/2026 às 17:00', 'false', true],
            'sem data' => [null, 'true', true],
        ];
    }

    #[DataProvider('datas')]
    public function test_data_da_entrevista(?string $data, string $interesse, bool $aceita): void
    {
        $request = UpdateRecrutamentoRequest::create('/', 'POST', ['data_entrevista' => $data, 'interesse' => $interesse]);
        $validador = Validator::make($request->all(), $request->rules());

        $this->assertSame($aceita, ! $validador->errors()->has('data_entrevista'));
    }
}
