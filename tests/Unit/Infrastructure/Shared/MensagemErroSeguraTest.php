<?php

namespace Tests\Unit\Infrastructure\Shared;

use App\Domain\Recrutamento\Exceptions\VinculoAtivoException;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MensagemErroSeguraTest extends TestCase
{
    public function test_mensagem_de_regra_de_negocio_lancada_no_sistema_e_mantida(): void
    {
        $e = $this->lancadaEmApp(new \RuntimeException('O candidato já possui admissão em andamento.'));

        $this->assertSame('O candidato já possui admissão em andamento.', MensagemErroSegura::paraUsuario($e));
    }

    public function test_excecao_do_proprio_sistema_e_mantida(): void
    {
        $e = new VinculoAtivoException('Colaborador com vínculo ativo.', 10, 'ativo', ['cargo']);

        $this->assertSame('Colaborador com vínculo ativo.', MensagemErroSegura::paraUsuario($e));
    }

    public function test_abort_4xx_e_mantido_e_5xx_vira_generica(): void
    {
        $this->assertSame('Sessão não é local', MensagemErroSegura::paraUsuario(new HttpException(400, 'Sessão não é local')));
        $this->assertStringStartsWith(MensagemErroSegura::GENERICA, MensagemErroSegura::paraUsuario(new HttpException(503, 'Redis caiu')));
    }

    public function test_query_exception_nao_expoe_sql_nem_cpf_e_loga_mascarado(): void
    {
        Log::spy();
        $e = new QueryException(
            'mysql',
            'insert into curriculos (cpf, email) values (?, ?)',
            ['123.456.789-09', 'pessoa@empresa.test'],
            new \PDOException('SQLSTATE[23000]: Duplicate entry')
        );

        $resposta = MensagemErroSegura::paraUsuario($e);

        $this->assertStringStartsWith(MensagemErroSegura::GENERICA, $resposta);
        $this->assertStringNotContainsString('SQLSTATE', $resposta);
        $this->assertStringNotContainsString('123.456.789-09', $resposta);
        $this->assertStringContainsString(MensagemErroSegura::codigo(), $resposta);

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $msg, array $ctx) {
            return $msg === 'Erro ocultado do usuário'
                && $ctx['codigo_erro'] === MensagemErroSegura::codigo()
                && $ctx['excecao'] === QueryException::class
                && ! str_contains($ctx['mensagem'], '123.456.789-09')
                && ! str_contains($ctx['mensagem'], 'pessoa@empresa.test')
                && str_contains($ctx['mensagem'], 'SQLSTATE');
        });
    }

    public function test_excecao_base_lancada_fora_de_app_vira_generica(): void
    {
        // Lançada aqui em tests/ (equivale a vendor/): não é texto escrito para o usuário.
        $resposta = MensagemErroSegura::paraUsuario(new \InvalidArgumentException('Could not parse "abc": Failed to parse time string'));

        $this->assertStringStartsWith(MensagemErroSegura::GENERICA, $resposta);
        $this->assertStringNotContainsString('Could not parse', $resposta);
    }

    public function test_erro_de_php_lancado_no_sistema_vira_generica(): void
    {
        $e = $this->lancadaEmApp(new \TypeError('App\\Models\\User::nome(): Return value must be of type string, null returned'));

        $this->assertStringStartsWith(MensagemErroSegura::GENERICA, MensagemErroSegura::paraUsuario($e));
    }

    public function test_subclasse_do_framework_nao_passa_como_regra_de_negocio(): void
    {
        $e = $this->lancadaEmApp(new \ErrorException('Undefined array key "cpf"'));

        $this->assertStringStartsWith(MensagemErroSegura::GENERICA, MensagemErroSegura::paraUsuario($e));
    }

    public function test_mensagem_segura_vazia_vira_generica_e_aceita_prefixo(): void
    {
        $e = $this->lancadaEmApp(new \Exception(''));

        $this->assertStringStartsWith('Erro ao salvar.', MensagemErroSegura::paraUsuario($e, 'Erro ao salvar.'));
    }

    public function test_codigo_e_o_mesmo_durante_o_request(): void
    {
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{8}$/', MensagemErroSegura::codigo());
        $this->assertSame(MensagemErroSegura::codigo(), MensagemErroSegura::codigo());
    }

    public function test_para_gravar_gera_codigo_novo_a_cada_erro_e_loga_segundo_plano(): void
    {
        Log::spy();
        $erro = fn () => new QueryException('mysql', 'select 1', [], new \PDOException('SQLSTATE[HY000]: General error'));

        $primeira = MensagemErroSegura::paraGravar($erro());
        $segunda = MensagemErroSegura::paraGravar($erro());

        $this->assertStringStartsWith(MensagemErroSegura::GENERICA, $primeira);
        $this->assertStringNotContainsString('SQLSTATE', $primeira);
        preg_match('/código ([A-Z0-9]{8})\./', $primeira, $a);
        preg_match('/código ([A-Z0-9]{8})\./', $segunda, $b);
        $this->assertNotSame($a[1], $b[1], 'num worker de fila cada erro precisa de um código próprio');

        Log::shouldHaveReceived('warning')->twice()->withArgs(
            fn (string $msg, array $ctx) => $ctx['contexto'] === 'segundo_plano' && $ctx['rota'] === null
        );
    }

    public function test_para_gravar_mantem_mensagem_de_regra_de_negocio(): void
    {
        $e = $this->lancadaEmApp(new \RuntimeException('Treinamento não encontrado para o código informado.'));

        $this->assertSame('Treinamento não encontrado para o código informado.', MensagemErroSegura::paraGravar($e));
    }

    /** Simula `throw` feito por um arquivo de app/ (é isso que a regra D-015 verifica). */
    private function lancadaEmApp(\Throwable $e): \Throwable
    {
        $prop = new \ReflectionProperty($e instanceof \Exception ? \Exception::class : \Error::class, 'file');
        $prop->setValue($e, app_path('Services/Exemplo/ServicoDeExemplo.php'));

        return $e;
    }
}
