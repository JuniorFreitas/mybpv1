<?php

namespace Tests\Unit\Domain\Calendario;

use App\Domain\Calendario\DiaUtilBrasilService;
use Tests\TestCase;

class DiaUtilBrasilServiceTest extends TestCase
{
    public function test_mantem_data_quando_e_dia_de_semana_e_nao_feriado(): void
    {
        $service = new DiaUtilBrasilService();

        // 28/12/2026 é segunda-feira, dia útil
        $this->assertSame('28/12/2026', $service->resolverDataRealizacaoExame('28/12/2026'));
        $this->assertSame('28/12/2026', $service->resolverDataRealizacaoExame('2026-12-28'));
    }

    public function test_avanca_para_proximo_dia_util_quando_cai_no_fim_de_semana(): void
    {
        $service = new DiaUtilBrasilService();

        // 26/12/2026 (sábado) e 27/12/2026 (domingo) -> 28/12/2026 (segunda)
        $this->assertSame('28/12/2026', $service->resolverDataRealizacaoExame('26/12/2026'));
        $this->assertSame('28/12/2026', $service->resolverDataRealizacaoExame('27/12/2026'));
    }

    public function test_avanca_para_proximo_dia_util_quando_cai_em_feriado_nacional_fixo(): void
    {
        $service = new DiaUtilBrasilService();

        // 25/12/2026 (sexta-feira, Natal) -> pula fds -> 28/12/2026 (segunda)
        $this->assertSame('28/12/2026', $service->resolverDataRealizacaoExame('25/12/2026'));

        // 07/09/2026 (segunda-feira, Independência) -> 08/09/2026 (terça)
        $this->assertSame('08/09/2026', $service->resolverDataRealizacaoExame('07/09/2026'));

        // 20/11/2026 (sexta-feira, Consciência Negra) -> pula fds -> 23/11/2026 (segunda)
        $this->assertSame('23/11/2026', $service->resolverDataRealizacaoExame('20/11/2026'));
    }

    public function test_avanca_para_proximo_dia_util_quando_cai_na_sexta_feira_santa(): void
    {
        $service = new DiaUtilBrasilService();

        // 03/04/2026 é Sexta-feira Santa -> pula fds -> 06/04/2026 (segunda)
        $this->assertSame('06/04/2026', $service->resolverDataRealizacaoExame('03/04/2026'));
    }

    public function test_avanca_para_proximo_dia_util_no_carnaval_quarta_de_cinzas_e_corpus_christi(): void
    {
        $service = new DiaUtilBrasilService();

        // Em 2026 (Páscoa 05/04): Carnaval 16/02 e 17/02, Quarta de Cinzas 18/02 -> 19/02/2026 (quinta)
        $this->assertSame('19/02/2026', $service->resolverDataRealizacaoExame('16/02/2026'));
        $this->assertSame('19/02/2026', $service->resolverDataRealizacaoExame('17/02/2026'));
        $this->assertSame('19/02/2026', $service->resolverDataRealizacaoExame('18/02/2026'));

        // Corpus Christi 04/06/2026 (quinta) -> 05/06/2026 (sexta)
        $this->assertSame('05/06/2026', $service->resolverDataRealizacaoExame('04/06/2026'));
    }

    public function test_retorna_null_quando_data_nao_informada(): void
    {
        $service = new DiaUtilBrasilService();

        $this->assertNull($service->resolverDataRealizacaoExame(null));
        $this->assertNull($service->resolverDataRealizacaoExame(''));
    }
}
