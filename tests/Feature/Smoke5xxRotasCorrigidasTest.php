<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Garante que rotas que geravam 500 no smoke (create/index ausentes)
 * foram removidas do resource (except).
 */
class Smoke5xxRotasCorrigidasTest extends TestCase
{
    public function test_rotas_create_index_show_api_somente_nao_existem(): void
    {
        $ausentes = [
            'g.pcmsos.pcmso.create',
            'g.pcmsos.pcmso.index',
            'g.assinaturacarteira.assinaturacarteira.create',
            'g.assinaturacarteira.assinaturacarteira.index',
            'g.itenscloud.itenscloud.create',
            'g.itenscloud.itenscloud.index',
            'g.cloud.cloud.create',
            'g.areas.areas.create',
            'g.areas.areas.show',
            'g.avaliacao.avaliacao.create',
            'g.avaliacao.avaliacao.show',
            'g.avaliacaotipo.avaliacaotipo.create',
            'g.avaliacaotipo.avaliacaotipo.show',
            'g.avaliadortipo.avaliadortipo.create',
            'g.avaliadortipo.avaliadortipo.show',
            'g.dossietipos.dossietipos.create',
            'g.dossietipos.dossietipos.show',
            'g.movimentacao.solicitacao_admissoes.admissoes-prevista.create',
            'g.movimentacao.solicitacao_admissoes.admissoes-prevista.show',
            'g.movimentacao.solicitacao_demissao.demissao-prevista.create',
            'g.movimentacao.solicitacao_demissao.demissao-prevista.show',
            'g.administracao.aniversariantes.create',
            'g.administracao.aniversariantes.show',
            'g.acesso-clinica.acesso-clinica.create',
            'g.acesso-clinica.acesso-clinica.show',
        ];

        foreach ($ausentes as $name) {
            $this->assertFalse(
                Route::has($name),
                "Rota {$name} não deveria existir (except create/index/show)"
            );
        }
    }

    public function test_cloud_index_e_store_ainda_existem(): void
    {
        $this->assertTrue(Route::has('g.cloud.cloud.index'));
        $this->assertTrue(Route::has('g.cloud.cloud.store'));
        $this->assertTrue(Route::has('g.cloud.cloud.single'));
    }
}
