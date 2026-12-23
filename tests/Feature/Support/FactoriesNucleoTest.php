<?php

namespace Tests\Feature\Support;

use App\Models\Admissao;
use App\Models\Cliente;
use App\Models\Curriculo;
use App\Models\FeedbackCurriculo;
use App\Models\User;
use Database\Factories\AdmissaoFactory;
use Database\Factories\EmpresaFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\Support\EsquemaNucleo;
use Tests\TestCase;

/**
 * E2-05 — As factories do núcleo montam os dados como no banco real (empresa = usuário + cliente de
 * mesmo id; currículo com o id do usuário; admissão → feedback → currículo).
 */
class FactoriesNucleoTest extends TestCase
{
    use EsquemaNucleo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarEsquemaNucleo();
    }

    public function test_empresa_e_usuario_e_cliente_com_o_mesmo_id(): void
    {
        $empresa = EmpresaFactory::new()->create();

        $usuario = EmpresaFactory::usuario($empresa);
        $this->assertSame(User::EMPRESA, $usuario->tipo);
        $this->assertSame($usuario->id, (int) $usuario->empresa_id);
        $this->assertSame(Cliente::TIPO_PESSOA_JURIDICA, DB::table('clientes')->where('id', $empresa->id)->value('tipo'));
    }

    public function test_admissao_monta_a_cadeia_ate_o_usuario_da_empresa(): void
    {
        $empresa = EmpresaFactory::new()->create();

        $admissao = AdmissaoFactory::new()->daEmpresa($empresa)->create();

        $feedback = FeedbackCurriculo::withoutGlobalScopes()->findOrFail($admissao->feedback_id);
        $curriculo = Curriculo::withoutGlobalScopes()->findOrFail($feedback->curriculo_id); // app/Scopes/ScopeEmpresa exige login
        $pessoa = User::withoutGlobalScopes()->findOrFail($curriculo->id);
        $this->assertSame($empresa->id, (int) $feedback->empresa_id);
        $this->assertSame($empresa->id, (int) $pessoa->empresa_id);
        $this->assertSame(User::CANDIDATO, $pessoa->tipo);
        $this->assertSame($pessoa->nome, DB::table('curriculos')->where('id', $curriculo->id)->value('nome')); // o accessor devolve em maiúsculas
        $this->assertEquals(2500.0, (float) DB::table('admissoes')->where('id', $admissao->id)->value('salario')); // e não 250000
        $this->assertSame(Admissao::STATUS_ADMISSAO_ADMITIDO, $admissao->status);
    }

    public function test_usuario_entra_com_a_senha_de_teste_sem_troca_obrigatoria(): void
    {
        $empresa = EmpresaFactory::new()->create();

        $comum = UserFactory::new()->daEmpresa($empresa)->create()->fresh();
        $trocar = UserFactory::new()->daEmpresa($empresa)->exigeTrocaDeSenha()->create()->fresh();

        $this->assertTrue(Hash::check(UserFactory::SENHA, $comum->password));
        $this->assertFalse((bool) $comum->require_password_reset);
        $this->assertTrue((bool) $trocar->require_password_reset);
    }

    /**
     * Campo no `$fillable` que não existe na tabela real passa calado no create/update (e quebra
     * no MySQL com "Unknown column" só quando alguém preenche). O esquema de teste é o do MySQL.
     */
    public function test_fillable_dos_models_do_nucleo_existe_na_tabela(): void
    {
        // Conhecidos (E2-10): `ex_funcionario` é coluna de `parecer_rh`, não de `admissoes`.
        $conhecidos = ['Admissao::ex_funcionario'];
        $faltando = [];
        foreach ([User::class, Cliente::class, Curriculo::class, FeedbackCurriculo::class, Admissao::class] as $classe) {
            $model = new $classe;
            $colunas = Schema::getColumnListing($model->getTable());
            foreach (array_diff($model->getFillable(), $colunas) as $campo) {
                $nome = class_basename($classe).'::'.$campo;
                if (! in_array($nome, $conhecidos, true)) {
                    $faltando[] = $nome;
                }
            }
        }

        $this->assertSame([], $faltando, 'Campos do $fillable sem coluna na tabela: '.implode(', ', $faltando));
    }
}
