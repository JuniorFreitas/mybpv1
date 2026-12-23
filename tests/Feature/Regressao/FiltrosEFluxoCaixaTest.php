<?php

namespace Tests\Feature\Regressao;

use App\Http\Middleware\CheckPasswordReset;
use App\Http\Middleware\LimitarFiltros;
use App\Models\Lancamento;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\BancoCompleto;
use Tests\TestCase;

/** Defeitos achados nos testes ao vivo: fluxo de caixa de outra empresa e filtros que derrubavam o servidor. */
class FiltrosEFluxoCaixaTest extends TestCase
{
    use BancoCompleto;

    public function test_pagina_gigante_e_limitada_e_lista_em_campo_de_texto_e_recusada(): void
    {
        $pedido = Request::create('/x', 'POST', ['pages' => 99999999, 'porPag' => -5, 'page' => -1]);
        (new LimitarFiltros)->handle($pedido, fn () => null);
        $this->assertSame([LimitarFiltros::MAXIMO_POR_PAGINA, 1, 1], [$pedido->input('pages'), $pedido->input('porPag'), $pedido->input('page')]);

        $this->expectException(HttpException::class);
        (new LimitarFiltros)->handle(Request::create('/x', 'POST', ['campoBusca' => ['x']]), fn () => null);
    }

    public function test_fluxo_de_caixa_de_outra_empresa_nao_abre_nem_muda(): void
    {
        config(['activitylog.enabled' => false]);
        $this->criarBancoCompleto();
        [$minha, $usuario] = $this->criarEmpresaEUsuario();
        [$outra] = $this->criarEmpresaEUsuario();
        // No fluxo de caixa a "empresa" do endereço é o usuário cujo id é o da empresa.
        foreach ([$minha, $outra] as $empresa) {
            if (! User::whereKey($empresa->id)->exists()) {
                UserFactory::new()->daEmpresa($empresa)->create(['id' => $empresa->id]);
            }
        }
        $lancamento = $this->inserir('lancamentos', ['empresa_id' => $outra->id, 'descricao' => 'da outra']);
        Gate::before(fn () => true);
        $this->withoutMiddleware(CheckPasswordReset::class);
        $this->actingAs($usuario);

        $this->getJson("g/fluxo-caixa/{$outra->id}")->assertForbidden();
        // O lançamento alheio já some pelo filtro de empresa do modelo (404); o cadastro da outra conta é barrado (403).
        $this->assertContains($this->getJson("g/fluxo-caixa/{$outra->id}/lancamento/{$lancamento}")->status(), [403, 404]);
        $this->postJson("g/fluxo-caixa/{$outra->id}/atualizaFluxoCaixa", ['intervalo' => '01/01/2026 até 31/01/2026'])->assertForbidden();
        $this->assertContains($this->deleteJson("g/fluxo-caixa/{$outra->id}/lancamento/{$lancamento}")->status(), [403, 404]);
        $this->deleteJson("g/fluxo-caixa/{$minha->id}/lancamento/{$lancamento}")->assertNotFound();
        $this->assertSame('da outra', DB::table('lancamentos')->where('id', $lancamento)->value('descricao'));
        $this->assertNotNull(Lancamento::withoutGlobalScopes()->find($lancamento));
        $this->getJson("g/fluxo-caixa/{$minha->id}")->assertOk();
    }
}
