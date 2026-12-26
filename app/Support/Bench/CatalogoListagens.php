<?php

namespace App\Support\Bench;

/**
 * Cenários de listagem usados no bench periódico (P1/P4 e telas já medidas na branch).
 *
 * pages/porPagina/porPag são preenchidos na hora da execução.
 */
final class CatalogoListagens
{
    /**
     * @return array<string, array{nome: string, uri: string, pagina: string, payload: array<string, mixed>, grupo: string, teto: bool}>
     */
    public static function todos(): array
    {
        return [
            'historico' => self::item('Histórico', '/g/historico/atualizar', 'pages', [], 'listagem', true),
            'historico-busca' => self::item('Histórico busca', '/g/historico/atualizar', 'pages', ['campoBusca' => 'silva'], 'listagem', false),
            'usuarios' => self::item('Usuários', '/g/usuarios/atualizar', 'porPagina', [], 'listagem', false),
            'usuarios-busca' => self::item('Usuários busca', '/g/usuarios/atualizar', 'porPagina', ['campoBusca' => 'adriano'], 'listagem', false),
            'ferias' => self::item('Férias previstas', '/g/planejamento/movimentacao/ferias-prevista/atualizar', 'pages', [], 'listagem', true),
            'portaria' => self::item('Portaria', '/g/portaria/atualizar', 'pages', [], 'P4', true),
            'posadmissao' => self::item('Pós-admissão', '/g/posadmissao/atualizar', 'pages', [], 'listagem', true),
            'parecer-tecnico' => self::item('Parecer técnico', '/g/entrevistas/parecer-entrevista-tecnica/atualizar', 'pages', [], 'P4', true),
            'parecer-teste' => self::item('Parecer teste prático', '/g/entrevistas/parecer-teste-pratico/atualizar', 'pages', [], 'P4', true),
            'resultado-integrado' => self::item('Resultado integrado', '/g/entrevistas/resultado-integrado/atualizar', 'pages', [], 'P4', true),
            'entrevista-rh' => self::item('Entrevista RH', '/g/entrevistas/entrevista-rh/atualizar', 'pages', [], 'P4', true),
            'entrevista-gestor' => self::item('Entrevista gestor', '/g/entrevistas/entrevista-gestor/atualizar', 'pages', [], 'P4', true),
            'certificado' => self::item('Certificado', '/g/certificado/atualizar', 'pages', [], 'P4', true),
            'preadmissao' => self::item('Pré-admissão', '/g/preadmissao/atualizar', 'pages', [], 'P4', true),
            'curriculos-selecionados' => self::item('Currículos selecionados', '/g/curriculos/curriculos-selecionados/atualizar', 'pages', [], 'P4', true),
            'recrutamento' => self::item('Recrutamento', '/g/curriculos/recrutamentos/atualizar', 'pages', [], 'listagem', true),
            'avaliar' => self::item('Avaliações (decorarFeedbacks)', '/g/cadastro/avaliacoes/avaliar/atualizar', 'porPag', [], 'P1', false),
        ];
    }

    /**
     * @param  list<string>  $apenas
     * @return array<string, array{nome: string, uri: string, pagina: string, payload: array<string, mixed>, grupo: string, teto: bool}>
     */
    public static function filtrar(array $apenas = [], bool $incluirTeto = false, int $pages = 20, int $pagesTeto = 500): array
    {
        $catalogo = self::todos();
        if ($apenas !== []) {
            $catalogo = array_intersect_key($catalogo, array_flip($apenas));
        }

        $cenarios = [];
        foreach ($catalogo as $chave => $item) {
            $cenarios[$chave] = self::comPagina($item, $pages);
            if ($incluirTeto && $item['teto']) {
                $cenarios[$chave . '-teto'] = self::comPagina($item, $pagesTeto);
                $cenarios[$chave . '-teto']['nome'] = $item['nome'] . ' (pages=' . $pagesTeto . ')';
            }
        }

        return $cenarios;
    }

    /**
     * @param  array{nome: string, uri: string, pagina: string, payload: array<string, mixed>, grupo: string, teto: bool}  $item
     * @return array{nome: string, uri: string, pagina: string, payload: array<string, mixed>, grupo: string, teto: bool}
     */
    private static function comPagina(array $item, int $pages): array
    {
        $item['payload'][$item['pagina']] = $pages;

        return $item;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{nome: string, uri: string, pagina: string, payload: array<string, mixed>, grupo: string, teto: bool}
     */
    private static function item(string $nome, string $uri, string $pagina, array $payload, string $grupo, bool $teto): array
    {
        return [
            'nome' => $nome,
            'uri' => $uri,
            'pagina' => $pagina,
            'payload' => $payload,
            'grupo' => $grupo,
            'teto' => $teto,
        ];
    }
}
