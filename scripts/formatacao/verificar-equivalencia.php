<?php

/**
 * E2-13 — Prova que um lote de formatação (Pint) não mudou o código, só o estilo.
 *
 * Compara a AST de cada arquivo antes e depois, com os nomes resolvidos (o `use` vira nome
 * completo) e sem o que é só aparência: comentários, posições, tipo de aspas, ordem/alias dos
 * `use`, caixa de nomes nativos (`Count()`/`count()`, `TRUE`/`true`, `Self`/`self`) e nullable
 * implícito (`string $x = null` ≡ `?string $x = null`) e a ordem dos `use` de trait (regra
 * `ordered_traits`; conflito entre traits exige `insteadof`, então a ordem não muda o método).
 * Em models a ordem das traits define a ordem de boot/initialize: use `--traits-estrito`.
 * Também ignora variável do `use (...)` de closure que o corpo não usa (regra `lambda_not_used_import`),
 * desde que a closure não leia variáveis de forma indireta (`compact`, `extract`, `$$x`, `include`…).
 * E ainda: `else { if … }` ≡ `elseif` (regra `elseif`), ordem das interfaces em `implements`/`extends`
 * (`ordered_interfaces`) e `private $a, $b;` ≡ uma declaração por propriedade
 * (`single_class_element_per_statement`).
 *
 * Uso: php scripts/formatacao/verificar-equivalencia.php <pasta-com-as-copias-de-antes> <arquivo>... [--detalhe] [--traits-estrito]
 *      (a cópia de antes de `app/X.php` fica em `<pasta>/app/X.php`)
 * Saída: lista os arquivos cuja AST mudou; código 1 se houver algum.
 */

use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\NodeDumper;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

require __DIR__.'/../../vendor/autoload.php';

[$script, $pastaAntes] = $argv + [null, null];
$arquivos = array_values(array_filter(array_slice($argv, 2), fn ($a) => ! str_starts_with($a, '--')));
$traitsEstrito = in_array('--traits-estrito', $argv, true);
if ($pastaAntes === null || $arquivos === []) {
    fwrite(STDERR, "Uso: php {$script} <pasta-antes> <arquivo>...\n");
    exit(2);
}

