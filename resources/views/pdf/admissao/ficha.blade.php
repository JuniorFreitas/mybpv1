<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Ficha do empregado</title>
    <style>
        @include('pdf.partials.documento_formal_styles')
        .titulo-ficha {
            font-size: 12pt;
            font-weight: bold;
            text-align: center;
            margin: 0 0 10pt;
            text-transform: uppercase;
        }
        .table_ficha {
            border-collapse: collapse;
            width: 100%;
            margin: 0 0 8pt;
        }
        .table_ficha, .table_ficha th, .table_ficha td {
            border: 0.6pt solid #000;
            padding: 4pt 5pt;
            font-size: 8.5pt;
            vertical-align: top;
        }
        .table_ficha th {
            background-color: #f2f2f2;
            text-align: left;
        }
        .foto-ficha {
            width: 3cm;
            height: 4cm;
            text-align: center;
        }
        .foto-ficha img {
            width: 3cm;
            height: 4cm;
        }
        .foto-ficha-vazia {
            color: #666;
            font-size: 8pt;
            padding-top: 1.6cm;
        }
    </style>
</head>
<body>
@php
    $dados_empresa = is_array($dados['dados_empresa'] ?? null) ? $dados['dados_empresa'] : [];
    $colaborador = $dados['dados_colaborador'];
    $curriculo = $colaborador->Curriculo;
    $admissao = $colaborador->Admissao;
    $parecerRh = $colaborador->parecerRh;
    $parecerTecnica = $colaborador->parecerTecnica;
    $parecerRota = $colaborador->parecerRota;
    $parecerTeste = $colaborador->parecerTeste;
    $dadosAdmissao = $admissao?->DadosAdmissoes;
    $banco = $colaborador->BancoConta;
    $fotoFicha = $dados['foto_3x4'] ?? null;
    $naoInformado = 'Não informado';
