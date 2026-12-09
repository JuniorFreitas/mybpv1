<?php

namespace Tests\Unit\Services;

use App\Models\Admissao;
use App\Models\AvaliacaoNoventaFeedbackQuantidade;
use App\Models\AvaliacaoNoventaVencimento;
use App\Models\FeedbackCurriculo;
use App\Services\AvaliacaoNoventaService;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class AvaliacaoNoventaServiceEtapasTest extends TestCase
{
    private AvaliacaoNoventaService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AvaliacaoNoventaService();
    }

    #[Test]
    public function apos_primeira_prorroga_exibe_etapa_segunda_com_labels_45_e_90(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '17/09/2026',
            prazoFinal: '01/11/2026',
            qnt: 1,
            definicao: 'prorroga',
            prazoExperiencia: '45+45'
        );

        $etapas = $this->etapas($avaliacao, 1, false);

        $this->assertSame('17/09/2026', $etapas['prazo_primeira']);
        $this->assertSame('01/11/2026', $etapas['prazo_segunda']);
        $this->assertSame('1ª avaliação (45 dias)', $etapas['label_primeira']);
        $this->assertSame('2ª avaliação (90 dias)', $etapas['label_segunda']);
        $this->assertSame('segunda', $etapas['etapa_pendente']);
        $this->assertSame('2ª avaliação (90 dias)', $etapas['etapa_pendente_label']);
    }

    #[Test]
    public function sem_avaliacao_pendente_eh_primeira(): void
    {
        $avaliacao = $this->makeVencimento(
            prazoInicial: '17/09/2026',
            prazoFinal: '01/11/2026',
            qnt: 0,
            prazoExperiencia: '45+45'
        );

        $etapas = $this->etapas($avaliacao, 0, false);

        $this->assertSame('primeira', $etapas['etapa_pendente']);
        $this->assertSame('1ª avaliação (45 dias)', $etapas['etapa_pendente_label']);
    }

    private function etapas(AvaliacaoNoventaVencimento $avaliacao, int $qnt, bool $completa): array
    {
        $method = new ReflectionMethod(AvaliacaoNoventaService::class, 'montarCamposEtapasExperiencia');
        $method->setAccessible(true);

        return $method->invoke($this->service, $avaliacao, $qnt, $completa);
    }

    private function makeVencimento(
        string $prazoInicial,
        ?string $prazoFinal,
        int $qnt,
        ?string $definicao = null,
        ?string $prazoExperiencia = null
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

        $admissao = new Admissao();
        $admissao->forceFill([
            'feedback_id' => 1,
            'prazo_experiencia' => $prazoExperiencia,
        ]);

        $feedback = new FeedbackCurriculo();
        $feedback->forceFill(['id' => 1]);
        $feedback->setRelation('Admissao', $admissao);
        $avaliacao->setRelation('FeedbackCurriculo', $feedback);

        return $avaliacao;
    }
}