$normalizador = new class($traitsEstrito) extends NodeVisitorAbstract
{
    private const ESPECIAIS = ['self', 'static', 'parent'];

    public function __construct(private bool $traitsEstrito) {}

    public function enterNode(Node $node)
    {
        if ($node instanceof Node\Stmt\Class_ || $node instanceof Node\Stmt\Enum_) {
            usort($node->implements, fn (Node\Name $a, Node\Name $b) => strcmp(strtolower($a->toString()), strtolower($b->toString())));
        }
        if ($node instanceof Node\Stmt\Interface_) {
            usort($node->extends, fn (Node\Name $a, Node\Name $b) => strcmp(strtolower($a->toString()), strtolower($b->toString())));
        }
        if ($node instanceof Node\Stmt\ClassLike) {
            $node->stmts = $this->umElementoPorDeclaracao($node->stmts);
        }

        if ($node instanceof Node\Stmt\TraitUse && ! $this->traitsEstrito) {
            usort($node->traits, fn (Node\Name $a, Node\Name $b) => strcmp(strtolower($a->toString()), strtolower($b->toString())));
        }

        // `string $x = null` e `?string $x = null` são o mesmo tipo.
        if ($node instanceof Node\Param && $node->type !== null && ! $node->type instanceof Node\NullableType
            && ! $node->type instanceof Node\UnionType && ! $node->type instanceof Node\IntersectionType
            && $node->default instanceof Node\Expr\ConstFetch && strtolower($node->default->name->toString()) === 'null'
            && ! in_array(strtolower($node->type->toString()), ['mixed', 'null'], true)) {
            $node->type = new Node\NullableType($node->type);
        }

        if ($node instanceof Node\Expr\FuncCall && $node->name instanceof Node\Name) {
            $node->name = new Node\Name(strtolower($node->name->toString()));
        }
        if ($node instanceof Node\Expr\ConstFetch && in_array(strtolower($node->name->toString()), ['true', 'false', 'null'], true)) {
            $node->name = new Node\Name(strtolower($node->name->toString()));
        }
        if ($node instanceof Node\Name && in_array(strtolower($node->toString()), self::ESPECIAIS, true)) {
            return new Node\Name(strtolower($node->toString()));
        }
        // Tipos escalares não diferenciam caixa (`String` ≡ `string`); propriedades sim, então só tipos.
        foreach (['type', 'returnType'] as $campo) {
            if (property_exists($node, $campo) && $node->{$campo} instanceof Node) { // `type` também é int em Use_/Include_
                $node->{$campo} = $this->tipoMinusculo($node->{$campo});
            }
        }

        return null;
    }

    /**
     * @param  list<Node\Stmt>  $stmts
     * @return list<Node\Stmt>
     */
    private function umElementoPorDeclaracao(array $stmts): array
    {
        $saida = [];
        foreach ($stmts as $stmt) {
            if ($stmt instanceof Node\Stmt\Property && count($stmt->props) > 1) {
                foreach ($stmt->props as $prop) {
                    $saida[] = new Node\Stmt\Property($stmt->flags, [$prop], [], $stmt->type, $stmt->attrGroups);
                }
            } elseif ($stmt instanceof Node\Stmt\ClassConst && count($stmt->consts) > 1) {
                foreach ($stmt->consts as $const) {
                    $saida[] = new Node\Stmt\ClassConst([$const], $stmt->flags, [], $stmt->attrGroups, $stmt->type);
                }
            } else {
                $saida[] = $stmt;
            }
        }

        return $saida;
    }

    /** @return list<Node\ClosureUse> */
    private function usesReferenciados(Node\Expr\Closure $closure): array
    {
        $finder = new NodeFinder;
        $indireto = $finder->findFirst($closure->stmts, function (Node $n): bool {
            return ($n instanceof Node\Expr\Variable && ! is_string($n->name))
                || $n instanceof Node\Expr\Include_ || $n instanceof Node\Expr\Eval_
                || ($n instanceof Node\Expr\FuncCall && $n->name instanceof Node\Name
                    && in_array(strtolower($n->name->getLast()), ['compact', 'extract', 'get_defined_vars', 'func_get_args'], true));
        });
        if ($indireto !== null) {
            return $closure->uses;
        }

        $usadas = [];
        foreach ($finder->findInstanceOf($closure->stmts, Node\Expr\Variable::class) as $v) {
            if (is_string($v->name)) {
                $usadas[$v->name] = true;
            }
        }

        return array_values(array_filter($closure->uses, fn (Node\ClosureUse $u) => isset($usadas[$u->var->name])));
    }

    private function tipoMinusculo(Node $tipo): Node
    {
        if ($tipo instanceof Node\Identifier) {
            return new Node\Identifier(strtolower($tipo->name));
        }
        if ($tipo instanceof Node\NullableType) {
            $tipo->type = $this->tipoMinusculo($tipo->type);
        }

        return $tipo;
    }

    public function leaveNode(Node $node)
    {
        // `else { if (...) {...} }` com só esse if dentro ≡ `elseif (...)` (de dentro para fora).
        if ($node instanceof Node\Stmt\If_ && $node->else !== null
            && count($node->else->stmts) === 1 && $node->else->stmts[0] instanceof Node\Stmt\If_) {
            $interno = $node->else->stmts[0];
            $node->elseifs[] = new Node\Stmt\ElseIf_($interno->cond, $interno->stmts);
            array_push($node->elseifs, ...$interno->elseifs);
            $node->else = $interno->else;
        }

        // De dentro para fora: a closure interna já perdeu os `use` que não usa antes de contar a externa.
        if ($node instanceof Node\Expr\Closure && $node->uses !== []) {
            $node->uses = $this->usesReferenciados($node);
        }

        // Sem modificador ≡ `public` (regra `visibility_required`).
        if (($node instanceof Node\Stmt\ClassMethod || $node instanceof Node\Stmt\ClassConst || $node instanceof Node\Stmt\Property)
            && ($node->flags & Modifiers::VISIBILITY_MASK) === 0) {
            $node->flags |= Modifiers::PUBLIC;
        }
        // `{ ... }` solto não cria escopo em PHP (regra `no_unneeded_braces`).
        if ($node instanceof Node\Stmt\Block) {
            return $node->stmts;
        }
        // Comentário sozinho ou `;` a mais.
        if ($node instanceof Node\Stmt\Nop) {
            return NodeTraverser::REMOVE_NODE;
        }

        if ($node instanceof Node\Stmt\Use_ || $node instanceof Node\Stmt\GroupUse) {
            return NodeTraverser::REMOVE_NODE;
        }
        $node->setAttributes([]);

        return null;
    }
};

$parser = (new ParserFactory)->createForNewestSupportedVersion();
$normalizar = function (string $codigo) use ($parser, $normalizador): string {
    $traverser = new NodeTraverser(new NameResolver(null, ['replaceNodes' => true]), $normalizador);

    $ast = $traverser->traverse($parser->parse($codigo));

    // Com --detalhe, a forma legível (para o diff); sem, serialize (sem limite de profundidade nem
    // erro de UTF-8 — json_encode devolvia false nos dois lados e escondia a diferença).
    return in_array('--detalhe', $GLOBALS['argv'], true) ? (new NodeDumper)->dump($ast) : serialize($ast);
};

$mudaram = [];
foreach ($arquivos as $arquivo) {
    $antes = rtrim($pastaAntes, '/').'/'.$arquivo;
    if (! is_file($antes)) {
        $mudaram[] = "{$arquivo}  (sem cópia de antes)";

        continue;
    }
    try {
        $a = $normalizar(file_get_contents($antes));
        $b = $normalizar(file_get_contents($arquivo));
        if ($a !== $b) {
            $mudaram[] = $arquivo;
            if (in_array('--detalhe', $argv, true)) {
                // Grava as duas formas ao lado da pasta de antes, para comparar com `diff -u`.
                $base = rtrim($pastaAntes, '/').'.ast/'.str_replace('/', '__', $arquivo);
                @mkdir(dirname($base), 0777, true);
                file_put_contents($base.'.antes.txt', $a);
                file_put_contents($base.'.depois.txt', $b);
                echo "    AST: {$base}.{antes,depois}.txt\n";
            }
        }
    } catch (Throwable $e) {
        $mudaram[] = "{$arquivo}  (não analisável: ".get_class($e).': '.$e->getMessage().')';
    }
}

echo count($arquivos).' arquivo(s) comparado(s); '.count($mudaram)." com mudança além do estilo.\n";
foreach ($mudaram as $m) {
    echo "  {$m}\n";
}
exit($mudaram === [] ? 0 : 1);
