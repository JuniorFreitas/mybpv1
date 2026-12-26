<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Curriculo - {{ ucwords($recrutamento->nome) }}</title>
    <style>
        @include('pdf.partials.documento_formal_styles')
        .secao-cv {
            font-size: 10.5pt;
            font-weight: bold;
            margin: 8pt 0 4pt;
            padding: 0 0 2pt;
            border-bottom: 0.6pt solid #000;
        }
        .linha-cv {
            font-size: 10pt;
            line-height: 1.35;
            text-align: left;
            margin: 0 0 5pt;
        }
        .bloco-cv {
            page-break-inside: avoid;
            margin: 0 0 4pt;
        }
        .sep-cv {
            border: none;
            border-top: 0.5pt dashed #CCCCCC;
            margin: 6pt 0;
        }
    </style>
</head>
<body>
@php
    $dados_empresa = is_array($dados['dados_empresa'] ?? null) ? $dados['dados_empresa'] : [];
    $formacaoTipo = $recrutamento->Formacao?->tipo ?? '';
    $vagaNome = $recrutamento->VagaAberta?->Vaga?->nome;
@endphp
<div class="folha">
    @include('pdf.partials.documento_formal_cabecalho', ['dados_empresa' => $dados_empresa])

    <div class="secao-cv">Dados Pessoais</div>
    <p class="linha-cv">Nome: <strong>{{ ucwords($recrutamento->nome) }}</strong><br>
        Sexo: <strong>{{ ucwords($recrutamento->sexo) }}</strong> | Estado Civil: <strong>{{ ucwords($recrutamento->estado_civil ?? 'Não informado') }}</strong> |
        Nascimento: <strong>{{ $recrutamento->nascimento }}</strong> | CPF: <strong>{{ $recrutamento->cpf }}</strong> |
        CNH: <strong>{{ $recrutamento->cnh }}</strong> | PCD: <strong>{{ $recrutamento->pcd ? 'Sim' : 'Não' }}</strong>
        <br> Disponibilidade para viajar: <strong>{{ $recrutamento->viajar ? 'Sim' : 'Não' }}</strong>
    </p>

    <div class="secao-cv">Endereço</div>
    <p class="linha-cv">{{ $recrutamento->endereco_completo }}</p>

    <div class="secao-cv">Contatos</div>
    @foreach($recrutamento->Telefones as $telefone)
        <p class="linha-cv"><strong>{{ $telefone->numero }} ({{ $telefone->tipoText }})</strong></p>
    @endforeach
    <p class="linha-cv">E-mail: <strong>{{ $recrutamento->email }}</strong></p>

    <div class="secao-cv">Formação</div>
    <p class="linha-cv">Formação: <strong>{{ $formacaoTipo }}</strong><br>
        Curso: <strong>{{ $recrutamento->formacao_curso }} ( {{ $recrutamento->formacao_status }} )</strong><br>
        Instituição: <strong>{{ $recrutamento->formacao_instituicao }}</strong></p>

    @if($recrutamento->Experiencias->count() > 0)
        <div class="secao-cv">Experiências</div>
        @foreach($recrutamento->Experiencias as $item)
            <div class="bloco-cv">
                <p class="linha-cv">Empresa: <strong>{{ $item->empresa }}</strong><br>
                    Cargo: <strong>{{ $item->cargo }}</strong><br>
                    Nome Referência: <strong>{{ $item->referencia_nome }} - {{ $item->referencia_telefone }}</strong><br>
                    Principais Atividades: <strong>{{ $item->principais_atv }}</strong><br>
                    Período: <strong>{{ $item->data_inicio }}</strong> à <strong>{{ $item->data_fim }}</strong></p>
                <hr class="sep-cv">
            </div>
        @endforeach
    @endif

    @if($recrutamento->Qualificacoes->count() > 0)
        <div class="secao-cv">Qualificações</div>
        @foreach($recrutamento->Qualificacoes as $item)
            <div class="bloco-cv">
                <p class="linha-cv">Curso: <strong>{{ $item->nome }}</strong><br>
                    Instituição: <strong>{{ $item->instituicao }}</strong><br>
                    Conclusão: <strong>{{ $item->mes_conclusao }}/{{ $item->ano_conclusao }}</strong></p>
                <hr class="sep-cv">
            </div>
        @endforeach
    @endif

    <div class="bloco-cv">
        <div class="secao-cv">Vaga Pretendida</div>
        <p class="linha-cv"><strong>{{ $vagaNome }}</strong> |
            @if($recrutamento->municipio_id)
                {{ $recrutamento->Cidade?->nome }} - {{ $recrutamento->Cidade?->uf }}
            @else
                UF:<strong>{{ $recrutamento->uf_vaga }}</strong>
            @endif
        </p>
    </div>
</div>
</body>
</html>
