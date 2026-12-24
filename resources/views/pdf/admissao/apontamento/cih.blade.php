@extends('layouts.pdf')
@section('title','RELATÓRIO CIH PERÍODO')
@section('empresa')
    @include('layouts.cabecalioEmpresaJob')
@endsection
@section('conteudo')
    <h5 class="text-center text-uppercase" style="margin-top: 30px">
        {{$usuario['razao_social']}} <br> REGISTRO DE JUSTIFICATIVA DE PONTO
        @if($dados['filtro_periodo'])
            - PERÍODO {{(new \MasterTag\DataHora($dados['data_inicio']))->dataCompleta()}}
            à {{(new \MasterTag\DataHora($dados['data_fim']))->dataCompleta()}} <br>
        @endif
    </h5>

    <table class="dados tabela-cih" border="0" style="margin-top: 20px">
        <thead>
            <tr class="bg-default">
                <th class="text-center" style="width: 3%;">N</th>
                <th class="text-center" style="width: 9%;">Colaborador</th>
                <th class="text-center" style="width: 10%;">Cargo</th>
                <th class="text-center" style="width: 9%;">{{ $dados['modelo_cih_config'] == "area" ? "Área" : "Centro de Custo" }}</th>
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
        <?php $cont = 1; ?>
        @foreach($dados['rows'] as $cih)
            <tr>
                <td class="text-center">{{ $cont }}</td>
                <td class="text-center">{{ $cih['colaborador'] }}</td>
                <td class="text-center">{{ $cih['cargo'] }}</td>
                <td class="text-center">{{ $dados['modelo_cih_config'] === "area" ? $cih['area'] : $cih['centro_de_custo'] }}</td>
                <td class="text-center">{{$cih['data_ocorrencia']}}</td>
                <td class="text-center" style="text-transform: uppercase">{{ $cih['tag'] }}</td>
                <td class="text-center" style="text-transform: uppercase">{{ $cih['responsavel_lancamento'] }}</td>
                <td class="text-center" style="text-transform: uppercase">{{ $cih['acao'] }}</td>
                <td class="text-center" style="text-transform: uppercase">
                    {{ $cih['status'] }}<br>
                    {{ $cih['data_aprovacao'] }}
                </td>
                <td class="text-center" style="text-transform: uppercase">{{ $cih['responsavel_aprovacao'] }}</td>
                <td class="text-center" style="text-transform: uppercase">
                    {{ $cih['resposta_rh'] }}<br>
                    {{ $cih['data_aprovacao_rh'] }}
                </td>
                <td class="text-center" style="text-transform: uppercase">{{ $cih['rh_aprovacao'] }}</td>
            </tr>
            <?php $cont++; ?>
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
