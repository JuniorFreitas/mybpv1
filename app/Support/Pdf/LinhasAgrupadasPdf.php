<?php

namespace App\Support\Pdf;

/**
 * Marca linhas já ordenadas por grupo para relatórios renderizados em partes:
 * um grupo pode começar em uma parte e terminar em outra, então a view decide
 * título e subtotal pela própria linha, e não pela posição dentro da parte.
 */
class LinhasAgrupadasPdf
{
    /**
     * @param list<array<string, mixed>> $linhas ordenadas de forma que cada grupo seja contíguo
     * @return list<array<string, mixed>> linhas com primeiro_do_grupo, ultimo_do_grupo e total_do_grupo
     */
    public static function marcar(array $linhas, string $chaveGrupo): array
    {
        $totais = array_count_values(array_map(fn (array $linha) => (string) $linha[$chaveGrupo], $linhas));
        $ultimoIndice = count($linhas) - 1;

        foreach ($linhas as $indice => &$linha) {
            $grupo = (string) $linha[$chaveGrupo];
            $linha['primeiro_do_grupo'] = $indice === 0 || (string) $linhas[$indice - 1][$chaveGrupo] !== $grupo;
            $linha['ultimo_do_grupo'] = $indice === $ultimoIndice || (string) $linhas[$indice + 1][$chaveGrupo] !== $grupo;
            $linha['total_do_grupo'] = $totais[$grupo];
        }
        unset($linha);

        return $linhas;
    }
}
