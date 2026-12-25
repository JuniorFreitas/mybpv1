<?php

namespace Tests\Unit\Jobs;

use App\Jobs\Admissao\Historico\AvaliacaoNoventaVencimento\AvaliacaoNoventaVencimentoJob;
use Tests\TestCase;

class AvaliacaoNoventaVencimentoJobTest extends TestCase
{
    private function vencimento(string $nome, array $prazos): object
    {
        return (object) array_merge([
            'colaborador' => $nome,
            'prazo_dez_inicial' => '2026-01-01',
            'prazo_cinco_inicial' => '2026-01-01',
            'prazo_dia_inicial' => '2026-01-01',
            'prazo_dez_final' => null,
            'prazo_cinco_final' => null,
            'prazo_dia_final' => null,
        ], $prazos);
    }

    public function test_itens_trazem_status_esperado_pelo_template(): void
    {
        $itens = (new AvaliacaoNoventaVencimentoJob())->montarVencimentos([
            $this->vencimento('Ana', ['prazo_dia_inicial' => '2026-12-25']),
            $this->vencimento('Bruno', ['prazo_dez_inicial' => '2026-12-25', 'prazo_dia_inicial' => '2027-01-04']),
        ], '2026-12-25');

        $this->assertSame([
            ['colaborador' => 'ANA', 'prazo_vencido' => '25/12/2026', 'status' => 'VENCE HOJE'],
            ['colaborador' => 'BRUNO', 'prazo_vencido' => '04/01/2027', 'status' => 'A VENCER'],
        ], $itens);
    }

    public function test_prazo_de_um_colaborador_nao_vaza_para_o_proximo(): void
    {
        $itens = (new AvaliacaoNoventaVencimentoJob())->montarVencimentos([
            $this->vencimento('Ana', ['prazo_dia_inicial' => '2026-12-25']),
            $this->vencimento('Sem prazo hoje', []),
        ], '2026-12-25');

        $this->assertCount(1, $itens);
        $this->assertSame('ANA', $itens[0]['colaborador']);
    }

    public function test_usa_prazo_final_quando_segunda_avaliacao_vence(): void
    {
        $itens = (new AvaliacaoNoventaVencimentoJob())->montarVencimentos([
            $this->vencimento('Carla', [
                'prazo_dez_final' => '2026-12-25',
                'prazo_cinco_final' => '2026-12-30',
                'prazo_dia_final' => '2027-01-04',
            ]),
        ], '2026-12-25');

        $this->assertSame('04/01/2027', $itens[0]['prazo_vencido']);
        $this->assertSame('A VENCER', $itens[0]['status']);
    }

    public function test_template_renderiza_itens_sem_campos_opcionais(): void
    {
        $html = view('email.admissao.historico.avaliacaoNoventaVencimento', [
            'dados' => [
                'usuario' => (object) ['nome' => 'Gestor'],
                'vencimentos' => [['colaborador' => 'Ana', 'prazo_vencido' => '25/12/2026']],
                'empresa_id' => 1,
            ],
        ])->render();

        $this->assertStringContainsString('Ana', $html);
        $this->assertStringNotContainsString('Baixar Relatório Excel', $html);
    }
}