@endphp
<div class="folha">
    @include('pdf.partials.documento_formal_cabecalho', ['dados_empresa' => $dados_empresa])

    <div class="titulo-ficha">Ficha do empregado</div>

    <table class="table_ficha">
        <tr>
            <th colspan="4">Dados pessoais</th>
            <th>Foto 3x4</th>
        </tr>
        <tr>
            <td style="width: 187px">
                Nome Completo:<br>
                <strong>{{ $curriculo->nome }}</strong>
            </td>
            <td>
                Data de Nascimento: <br>
                <strong>{{ $curriculo->nascimento }}
                    ({{ $curriculo->idade }} anos)</strong>
            </td>
            <td>
                Sexo: <br> <strong>{{ $curriculo->sexo ?? $naoInformado }}</strong>
            </td>
            <td>
                Estado Civil: <br>
                <strong>{{ $curriculo->estado_civil ?? $naoInformado }}</strong>
            </td>
            <td rowspan="4" class="foto-ficha">
                @if (is_string($fotoFicha) && $fotoFicha !== '')
                    <img src="{{ $fotoFicha }}" alt="Foto 3x4" width="113" height="151">
                @else
                    <div class="foto-ficha-vazia">Sem foto</div>
                @endif
            </td>
        </tr>
        <tr>
            <td>E-mail: <br><span style="text-transform: lowercase"><strong>{{ $curriculo->email }}</strong></span></td>
            <td>Contato: <br>
                <strong>{{ $dados['telefone'] ?? $naoInformado }}</strong>
            </td>
            <td>PCD: <br>
                <strong>{{ $curriculo->pcd ? 'Sim ' : 'Não' }}
                    @if ($curriculo->pcd)
                        ({{ $curriculo->cid }})
                    @endif
                </strong>
            </td>
            <td>
                Naturalidade: <br>
                <strong>{{ $curriculo->naturalidade ?? $naoInformado }}</strong>
            </td>
        </tr>
        <tr>
            <td>
                Mãe: <br>
                <strong>{{ $curriculo->filiacao_mae ?? $naoInformado }}</strong>
            </td>
            <td colspan="2">
                Pai: <br>
                <strong>{{ $curriculo->filiacao_pai ?? $naoInformado }}</strong>
            </td>
            <td>Ex Funcionário: <br>
                <strong>{{ $parecerRh?->ex_funcionario == true ? 'Sim' : 'Não' }}</strong>
            </td>
        </tr>
        <tr>
            <td colspan="4"></td>
        </tr>
        <tr>
            <th colspan="4">Endereço</th>
            <th></th>
        </tr>
        <tr>
            <td colspan="5" style="text-align: center">
                <strong>{{ $curriculo->endereco_completo ?: $naoInformado }}</strong>
            </td>
        </tr>

        @if($curriculo->Dependentes && $curriculo->Dependentes->count() > 0)
            <tr>
                <th colspan="4">Dependentes</th>
                <th></th>
            </tr>
            @foreach($curriculo->Dependentes as $dependente)
                <tr>
                    <td>
                        Tipo: <br>
                        <strong>{{ $dependente->tipo == 'outro' ? $dependente->outro_tipo : (\App\Models\UsuarioDependente::TIPOS_DEPENDENTES[$dependente->tipo] ?? $dependente->tipo) }}</strong>
                    </td>
                    <td colspan="2">
                        Nome: <br>
                        <strong>{{ $dependente->nome }}</strong>
                    </td>
                    <td>
                        CPF: <br>
                        <strong>{{ $dependente->cpf ?? $naoInformado }}</strong>
                    </td>
                    <td>
                        Data de Nascimento: <br> <strong>{{ $dependente->nascimento ?? $naoInformado }}</strong>
                    </td>
                </tr>
            @endforeach
        @endif

        <tr>
            <th colspan="4">Dados EPI</th>
            <th></th>
        </tr>
        <tr>
            <td>Calça: <br> <strong>{{ $parecerRh?->calca ?? $naoInformado }}</strong></td>
            <td>C. Meia: <br>
                <strong>{{ $parecerRh?->camisa_meia ?? $naoInformado }}</strong></td>
            <td>Bota: <br> <strong>{{ $parecerRh?->bota ?? $naoInformado }}</strong></td>
            <td>C. Proteção: <br> <strong>{{ $parecerRh?->camisa_protecao ?? $naoInformado }}</strong></td>
            <td></td>
        </tr>
        <tr>
            <th colspan="4">Outras informações</th>
            <th></th>
        </tr>
        <tr>
            <td>
                Turnos 6x2: <br>
                <strong>{{ $parecerRh?->turnos_seis_por_dois ? 'Sim' : 'Não' }}</strong>
            </td>
            <td>
                Indicado: <br>
                {{ $parecerRh?->indicacao ? 'Sim' : 'Não' }}
                @if ($parecerRh?->indicacao)
                    <br>Por: <strong>{{ $parecerRh->indicado_por }}</strong>
                @endif
            </td>
            <td>Indicado área: <br>
                <strong>{{ $parecerTecnica?->indicado_area ?? $naoInformado }}</strong>
            </td>
            <td>
                Bairro Rota: <br>
                <strong>{{ $parecerRota?->bairro_rota ?: 'Não Informado' }}</strong>
            </td>
            <td>
                Ponto Ref. Rota: <br>
                <strong>{{ $parecerRota?->ponto_referencia_rota ?: 'Não Informado' }}</strong>
            </td>
        </tr>
        <tr>
            <td>Ponto Ref. Bairro: <br>
                <strong>{{ $parecerRota?->ponto_referencia_residencia ?: 'Não Informado' }}</strong>
            </td>
            <td>
                Teste aplicado: <br>
                <strong>{{ $parecerTeste?->qual_teste ?: 'Não Informado' }}</strong>
            </td>
            <td>
                Resultado Teste Prático: <br>
                <strong>{{ $parecerTeste?->parecer_final_teste ?: 'Não Informado' }}</strong>
            </td>
            <td>
                Rigger: <br>
                <strong>{{ $parecerTecnica?->experiencia_cargas_rigger ? 'Sim' : 'Não informado' }}</strong>
            </td>
            <td>
                Plataforma Movél: <br>
                <strong>{{ $parecerTecnica?->opera_plat_movel ? 'Sim' : 'Não informado' }}</strong>
            </td>
        </tr>
        <tr>
            <td>
                Ponte Rolante: <br>
                <strong>{{ $parecerTecnica?->opera_plat_ponte ? 'Sim' : 'Não informado' }}</strong>
            </td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
        </tr>
    </table>

    <table class="table_ficha">
        <tr>
            <th colspan="6">Dados de admissão</th>
        </tr>
        <tr>
            <td>
                Centro de Custo: <br>
                <strong>{{ $admissao?->CentroCusto?->label ?? 'Não Informado' }}</strong>
            </td>
            <td>
                Área: <br>
                <strong>{{ $admissao?->AreaEtiqueta?->label ?? 'Não Informado' }}</strong>
            </td>
            <td>
                Função: <br> <strong>{{ $admissao?->funcao ?? $naoInformado }}</strong>
            </td>
            <td>
                Cargo: <br> <strong>{{ $admissao?->cargo ?? $naoInformado }}</strong>
            </td>
            <td>
                Salário R$: <br>
                <strong>{{ $admissao?->salario ?? $naoInformado }}</strong>
            </td>
            <td>
                Documento: <br>
                <strong>{{ $admissao?->documento ?? $naoInformado }}</strong>
            </td>
        </tr>
        <tr>
            <td>
                Documento Portaria: <br>
                <strong>{{ $admissao?->documento_portaria ?? $naoInformado }}</strong>
            </td>
            <td>
                Tipo de admissão: <br>
                <strong>{{ $admissao?->tipo_admissao ?? $naoInformado }}</strong>
            </td>
            <td>Treinamento: <br>
                <strong>{{ $admissao?->treinamento ?? $naoInformado }}</strong></td>
            <td>Tipo de Treinamento: <br>
                <strong>{{ $admissao?->tipo_treinamento ?? $naoInformado }}</strong>
            </td>
            <td>Data Treinamento: <br>
                <strong>{{ $admissao?->data_treinamento ?? $naoInformado }}</strong>
            </td>
            <td>Número Crachá: <br>
                <strong>{{ $admissao?->numero_cracha ?? $naoInformado }}</strong></td>
        </tr>
        <tr>
            <td>Data do ASO: <br>
                <strong>{{ $colaborador->UltimoAso?->data_realizacao ?? $naoInformado }}</strong>
            </td>
            <td>Data da Admissão: <br>
                <strong>{{ $admissao?->data_admissao ?? 'Não Informado' }}</strong></td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
        </tr>
        <tr>
            <th colspan="6">Documentos</th>
        </tr>
        <tr>
            <td>CPF: <br> <strong>{{ $curriculo->cpf ?? $naoInformado }}</strong></td>
            <td>RG: <br> <strong>{{ $curriculo->rg ?? $naoInformado }}</strong></td>
            <td>Orgão Emissor: <br>
                <strong>{{ $curriculo->orgao_expeditor ?? $naoInformado }}</strong>
            </td>
            <td>
                PIS: <br> <strong>{{ $admissao?->pis ?? $naoInformado }}</strong>
            </td>
            <td>
                CTPS: <br>
                <strong>{{ $dadosAdmissao?->ctps_numero ?? 'Não Informado' }}</strong>
            </td>
            <td>
                CTPS Série: <br>
                <strong>{{ $dadosAdmissao?->ctps_serie ?? 'Não Informado' }}</strong>
            </td>
        </tr>
        <tr>
            <td>
                CTPS UF: <br>
                <strong>{{ $dadosAdmissao?->ctps_uf ?? 'Não Informado' }}</strong>
            </td>
            <td>
                Título de Eleitor: <br>
                <strong>{{ $dadosAdmissao?->titulo_eleitor_numero ?? 'Não Informado' }}</strong>
            </td>
            <td>
                Título Sessão: <br>
                <strong>{{ $dadosAdmissao?->titulo_eleitor_sessao ?? 'Não Informado' }}</strong>
            </td>
            <td>
                Título Zona: <br>
                <strong>{{ $dadosAdmissao?->titulo_eleitor_zona ?? 'Não Informado' }}</strong>
            </td>
            <td> Cert. Reservista Nº: <br>
                <strong>{{ $dadosAdmissao?->cert_reservista_num ?? 'Não Informado' }}</strong>
            </td>
            <td>
                Cert. Reservista Cat: <br>
                <strong>{{ $dadosAdmissao?->cert_reservista_categoria ?? 'Não Informado' }}</strong>
            </td>
        </tr>
        <tr>
            <td>
                CNH: <br>
                <strong>{{ $parecerRh?->cnh ? $parecerRh->cnh_tipo : 'Não possui' }}</strong>
            </td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
        </tr>
        <tr>
            <th colspan="6">Dados bancários</th>
        </tr>
        <tr>
            <td colspan="2">
                Chave PIX: <br>
                @if($banco && $banco->pix)
                    <strong>{{ $banco->chavepix ?? 'Não Informado' }} -
                        ({{ $banco->tipochavepix ?? 'Não Informado' }})</strong>
                @else
                    <strong>Não possui chave cadastrada</strong>
                @endif
            </td>
            <td colspan="2">
                Banco: <br>
                <strong>{{ $banco?->banco ?? 'Não Informado' }}</strong>
            </td>
            <td>
                Agência: <br>
                <strong>{{ $banco?->agencia ?? 'Não Informado' }}</strong>
            </td>
            <td>
                Conta: <br>
                <strong>{{ $banco?->conta ?? 'Não Informado' }}</strong>
            </td>
        </tr>
    </table>

    @include('pdf.partials.documento_formal_fechamento', [
        'assinantes' => [
            ['nome' => $curriculo->nome, 'subtitulo' => 'COLABORADOR(A)'],
        ],
        'testemunhas' => 0,
        'novaPagina' => false,
    ])
</div>
</body>
</html>
