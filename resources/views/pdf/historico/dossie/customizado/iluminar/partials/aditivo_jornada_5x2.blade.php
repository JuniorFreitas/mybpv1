{{--
  Corpo compartilhado do Aditivo de Jornada 5x2 (Iluminar).
  Variáveis esperadas: $dados, $cliente, $horarios (array).
--}}
@php
    $dados_empresa = is_array($dados['dados_empresa'] ?? null) ? $dados['dados_empresa'] : [];
    $colaborador = $dados['dados_colaborador'] ?? null;
    $admissao = $colaborador->Admissao ?? null;

    $razaoSocial = $dados_empresa['razao_social'] ?? 'NÃO INFORMADO';
    $cnpj = $dados_empresa['cnpj'] ?? 'NÃO INFORMADO';
    $endereco = $dados_empresa['endereco_completo'] ?? 'NÃO INFORMADO';

    $nome = $colaborador->Curriculo->nome ?? 'NÃO INFORMADO';
    $cpf = $colaborador->Curriculo->cpf ?? 'NÃO INFORMADO';
    $cargo = $admissao->cargo ?? 'NÃO INFORMADO';

    $cidade = trim((string) ($cliente->municipio ?? ''));
    if ($cidade === '') {
        $cidade = '________________';
    }
    $uf = trim((string) ($cliente->uf ?? ''));
    $localCidade = $uf !== '' ? ($cidade . ' - ' . $uf) : $cidade;

    $entrada1 = $horarios['etapa1']['entrada'];
    $saida1 = $horarios['etapa1']['saida'];
    $intervaloInicio = $horarios['etapa1']['intervalo_inicio'];
    $intervaloFim = $horarios['etapa1']['intervalo_fim'];
    $totalDiario1 = $horarios['etapa1']['total_diario'];
    $faixa1 = $horarios['etapa1']['faixa'];

    $entrada2 = $horarios['etapa2']['entrada'];
    $saida2 = $horarios['etapa2']['saida'];
@endphp

