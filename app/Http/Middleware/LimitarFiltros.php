<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Protege as listagens: página gigante derruba o servidor por falta de memória, e lista onde se espera texto dá erro 500. */
class LimitarFiltros
{
    public const MAXIMO_POR_PAGINA = 200;

    private const PAGINACAO = ['pages', 'porPag', 'porPagina', 'por_pagina', 'per_page'];

    private const TEXTO = ['campoBusca', 'campo_busca', 'busca', 'campoCPF', 'campoNome'];

    public function handle(Request $request, Closure $next): mixed
    {
        foreach (self::TEXTO as $campo) {
            abort_if(is_array($request->input($campo)), 422, "O campo {$campo} deve ser um texto.");
        }

        foreach (self::PAGINACAO as $campo) {
            $valor = $request->input($campo);
            if ($valor !== null && $valor !== '') {
                $limitado = is_numeric($valor) ? max(1, min((int) $valor, self::MAXIMO_POR_PAGINA)) : self::MAXIMO_POR_PAGINA;
                $request->merge([$campo => $limitado]);
            }
        }

        $pagina = $request->input('page');
        if ($pagina !== null && (! is_numeric($pagina) || $pagina < 1)) {
            $request->merge(['page' => 1]);
        }

        return $next($request);
    }
}
