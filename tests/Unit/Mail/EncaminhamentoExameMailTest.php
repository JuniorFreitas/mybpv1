<?php

namespace Tests\Unit\Mail;

use App\Mail\Entrevista\ResultadoIntegrado\EncaminhamentoExameMail;
use Tests\TestCase;

class EncaminhamentoExameMailTest extends TestCase
{
    private function dados(array $colaborador = [], ?string $dataRealizacao = null): array
    {
        return [
            'colaborador' => (object) array_merge([
                'nome' => 'Fulano de Tal',
                'email' => 'fulano@example.com',
                'cpf' => '000.000.000-00',
                'rg' => null,
                'orgao_expeditor' => null,
            ], $colaborador),
            'cargo' => 'Auxiliar',
            'clinica' => (object) [
                'nome' => 'Clínica Teste',
                'dados' => [
                    'email' => 'clinica@example.com',
                    'telefone' => '(98) 0000-0000',
                    'endereco' => ['endereco_completo' => 'Rua Teste, 1'],
                ],
            ],
            'tipo_pcmso' => 'Fixo',
            'empresa_id' => null,
            'data_realizacao' => $dataRealizacao,
        ];
    }

    private function textoRenderizado(array $dados): string
    {
        $html = (new EncaminhamentoExameMail($dados))->render();

        return preg_replace('/\s+/', ' ', strip_tags($html));
    }

    public function test_com_data_de_realizacao_informa_o_dia_agendado(): void
    {
        $texto = $this->textoRenderizado($this->dados([], '28/12/2026'));

        $this->assertStringContainsString('(PCMSO: Fixo) no dia 28/12/2026.', $texto);
        $this->assertStringNotContainsString('primeiro dia útil', $texto);
    }

    public function test_sem_data_de_realizacao_usa_primeiro_dia_util_com_texto_corrigido(): void
    {
        $texto = $this->textoRenderizado($this->dados());

        $this->assertStringContainsString(
            'no primeiro dia útil após o recebimento deste e-mail (considerar de segunda a sexta-feira).',
            $texto
        );
        $this->assertStringNotContainsString('recebimento receber', $texto);
    }

    public function test_sem_rg_nao_exibe_rg_nem_orgao_expedidor_vazios(): void
    {
        $texto = $this->textoRenderizado($this->dados());

        $this->assertStringNotContainsString('RG', $texto);
        $this->assertStringNotContainsString('órgão expedidor', $texto);
        $this->assertStringContainsString('000.000.000-00, para a realização', $texto);
    }

    public function test_com_rg_e_orgao_expedidor_exibe_ambos(): void
    {
        $texto = $this->textoRenderizado($this->dados(['rg' => '123456', 'orgao_expeditor' => 'SSP/MA']));

        $this->assertStringContainsString('portador(a) do RG nº 123456, órgão expedidor SSP/MA, para a realização', $texto);
    }
}