<div class="folha">
    @include('pdf.partials.documento_formal_cabecalho', ['dados_empresa' => $dados_empresa])

    <p class="titulo">ADITIVO AO CONTRATO INDIVIDUAL DE TRABALHO</p>
    <p class="titulo-sub">ALTERAÇÃO DA JORNADA DE TRABALHO – REGIME 5X2</p>

    <p class="paragrafo paragrafo--sem-recuo">
        Pelo presente instrumento particular, de um lado:
    </p>

    <p class="paragrafo paragrafo--sem-recuo">
        <strong>EMPREGADORA:</strong> {{ $razaoSocial }}, inscrita no CNPJ sob nº {{ $cnpj }},
        com sede em {{ $endereco }}.
    </p>

    <p class="paragrafo paragrafo--sem-recuo">
        E, de outro lado:
    </p>

    <p class="paragrafo paragrafo--sem-recuo">
        <strong>EMPREGADO(A):</strong> {{ $nome }}, inscrito(a) no CPF sob nº {{ $cpf }},
        ocupante do cargo de {{ $cargo }}.
    </p>

    <p class="paragrafo">
        As partes resolvem celebrar o presente ADITIVO AO CONTRATO INDIVIDUAL DE TRABALHO, mediante as seguintes condições:
    </p>

    <p class="secao">CLÁUSULA PRIMEIRA – DA ALTERAÇÃO DA JORNADA DE TRABALHO</p>
    <p class="paragrafo">
        A partir de 16 de dezembro de 2026, a jornada de trabalho do(a) empregado(a) passará a ser cumprida no regime 5x2,
        ou seja, 5 (cinco) dias de trabalho e 2 (dois) dias de descanso, de segunda-feira a sexta-feira, observando a redução
        gradual da carga horária semanal estabelecida pela legislação vigente.
    </p>

    <p class="secao">CLÁUSULA SEGUNDA – DA DISTRIBUIÇÃO DOS HORÁRIOS</p>
    <p class="paragrafo">
        Na primeira etapa de adequação, compreendida entre 16 de dezembro de 2026 e 15 de dezembro de 2027, a jornada será
        de 42 (quarenta e duas) horas semanais, distribuídas da seguinte forma:
    </p>

    <table class="tabela-horarios" cellpadding="0" cellspacing="0">
        <thead>
        <tr>
            <th style="width: 34%;">Dia da semana</th>
            <th style="width: 40%;">Horário de trabalho</th>
            <th style="width: 26%;">Total diário</th>
        </tr>
        </thead>
        <tbody>
        @foreach (['Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira'] as $dia)
            <tr>
                <td>{{ $dia }}</td>
                <td>{{ $faixa1 }}</td>
                <td>{{ $totalDiario1 }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="2"><strong>TOTAL SEMANAL</strong></td>
            <td><strong>42 horas</strong></td>
        </tr>
        </tbody>
    </table>

    <p class="paragrafo">
        O intervalo intrajornada para repouso e alimentação será de 1 (uma) hora diária, das {{ $intervaloInicio }} às {{ $intervaloFim }},
        não sendo computado na jornada efetivamente trabalhada.
    </p>

    <p class="paragrafo paragrafo--sem-recuo">
        Dessa forma, o horário diário será:
    </p>
    <ul class="lista-horarios">
        <li>Entrada: {{ $entrada1 }};</li>
        <li>Saída para intervalo: {{ $intervaloInicio }};</li>
        <li>Retorno do intervalo: {{ $intervaloFim }};</li>
        <li>Saída: {{ $saida1 }}.</li>
    </ul>

    <p class="paragrafo">
        A distribuição da jornada diária observará as disposições legais, coletivas e judiciais aplicáveis ao período de transição.
    </p>

    <p class="secao">CLÁUSULA TERCEIRA – DOS DIAS DE DESCANSO</p>
    <p class="paragrafo">
        Ficam estabelecidos como dias regulares de descanso semanal o sábado e o domingo, sem prejuízo dos feriados e demais
        descansos assegurados pela legislação trabalhista.
    </p>

    <p class="secao">CLÁUSULA QUARTA – DA REMUNERAÇÃO</p>
    <p class="paragrafo">
        A redução da jornada de trabalho ocorrerá sem redução salarial, ficando expressamente garantida a manutenção do salário
        nominal contratual do(a) empregado(a), bem como dos demais direitos e benefícios já concedidos.
    </p>

    <p class="secao">CLÁUSULA QUINTA – DA ADEQUAÇÃO À LEGISLAÇÃO TRABALHISTA</p>
    <p class="paragrafo">
        A presente alteração tem como fundamento a Emenda Constitucional nº 141/2026, o Decreto nº 13.173/2026 e a Portaria MTE
        nº 2.041/2026, observadas suas disposições e demais normas trabalhistas aplicáveis.
    </p>
    <p class="paragrafo">
        A jornada será ajustada progressivamente, conforme os limites estabelecidos para cada etapa de implementação da redução
        da duração normal do trabalho.
    </p>

    <p class="secao">CLÁUSULA SEXTA – DA RATIFICAÇÃO DAS DEMAIS CLÁUSULAS</p>
    <p class="paragrafo">
        Permanecem inalteradas e ratificadas todas as demais cláusulas e condições do contrato individual de trabalho original
        que não conflitarem com o presente aditivo.
    </p>

    <p class="secao">CLÁUSULA SÉTIMA – DA VIGÊNCIA E DA REDUÇÃO GRADUAL DA JORNADA</p>
    <p class="paragrafo">
        O presente aditivo entrará em vigor em 16 de dezembro de 2026, estabelecendo a implementação gradual da redução da jornada
        de trabalho, conforme o seguinte cronograma:
    </p>

    <p class="secao secao--sub">PRIMEIRA ETAPA – 42 HORAS SEMANAIS</p>
    <p class="paragrafo">
        De 16 de dezembro de 2026 até 15 de dezembro de 2027, a jornada será de 42 (quarenta e duas) horas semanais, distribuídas
        em 5 (cinco) dias de trabalho, com 2 (dois) dias de descanso, conforme horários estabelecidos neste instrumento.
    </p>

    <p class="secao secao--sub">SEGUNDA ETAPA – 40 HORAS SEMANAIS</p>
    <p class="paragrafo">
        A partir de 16 de dezembro de 2027, a jornada será reduzida para 40 (quarenta) horas semanais, mantido o regime 5x2, com
        jornada de 8 (oito) horas diárias, de segunda-feira a sexta-feira, nos seguintes horários:
    </p>
    <ul class="lista-horarios">
        <li>Entrada: {{ $entrada2 }};</li>
        <li>Saída para intervalo: {{ $intervaloInicio }};</li>
        <li>Retorno do intervalo: {{ $intervaloFim }};</li>
        <li>Saída: {{ $saida2 }}.</li>
    </ul>

    <p class="paragrafo">
        A implementação das etapas de redução da jornada ocorrerá sem qualquer redução do salário nominal do(a) empregado(a),
        permanecendo preservados os direitos e benefícios contratuais.
    </p>
    <p class="paragrafo">
        As adequações previstas nesta cláusula passam a integrar automaticamente as condições contratuais, respeitadas as
        disposições legais e coletivas aplicáveis.
    </p>

    <p class="paragrafo">
        E, por estarem de pleno acordo, as partes assinam o presente instrumento em duas vias de igual teor e forma.
    </p>

    @include('pdf.partials.documento_formal_fechamento', [
        'localData' => $localCidade . ', ____ de ______________ de 2026.',
        'assinantes' => [
            ['nome' => $razaoSocial . ' — CNPJ: ' . $cnpj, 'papel' => 'EMPREGADORA'],
            ['nome' => $nome . ' — CPF: ' . $cpf, 'papel' => 'EMPREGADO(A)'],
        ],
        'testemunhas' => 1,
        'novaPagina' => true,
    ])
</div>
