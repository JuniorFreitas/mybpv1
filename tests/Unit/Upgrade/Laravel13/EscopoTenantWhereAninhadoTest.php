<?php

namespace Tests\Unit\Upgrade\Laravel13;

use App\Models\Tag;
use App\Models\User;
use App\Tenant\Scopes\ScopeEmpresa;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * No Laravel 13, remover um global scope dentro de um where aninhado remove o
 * scope da query inteira. Com o ScopeEmpresa isso vaza dados entre empresas,
 * por isso o padrão é proibido no código de aplicação.
 */
class EscopoTenantWhereAninhadoTest extends TestCase
{
    private const PADRAO_WHERE_COM_CLOSURE = '/->(where|orWhere|whereNot|orWhereNot)\(\s*(static\s+)?(function|fn)\b/';

    private const REMOCAO_DE_ESCOPO = '/withoutGlobalScopes?\(|onlyTrashed\(|withTrashed\(/';

    protected function setUp(): void
    {
        parent::setUp();

        $usuario = new User(['empresa_id' => 42]);
        $usuario->id = 1;
        $this->actingAs($usuario);
    }

    #[Test]
    public function escopo_tenant_continua_aplicado_com_where_aninhado(): void
    {
        $query = Tag::query()->where(function ($q) {
            $q->where('nome', 'a')->orWhere('nome', 'b');
        });

        $this->assertStringContainsString('"empresa_id" = ?', $query->toSql());
        $this->assertContains(42, $query->getBindings());
    }

    #[Test]
    public function remover_escopo_no_where_aninhado_remove_da_query_inteira(): void
    {
        $query = Tag::query()->where(function ($q) {
            $q->withoutGlobalScope(ScopeEmpresa::class)->where('nome', 'a');
        });

        $this->assertStringNotContainsString('empresa_id', $query->toSql());
    }

    #[Test]
    public function codigo_da_aplicacao_nao_remove_escopo_dentro_de_where_aninhado(): void
    {
        $ocorrencias = [];

        foreach (File::allFiles(app_path()) as $arquivo) {
            if ($arquivo->getExtension() !== 'php') {
                continue;
            }

            $codigo = $arquivo->getContents();
            if (!preg_match_all(self::PADRAO_WHERE_COM_CLOSURE, $codigo, $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            foreach ($matches[0] as [$trecho, $offset]) {
                $abertura = $offset + strpos($trecho, '(');
                $argumentos = $this->trechoEntreParenteses($codigo, $abertura);

                if (preg_match(self::REMOCAO_DE_ESCOPO, $argumentos)) {
                    $linha = substr_count(substr($codigo, 0, $offset), "\n") + 1;
                    $ocorrencias[] = $arquivo->getRelativePathname() . ':' . $linha;
                }
            }
        }

        $this->assertSame([], $ocorrencias, "Remova o escopo no builder externo:\n" . implode("\n", $ocorrencias));
    }

    private function trechoEntreParenteses(string $codigo, int $abertura): string
    {
        $profundidade = 0;
        $tamanho = strlen($codigo);

        for ($i = $abertura; $i < $tamanho; $i++) {
            if ($codigo[$i] === '(') {
                $profundidade++;
            } elseif ($codigo[$i] === ')' && --$profundidade === 0) {
                return substr($codigo, $abertura, $i - $abertura + 1);
            }
        }

        return substr($codigo, $abertura);
    }
}
