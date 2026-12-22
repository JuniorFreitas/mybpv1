<?php

namespace Tests\Unit\Upgrade\Laravel13;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RotasRegistradasTest extends TestCase
{
    #[Test]
    public function todas_as_rotas_apontam_para_controllers_existentes(): void
    {
        $semClasse = array_filter(
            $this->acoesDeController(),
            fn (array $acao) => ! class_exists($acao['classe'])
        );

        $this->assertGreaterThan(100, count(Route::getRoutes()->getRoutes()));
        $this->assertSame([], array_column($semClasse, 'descricao'));
    }

    #[Test]
    public function nenhuma_rota_aponta_para_metodo_inexistente_ou_vazio(): void
    {
        $problemas = [];
        foreach ($this->acoesDeController() as $acao) {
            if (! class_exists($acao['classe'])) {
                continue;
            }
            if (! method_exists($acao['classe'], $acao['metodo'])) {
                $problemas[] = 'inexistente: '.$acao['descricao'];

                continue;
            }

            $metodo = new \ReflectionMethod($acao['classe'], $acao['metodo']);
            $linhas = array_slice(file((string) $metodo->getFileName()), $metodo->getStartLine() - 1, $metodo->getEndLine() - $metodo->getStartLine() + 1);
            // Corpo só com espaços e comentários responde 200 em branco, sem checar permissão.
            $codigo = (string) preg_replace('#/\*.*?\*/|//[^\n]*#s', '', implode('', $linhas));
            if (preg_match('/\{\s*\}\s*$/', $codigo) === 1) {
                $problemas[] = 'vazio: '.$acao['descricao'];
            }
        }

        $this->assertSame([], $problemas, "Registre a rota só quando o método existir e fizer algo:\n".implode("\n", $problemas));
    }

    #[Test]
    public function parametro_de_model_tem_o_mesmo_nome_na_rota(): void
    {
        $problemas = [];
        foreach ($this->acoesDeController() as $acao) {
            if (! method_exists($acao['classe'], $acao['metodo'])) {
                continue;
            }
            $naRota = array_map(fn (string $n) => strtolower(str_replace('_', '', $n)), $acao['parametros']);
            foreach ((new \ReflectionMethod($acao['classe'], $acao['metodo']))->getParameters() as $parametro) {
                $tipo = $parametro->getType();
                if ($tipo instanceof \ReflectionNamedType && ! $tipo->allowsNull() && is_subclass_of($tipo->getName(), Model::class)
                    && ! in_array(strtolower(str_replace('_', '', $parametro->getName())), $naRota, true)) {
                    // Sem o mesmo nome o Laravel injeta um model vazio, sem erro.
                    $problemas[] = $acao['descricao'].' espera $'.$parametro->getName();
                }
            }
        }

        $this->assertSame([], $problemas, implode("\n", $problemas));
    }

    #[Test]
    public function nenhuma_rota_fixa_e_capturada_por_outra_com_parametro(): void
    {
        $problemas = [];
        foreach (Route::getRoutes()->getRoutes() as $rota) {
            if (str_contains($rota->uri(), '{')) {
                continue;
            }
            foreach (array_diff($rota->methods(), ['HEAD', 'OPTIONS', 'PATCH']) as $metodo) {
                $atende = Route::getRoutes()->match(Request::create('/'.ltrim($rota->uri(), '/'), $metodo));
                if ($atende->getActionName() !== $rota->getActionName()) {
                    $problemas[] = "{$metodo} {$rota->uri()} cai em {$atende->uri()} ({$atende->getActionName()})";
                }
            }
        }

        $this->assertSame([], $problemas, "Declare a rota fixa antes ou restrinja o parâmetro (whereNumber):\n".implode("\n", $problemas));
    }

    /** @return list<array{classe: string, metodo: string, descricao: string, parametros: list<string>}> */
    private function acoesDeController(): array
    {
        $acoes = [];

        foreach (Route::getRoutes()->getRoutes() as $rota) {
            $acao = $rota->getActionName();
            if ($acao === 'Closure' || str_starts_with($acao, 'Illuminate\\')) {
                continue;
            }

            [$classe, $metodo] = array_pad(explode('@', $acao, 2), 2, '__invoke');
            $acoes[] = [
                'classe' => $classe,
                'metodo' => $metodo,
                'parametros' => $rota->parameterNames(),
                'descricao' => implode('|', $rota->methods()).' '.$rota->uri().' -> '.$acao,
            ];
        }

        return $acoes;
    }
}
