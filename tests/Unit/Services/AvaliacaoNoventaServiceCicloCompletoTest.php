<?php

namespace Tests\Unit\Services;

use App\Models\AvaliacaoNoventaFeedbackQuantidade;
use App\Models\AvaliacaoNoventaVencimento;
use App\Services\AvaliacaoNoventaService;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AvaliacaoNoventaServiceCicloCompletoTest extends TestCase
{
    private AvaliacaoNoventaService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AvaliacaoNoventaService();
    }

    #[Test]
    public function ciclo_eh_completo_quando_primeira_avaliacao_finaliza(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '15/11/2026',
            prazoFinal: '30/12/2026',
            qnt: 1,
            definicao: 'finaliza'
        );

        $this->assertTrue($this->service->cicloEstaCompleto($avaliacao, 1));
    }

    #[Test]
    public function ciclo_eh_completo_quando_primeira_avaliacao_nao_tem_segundo_prazo(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '15/11/2026',
            prazoFinal: null,
            qnt: 1,
            definicao: 'prorroga'
        );

        $this->assertTrue($this->service->cicloEstaCompleto($avaliacao, 1));
    }

    #[Test]
    public function ciclo_nao_eh_completo_quando_primeira_avaliacao_prorroga_com_segundo_prazo(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '15/11/2026',
            prazoFinal: '30/12/2026',
            qnt: 1,
            definicao: 'prorroga'
        );

        $this->assertFalse($this->service->cicloEstaCompleto($avaliacao, 1));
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
