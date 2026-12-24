@extends('layouts.pdf')
@section('title','RELATÓRIO CIH PERÍODO')
@php
    // Relatórios grandes são renderizados em partes e mesclados: só a primeira
    // parte leva cabeçalho/título (o rodapé é desenhado na última por CihRelatorioPdfGerador)
    $primeiraParte = $dados['primeira_parte'] ?? true;
@endphp
@section('empresa')
    @if($primeiraParte)
        @include('layouts.cabecalioEmpresaJob')
    @endif
@endsection
@section('conteudo')
    @if($primeiraParte)
    <h5 class="text-center text-uppercase" style="margin-top: 30px">
        {{$usuario['razao_social']}} <br> REGISTRO DE JUSTIFICATIVA DE PONTO
        @if($dados['filtro_periodo'])
            - PERÍODO {{(new \MasterTag\DataHora($dados['data_inicio']))->dataCompleta()}}
            à {{(new \MasterTag\DataHora($dados['data_fim']))->dataCompleta()}} <br>
        @endif
    </h5>
    @endif

    @php
        $usaArea = $dados['modelo_cih_config'] === 'area';
        $cont = $dados['numero_inicial'] ?? 1;
    @endphp

    <table class="dados tabela-cih" border="0" style="margin-top: {{ $primeiraParte ? '20px' : '0' }};">
        <thead>
            <tr class="bg-default">
                <th class="text-center" style="width: 3%;">N</th>
                <th class="text-center" style="width: 9%;">Colaborador</th>
                <th class="text-center" style="width: 10%;">Cargo</th>
                <th class="text-center" style="width: 9%;">{{ $usaArea ? "Área" : "Centro de Custo" }}</th>
                <th class="text-center" style="width: 8%;">Data ocorrência</th>
                <th class="text-center" style="width: 8%;">Ocorrência</th>
                <th class="text-center" style="width: 8%;">Responsável Lançamento</th>
                <th class="text-center" style="width: 13%;">Ação</th>
                <th class="text-center" style="width: 8%;">Status Aprovação Gestor</th>
                <th class="text-center" style="width: 8%;">Responsável Aprovação Gestor</th>
                <th class="text-center" style="width: 8%;">Status Aprovação RH</th>
                <th class="text-center" style="width: 8%;">Responsável Aprovação RH</th>
            </tr>
        </thead>
        <tbody>
        @foreach($dados['rows'] as $cih)
            <tr>
                <td>{{ $cont++ }}</td>
                <td>{{ $cih['colaborador'] }}</td>
                <td>{{ $cih['cargo'] }}</td>
                <td>{{ $usaArea ? $cih['area'] : $cih['centro_de_custo'] }}</td>
                <td>{{ $cih['data_ocorrencia'] }}</td>
                <td class="up">{{ $cih['tag'] }}</td>
                <td class="up">{{ $cih['responsavel_lancamento'] }}</td>
                <td class="up">{{ $cih['acao'] }}</td>
                <td class="up">{{ $cih['status'] }}<br>{{ $cih['data_aprovacao'] }}</td>
                <td class="up">{{ $cih['responsavel_aprovacao'] }}</td>
                <td class="up">{{ $cih['resposta_rh'] }}<br>{{ $cih['data_aprovacao_rh'] }}</td>
                <td class="up">{{ $cih['rh_aprovacao'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    @include('layouts.rodapePdfJob')
@endsection

@push('style')
    <style type="text/css">
        .tabela-cih {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7.5pt;
        }

        /* layout pdf aplica padding na própria table.dados, o que separa os blocos */
        table.dados.tabela-cih {
            padding: 0;
            margin-bottom: 0;
        }

        .tabela-cih td {
            text-align: center;
        }

        .tabela-cih td.up {
            text-transform: uppercase;
        }

        .tabela-cih thead {
            display: table-header-group;
        }

        .tabela-cih tr {
            page-break-inside: avoid;
        }

        .tabela-cih th,
        .tabela-cih td {
            padding: 3px 2px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            white-space: normal;
            vertical-align: middle;
            line-height: 1.2;
        }

        .tabela-cih th {
            font-size: 7.5pt;
            font-weight: bold;
        }

        .proximaPagina {
            page-break-before: always;
        }
    </style>
@endpush
