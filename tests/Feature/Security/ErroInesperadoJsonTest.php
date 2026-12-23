<?php

namespace Tests\Feature\Security;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * E2-03 — exceção não capturada em requisição JSON não devolve SQL/arquivo/linha.
 */
class ErroInesperadoJsonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);

        Route::get('/_teste/e2-03/sql', function () {
            throw new QueryException('mysql', 'select * from curriculos where cpf = ?', ['123.456.789-09'], new \PDOException('SQLSTATE[42S22]: Column not found'));
        });
        Route::get('/_teste/e2-03/nao-encontrado', fn () => abort(404, 'Registro não encontrado'));
    }

    public function test_json_responde_generico_com_codigo_de_erro(): void
    {
        $resposta = $this->getJson('/_teste/e2-03/sql');

        $resposta->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['msg', 'message', 'codigo_erro']);

        $corpo = $resposta->getContent();
        $this->assertStringNotContainsString('SQLSTATE', $corpo);
        $this->assertStringNotContainsString('123.456.789-09', $corpo);
        $this->assertStringNotContainsString('curriculos', $corpo);
        $this->assertStringContainsString($resposta->json('codigo_erro'), $resposta->json('msg'));
    }

    public function test_erros_http_conhecidos_seguem_o_fluxo_do_framework(): void
    {
        $this->getJson('/_teste/e2-03/nao-encontrado')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Registro não encontrado')
            ->assertJsonMissingPath('codigo_erro');
    }

    public function test_pagina_html_nao_vira_json(): void
    {
        $resposta = $this->get('/_teste/e2-03/sql');

        $resposta->assertStatus(500);
        $this->assertStringNotContainsString('"codigo_erro"', $resposta->getContent());
        $this->assertStringNotContainsString('SQLSTATE', $resposta->getContent());
    }
}
