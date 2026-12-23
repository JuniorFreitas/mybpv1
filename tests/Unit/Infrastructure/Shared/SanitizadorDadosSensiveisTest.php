<?php

namespace Tests\Unit\Infrastructure\Shared;

use App\Infrastructure\Shared\Log\SanitizadorDadosSensiveis;
use PHPUnit\Framework\TestCase;

/**
 * E1-14: logs e Telegram não podem receber dados pessoais.
 */
class SanitizadorDadosSensiveisTest extends TestCase
{
    public function test_mascara_documentos_e_omite_dados_pessoais(): void
    {
        $saida = SanitizadorDadosSensiveis::sanitizar([
            'id' => 7,
            'cpf' => '123.456.789-09',
            'cpf_padrao' => '12345678909',
            'nome' => 'Maria da Silva',
            'email' => 'maria@exemplo.com',
            'nascimento' => '1990-01-01',
            'filiacao_mae' => 'Joana',
            'rg' => '1234567',
            'orgao_expeditor' => 'SSP',
            'cid' => 'F32',
            'telefone' => ['numero' => '98999990000', 'tipo' => 'whatsapp'],
            'banco' => ['agencia' => '1', 'conta' => '2'],
            'salario' => '3500.00',
            'password' => 'segredo',
        ]);

        $this->assertSame(7, $saida['id']);
        $this->assertSame('*********09', $saida['cpf']);
        $this->assertSame('*********09', $saida['cpf_padrao']);
        $this->assertSame('Maria ***', $saida['nome']);

        foreach (['email', 'nascimento', 'filiacao_mae', 'rg', 'orgao_expeditor', 'cid', 'telefone', 'banco', 'salario', 'password'] as $campo) {
            $this->assertSame(SanitizadorDadosSensiveis::OMITIDO, $saida[$campo], $campo);
        }
    }

    public function test_preserva_campos_de_processo(): void
    {
        $dados = [
            'feedback_id' => 3,
            'status' => 'ADMITIDO',
            'titulo' => 'Eletricista',
            'status_carteira_treinamento' => 'ENTREGUE',
            'contato_realizado' => true,
            'vaga_id' => 9,
            'data_admissao' => '2026-01-10',
        ];

        $this->assertSame($dados, SanitizadorDadosSensiveis::sanitizar($dados));
    }

    public function test_percorre_estruturas_aninhadas_e_camel_case(): void
    {
        $saida = SanitizadorDadosSensiveis::sanitizar([
            'curriculo' => ['cpf' => '12345678909', 'filiacaoPai' => 'José', 'vaga_pretendida' => 4],
            'itens' => [['email' => 'a@b.c', 'id' => 1]],
        ]);

        $this->assertSame('*********09', $saida['curriculo']['cpf']);
        $this->assertSame(SanitizadorDadosSensiveis::OMITIDO, $saida['curriculo']['filiacaoPai']);
        $this->assertSame(4, $saida['curriculo']['vaga_pretendida']);
        $this->assertSame(SanitizadorDadosSensiveis::OMITIDO, $saida['itens'][0]['email']);
        $this->assertSame(1, $saida['itens'][0]['id']);
    }

    public function test_valores_vazios_e_escalares_passam(): void
    {
        $this->assertSame(['email' => null, 'cpf' => ''], SanitizadorDadosSensiveis::sanitizar(['email' => null, 'cpf' => '']));
        $this->assertSame('texto', SanitizadorDadosSensiveis::sanitizar('texto'));
        $this->assertSame('', SanitizadorDadosSensiveis::mascararDocumento(null));
    }

    /** E1-16: mensagens de exceção (QueryException traz os bindings) e linhas de log em texto livre. */
    public function test_mascara_texto_livre(): void
    {
        $texto = 'SQLSTATE[23000]: (SQL: insert into curriculos (cpf, email, celular) values (12345678909, maria@exemplo.com, 5598999990000)) CPF: 123.456.789-09 id 4521';

        $saida = SanitizadorDadosSensiveis::mascararTexto($texto);

        $this->assertStringNotContainsString('12345678909', $saida);
        $this->assertStringNotContainsString('maria@exemplo.com', $saida);
        $this->assertStringNotContainsString('5598999990000', $saida);
        $this->assertStringNotContainsString('123.456.789-09', $saida);
        $this->assertStringContainsString('*********09', $saida);
        $this->assertStringContainsString('***.***.***-09', $saida);
        $this->assertStringContainsString('[email omitido]', $saida);
        $this->assertStringContainsString('id 4521', $saida, 'ids curtos continuam legíveis');
        $this->assertSame('', SanitizadorDadosSensiveis::mascararTexto(null));
    }
}
