<?php

namespace Tests\Feature\Regressao;

use App\Http\Middleware\CheckPasswordReset;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BancoCompleto;
use Tests\TestCase;

/** Entradas incompletas respondem com aviso (nunca erro 500) e ações antes abertas exigem permissão. */
class EntradasEAcessosRevisadosTest extends TestCase
{
    use BancoCompleto;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->criarBancoCompleto();
        foreach (array_keys(config('filesystems.disks')) as $disco) {
            Storage::fake($disco);
        }
        $this->withoutMiddleware([CheckPasswordReset::class, ThrottleRequests::class]);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function acoesSensiveis(): array
    {
        return [
            'histórico: listagem com CPF' => ['POST', 'g/historico/atualizar'],
            'histórico: ficha do colaborador' => ['GET', 'g/historico/1'],
            'pós-admissão: exportação' => ['POST', 'g/posadmissao/export'],
            'movimentação: admissões' => ['POST', 'g/planejamento/movimentacao/admissoes-prevista/atualizar'],
            'movimentação: demissões' => ['POST', 'g/planejamento/movimentacao/demissao-prevista/export'],
            'movimentação: férias' => ['POST', 'g/planejamento/movimentacao/ferias-prevista/export'],
            'movimentação: mudança de cargo' => ['POST', 'g/planejamento/movimentacao/mudanca-cargo/atualizar'],
        ];
    }

    #[DataProvider('acoesSensiveis')]
    public function test_sem_permissao_a_acao_e_negada(string $metodo, string $uri): void
    {
        [, $usuario] = $this->criarEmpresaEUsuario();
        Gate::before(fn () => false);

        $this->actingAs($usuario)->json($metodo, $uri)->assertForbidden();
    }

    /** O portal repassava um pedido do tipo errado: todo envio de currículo dava erro 500. */
    public function test_portal_de_vagas_valida_o_curriculo_em_vez_de_quebrar(): void
    {
        [$empresa] = $this->criarEmpresaEUsuario();

        $this->postJson("publico/portal-vagas/{$empresa->id}/cadastra-curriculo", [])
            ->assertStatus(400)
            ->assertJsonStructure(['msg']);
    }

    /** Enviar sem arquivo chamava um método em um valor vazio. */
    public function test_envio_sem_arquivo_responde_com_aviso(): void
    {
        [, $usuario] = $this->criarEmpresaEUsuario();
        Gate::before(fn () => true);

        $this->actingAs($usuario)->postJson('g/ocorrencia/uploadAnexos')->assertStatus(400);
    }
}
