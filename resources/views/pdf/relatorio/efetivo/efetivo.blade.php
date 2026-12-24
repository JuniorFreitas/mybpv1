@extends('layouts.pdf')
@section('title','Relatório de Efetivos')
@php
    // Renderizado em partes (GeradorPdfEmPartes): linhas marcadas por LinhasAgrupadasPdf
    $primeiraParte = $dados['primeira_parte'] ?? true;
    $ultimaParte = $dados['ultima_parte'] ?? true;
@endphp
@section('empresa')
    @if($primeiraParte)
        @include('layouts.cabecalioEmpresaJob', ['usuario' => $usuario])
    @endif
@endsection
@section('conteudo')
    @if($primeiraParte)
    <div class="center">
        <h3 style="text-transform: uppercase">Listagem Sintética de Funcionários</h3>
    </div>
    <br>
    @endif

    @foreach($dados['rows'] as $linha)
        @if($loop->first || $linha['primeiro_do_grupo'])
            @if($linha['primeiro_do_grupo'])
                <h4>{{ $linha['centro'] }}</h4>
            @endif
            <table class="dados">
                <thead>
                <tr class="bg-default f12">
                    <th style="width: 9%;">Código</th>
                    <th style="width: 30%;">Nome</th>
                    <th style="width: 22%;">Cargo</th>
                    <th style="width: 13%;">Salário</th>
                    <th style="width: 13%;">Tipo Admissão</th>
                    <th style="width: 13%;">Data da Admissão</th>
                </tr>
                </thead>
                <tbody>
        @endif
                <tr>
                    <td class="text-center">{{ $linha['codigo'] }}</td>
                    <td>{{ $linha['nome'] }}</td>
                    <td>{{ $linha['cargo'] }}</td>
                    <td class="text-center">R$ {{ $linha['salario'] }}</td>
                    <td class="text-center">{{ $linha['tipo_admissao'] }}</td>
                    <td class="text-center">{{ $linha['data_admissao'] }}</td>
                </tr>
        @if($linha['ultimo_do_grupo'])
                <tr>
                    <td colspan="6" style="text-align: right;">
                        <strong>Total de Funcionários: </strong>{{ $linha['total_do_grupo'] }}
                    </td>
                </tr>
        @endif
        @if($loop->last || $linha['ultimo_do_grupo'])
                </tbody>
            </table>
        @endif
    @endforeach

    @if($ultimaParte)
    <div>
        <table class="dados" style="margin-top: 15px;">
            <tr>
                <td class="text-center"><strong>TOTAL DE FUNCIONÁRIOS: {{ $dados['total_geral'] ?? 0 }}</strong></td>
            </tr>
        </table>
    </div>
    @endif
    @include('layouts.rodapePdfJob', ['usuario' => $usuario])
@endsection
@push('style')
    <style type="text/css">
        table.dados, table.dados th, table.dados td {
            border: 1px solid black;
            border-collapse: collapse;
            font-size: 8.5pt;
            padding: 5px;
        }

        table.dados {
            table-layout: fixed;
        }

        table.dados td {
            word-wrap: break-word;
        }

        table.dados thead {
            display: table-header-group;
        }

        table.dados tr {
            page-break-inside: avoid;
        }

        h4 {
            margin-top: 25px;
            page-break-after: avoid;
        }

        .dados {
            width: 100%;
        }

        .text-center {
            text-align: center;
        }

        .center {
            text-align: center;
        }

        .f12 {
            font-size: 12pt;
        }
    </style>
@endpush
