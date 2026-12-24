@extends('layouts.mail.layout')
@section('titulo', 'Bem vindo(a) ao MyBPIN')
@section('conteudo')
    <table border="0" cellpadding="0" width="100%" style="width: 100%;">
        <tr>
            <td style="text-align: justify; padding: 30px;">
                @php
                    $rg = trim((string) ($dados['colaborador']->rg ?? ''));
                    $orgaoExpedidor = trim((string) ($dados['colaborador']->orgao_expeditor ?? ''));
                    $dataRealizacao = $dados['data_realizacao'] ?? null;
                @endphp
                Encaminhamos o(a) <strong>{{$dados['colaborador']->nome}}</strong>,
                inscrito(a) no CPF sob o nº <strong>{{$dados['colaborador']->cpf}}</strong>,
                @if($rg !== '')
                    portador(a) do RG nº <strong>{{$rg}}</strong>,
                    @if($orgaoExpedidor !== '')
                        órgão expedidor <strong>{{$orgaoExpedidor}}</strong>,
                    @endif
                @endif
                para a realização do exame médico admissional (PCMSO: {{$dados['tipo_pcmso']}})
                @if(!empty($dataRealizacao))
                    no dia <strong>{{$dataRealizacao}}</strong>.
                @else
                    no primeiro dia útil após o recebimento deste e-mail (considerar de segunda a sexta-feira).
                @endif
                <br><br>
                Local do exame: <strong>{{$dados['clinica']->nome}}</strong><br>
                Endereço: {{$dados['clinica']->dados['endereco']['endereco_completo']}}<br>
                Contato: <strong>{{$dados['clinica']->dados['telefone']}}</strong>
                <br><br>
                Atenciosamente,
                Equipe RH
                <br><br>

            </td>
        </tr>
    </table>
@endsection
