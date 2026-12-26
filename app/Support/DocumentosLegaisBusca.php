<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Busca das listagens de documentos legais.
 *
 * Contrato guarda razão social/nome/CNPJ/CPF no JSON dados_cadastrais.
 * Documentos empresa/SSMA identificam a parte pelo contrato ou, sem contrato,
 * pela própria empresa.
 */
class DocumentosLegaisBusca
{
    public static function aplicarNoContrato(Builder $query, string $busca): void
    {
        $empresaId = self::empresaIdAutenticada();
        if (!$empresaId) {
            $query->whereRaw('0 = 1');
            return;
        }

        $like = self::like($busca);
        $tabela = $query->getModel()->getTable();

        $query->where($tabela . '.empresa_id', $empresaId)
            ->where(function (Builder $q) use ($busca, $like, $tabela) {
                $q->where($tabela . '.dados_cadastrais->razao_social', 'like', $like)
                    ->orWhere($tabela . '.dados_cadastrais->nome_fantasia', 'like', $like)
                    ->orWhere($tabela . '.dados_cadastrais->cnpj', 'like', $like)
                    ->orWhere($tabela . '.dados_cadastrais->cpf', 'like', $like)
                    ->orWhere($tabela . '.dados_cadastrais->nome', 'like', $like);

                if (ctype_digit($busca)) {
                    $q->orWhere($tabela . '.id', (int) $busca);
                }
            });
    }

    public static function aplicarNoDocumentoVinculado(Builder $query, string $busca): void
    {
        $empresaId = self::empresaIdAutenticada();
        if (!$empresaId) {
            $query->whereRaw('0 = 1');
            return;
        }

        $like = self::like($busca);
        $tabela = $query->getModel()->getTable();

        $query->where($tabela . '.empresa_id', $empresaId)
            ->where(function (Builder $q) use ($busca, $like, $empresaId, $tabela) {
                $q->whereHas('Contrato', function (Builder $contrato) use ($busca, $like, $empresaId) {
                    $tabelaContrato = $contrato->getModel()->getTable();
                    $contrato->where($tabelaContrato . '.empresa_id', $empresaId)
                        ->where(function (Builder $buscaContrato) use ($busca, $like, $tabelaContrato) {
                            $buscaContrato->where($tabelaContrato . '.dados_cadastrais->razao_social', 'like', $like)
                                ->orWhere($tabelaContrato . '.dados_cadastrais->nome_fantasia', 'like', $like)
                                ->orWhere($tabelaContrato . '.dados_cadastrais->cnpj', 'like', $like)
                                ->orWhere($tabelaContrato . '.dados_cadastrais->cpf', 'like', $like)
                                ->orWhere($tabelaContrato . '.dados_cadastrais->nome', 'like', $like);

                            if (ctype_digit($busca)) {
                                $buscaContrato->orWhere($tabelaContrato . '.id', (int) $busca);
                            }
                        });
                })->orWhere(function (Builder $propria) use ($like, $empresaId, $tabela) {
                    $propria->whereNull($tabela . '.contrato_id')
                        ->whereExists(function ($clientes) use ($like, $empresaId) {
                            $clientes->select(DB::raw('1'))
                                ->from('clientes')
                                ->where('clientes.id', $empresaId)
                                ->where(function ($nome) use ($like) {
                                    $nome->where('clientes.razao_social', 'like', $like)
                                        ->orWhere('clientes.nome_fantasia', 'like', $like)
                                        ->orWhere('clientes.cnpj', 'like', $like)
                                        ->orWhere('clientes.nome', 'like', $like)
                                        ->orWhere('clientes.cpf', 'like', $like);
                                });
                        });
                });

                if (ctype_digit($busca)) {
                    $q->orWhere($tabela . '.id', (int) $busca);
                }
            });
    }

    private static function empresaIdAutenticada(): ?int
    {
        $empresaId = auth()->user()?->empresa_id;

        return $empresaId ? (int) $empresaId : null;
    }

    private static function like(string $busca): string
    {
        return '%' . addcslashes($busca, '%_\\') . '%';
    }
}
