<?php

namespace Tests\Unit\Services;

use App\Models\AvaliacaoNoventaFeedbackQuantidade;
use App\Models\AvaliacaoNoventaVencimento;
use App\Services\AvaliacaoNoventaService;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class AvaliacaoNoventaServiceVerificarVencimentoTest extends TestCase
{
    private AvaliacaoNoventaService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AvaliacaoNoventaService();
    }

    #[Test]
    public function apos_primeira_avaliacao_prorroga_usa_prazo_da_segunda(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '15/11/2026',
            prazoFinal: '30/12/2026',
            qnt: 1,
            definicao: 'prorroga'
        );

        $resultado = $this->verificar($avaliacao, '07/12/2026');

        $this->assertSame('30/12/2026', $resultado['prazo']);
        $this->assertSame('A VENCER', $resultado['status']);
        $this->assertSame(0, $resultado['dias_atraso']);
        $this->assertGreaterThan(0, $resultado['dias_para_vencer']);
        $this->assertStringContainsString('2ª Avaliação', $resultado['observacao']);
    }

    #[Test]
    public function sem_avaliacao_mantem_prazo_da_primeira_como_vencido(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '15/11/2026',
            prazoFinal: '30/12/2026',
            qnt: 0
        );

        $resultado = $this->verificar($avaliacao, '07/12/2026');

        $this->assertSame('15/11/2026', $resultado['prazo']);
        $this->assertSame('VENCIDO', $resultado['status']);
        $this->assertGreaterThan(0, $resultado['dias_atraso']);
        $this->assertStringContainsString('1ª Avaliação', $resultado['observacao']);
    }

    #[Test]
    public function primeira_avaliacao_com_finaliza_marca_completa(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '15/11/2026',
            prazoFinal: '30/12/2026',
            qnt: 1,
            definicao: 'finaliza'
        );

        $resultado = $this->verificar($avaliacao, '07/12/2026');

        $this->assertSame('COMPLETA', $resultado['status']);
        $this->assertSame(0, $resultado['dias_atraso']);
    }

    #[Test]
    public function primeira_avaliacao_sem_prazo_final_marca_completa(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '15/11/2026',
            prazoFinal: null,
            qnt: 1,
            definicao: 'prorroga'
        );

        $resultado = $this->verificar($avaliacao, '07/12/2026');

        $this->assertSame('COMPLETA', $resultado['status']);
    }

    #[Test]
    public function duas_avaliacoes_marca_completa(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '15/11/2026',
            prazoFinal: '30/12/2026',
            qnt: 2,
            definicao: 'prorroga'
        );

        $resultado = $this->verificar($avaliacao, '07/12/2026');

        $this->assertSame('COMPLETA', $resultado['status']);
    }

    private function verificar(AvaliacaoNoventaVencimento $avaliacao, string $dataAtual): array
    {
        $method = new ReflectionMethod(AvaliacaoNoventaService::class, 'verificarVencimento');
        $method->setAccessible(true);

        return $method->invoke($this->service, $avaliacao, $dataAtual);
    }

    private function makeVencimento(
        string $prazoInicial,
        ?string $prazoFinal,
        int $qnt,
        ?string $definicao = null
    ): AvaliacaoNoventaVencimento {
        $avaliacao = new AvaliacaoNoventaVencimento();
        $avaliacao->forceFill([
            'feedback_id' => 1,
            'prazo_dia_inicial' => $prazoInicial,
            'prazo_dia_final' => $prazoFinal,
        ]);
        $avaliacao->qnt_feedback_count = $qnt;

        $quantidades = new Collection();
        if ($qnt > 0) {
            $item = new AvaliacaoNoventaFeedbackQuantidade();
            $item->forceFill([
                'feedback_id' => 1,
                'quantidade_avaliacao' => $qnt,
                'definicao_contrato' => $definicao,
            ]);
            $quantidades->push($item);
        }
        $avaliacao->setRelation('qntFeedback', $quantidades);

        return $avaliacao;
    }
}
