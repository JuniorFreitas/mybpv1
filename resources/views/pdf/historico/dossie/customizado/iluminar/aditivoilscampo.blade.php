<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Aditivo ao Contrato Individual de Trabalho – ILs Campo</title>
    <style>
        @include('pdf.partials.documento_formal_styles')
        @page {
            size: A4 portrait;
            margin: 5mm 10mm 14mm 10mm;
        }
        html, body { font-size: 9.5pt; }
        .titulo { font-size: 11pt; margin: 0 0 2pt; line-height: 1.3; }
        .titulo-sub {
            text-align: center;
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 10pt;
            line-height: 1.3;
        }
        .paragrafo { font-size: 9.5pt; line-height: 1.35; text-indent: 8mm; margin: 0 0 6pt; }
        .paragrafo--sem-recuo { text-indent: 0; }
        .secao { font-size: 9.5pt; font-weight: bold; margin: 8pt 0 4pt; text-indent: 0; }
        .secao--sub { margin-top: 6pt; }
        .tabela-horarios {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 8pt;
            font-size: 9pt;
        }
        .tabela-horarios th,
        .tabela-horarios td {
            border: 0.6pt solid #333;
            padding: 3pt 5pt;
            line-height: 1.3;
            text-align: left;
        }
        .tabela-horarios th { font-weight: bold; background: #f3f3f3; }
        .lista-horarios {
            margin: 0 0 6pt 10mm;
            padding: 0;
            list-style: disc;
        }
        .lista-horarios li { margin: 0 0 2pt; line-height: 1.3; }
    </style>
</head>
<body>
@php
    $horarios = [
        'etapa1' => [
            'entrada' => '07h00',
            'saida' => '16h24',
            'intervalo_inicio' => '12h00',
            'intervalo_fim' => '13h00',
            'total_diario' => '8h24',
            'faixa' => '07h às 16h24',
        ],
        'etapa2' => [
            'entrada' => '07h00',
            'saida' => '16h00',
        ],
    ];
@endphp
@include('pdf.historico.dossie.customizado.iluminar.partials.aditivo_jornada_5x2', compact('dados', 'cliente', 'horarios'))
</body>
</html>
