<?php

namespace Tests\Unit\Http\Requests;

use App\Domain\Whatsapp\Services\WhatsappNotificationGateService;
use App\Http\Requests\Recrutamento\UpdateRecrutamentoRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateRecrutamentoRequestTest extends TestCase
{
    public function test_regras_aceitam_payload_de_rejeicao(): void
    {
        $validator = $this->validar($this->payloadRejeicao());

        $this->assertTrue($validator->passes(), $validator->errors()->first());
    }

    public function test_regras_aceitam_payload_de_selecao_com_booleanos(): void
    {
        $validator = $this->validar($this->payloadSelecao());

        $this->assertTrue($validator->passes(), $validator->errors()->first());
    }

    public function test_regras_rejeitam_sem_curriculo(): void
    {
        $validator = $this->validar([]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('curriculos', $validator->errors()->toArray());
    }

    public function test_regras_rejeitam_sem_nome(): void
    {
        $payload = $this->payloadRejeicao();
        unset($payload['curriculos']['nome']);

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('curriculos.nome', $validator->errors()->toArray());
    }

    public function test_regras_rejeitam_sem_email(): void
    {
        $payload = $this->payloadRejeicao();
        $payload['curriculos']['email'] = '';

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertSame('Informe o e-mail do candidato.', $validator->errors()->first('curriculos.email'));
    }

    public function test_regras_rejeitam_selecao_sem_contato(): void
    {
        $payload = $this->payloadSelecao();
        $payload['contato_realizado'] = '';

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertSame('Informe se o contato foi realizado.', $validator->errors()->first('contato_realizado'));
    }

    public function test_regras_rejeitam_interesse_sem_local(): void
    {
        $payload = $this->payloadSelecao();
        $payload['interesse'] = true;
        $payload['local_entrevista'] = '';

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertSame('Informe o local da entrevista.', $validator->errors()->first('local_entrevista'));
    }

    public function test_regras_aceitam_standby_com_vaga_e_contato(): void
    {
        $payload = $this->payloadSelecao();
        $payload['selecionado'] = 'standby';
        unset($payload['envia_mail_proxima_etapa']);

        $validator = $this->validar($payload);

        $this->assertTrue($validator->passes(), $validator->errors()->first());
    }

    public function test_regras_rejeitam_standby_sem_vaga(): void
    {
        $payload = $this->payloadSelecao();
        $payload['selecionado'] = 'standby';
        unset($payload['vagas_abertas_id'], $payload['vaga_id'], $payload['envia_mail_proxima_etapa']);

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertSame('Selecione uma vaga.', $validator->errors()->first('vagas_abertas_id'));
    }

    public function test_regras_rejeitam_selecao_sem_email_avanco(): void
    {
        $payload = $this->payloadSelecao();
        $payload['envia_mail_proxima_etapa'] = '';

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertSame('Informe se envia e-mail de avanço de etapa.', $validator->errors()->first('envia_mail_proxima_etapa'));
    }

    public function test_regras_rejeitam_provas_quando_vaga_tem_simulado(): void
    {
        $payload = $this->payloadSelecao();
        $payload['tem_provas'] = true;
        $payload['envia_mail_provas'] = '';

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertSame('Informe se envia e-mail com links de provas.', $validator->errors()->first('envia_mail_provas'));
    }

    public function test_regras_rejeitam_endereco_incompleto(): void
    {
        $payload = $this->payloadRejeicao();
        $payload['curriculos']['cep'] = '';

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertSame('Informe o CEP.', $validator->errors()->first('curriculos.cep'));
    }

    public function test_regras_rejeitam_telefone_sem_principal(): void
    {
        $payload = $this->payloadRejeicao();
        $payload['curriculos']['telefones'][0]['principal'] = false;

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('curriculos.telefones', $validator->errors()->toArray());
    }

    public function test_regras_rejeitam_curriculo_diferente_da_rota(): void
    {
        $payload = $this->payloadRejeicao();
        $request = $this->requestComRota($payload, 99);
        $validator = Validator::make($request->all(), $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'O currículo informado não corresponde ao cadastro em edição.',
            $validator->errors()->first('curriculos.id')
        );
    }

    public function test_regras_exigem_whatsapp_quando_campo_aparece(): void
    {
        $this->autenticarComGateWhatsapp(true);

        $payload = $this->payloadSelecao();
        $payload['curriculos']['telefones'][0]['tipo'] = 'whatsapp';
        $payload['envia_whatsapp'] = '';

        $validator = $this->validar($payload);

        $this->assertTrue($validator->fails());
        $this->assertSame('Informe se envia notificação por WhatsApp.', $validator->errors()->first('envia_whatsapp'));
    }

    public function test_regras_nao_exigem_whatsapp_sem_telefone_whatsapp(): void
    {
        $this->autenticarComGateWhatsapp(true);

        $validator = $this->validar($this->payloadSelecao());

        $this->assertTrue($validator->passes(), $validator->errors()->first());
    }

    public function test_failed_validation_resposta_json(): void
    {
        $request = UpdateRecrutamentoRequest::create('/', 'PUT', []);
        $validator = Validator::make([], $request->rules(), $request->messages());

        try {
            $method = new \ReflectionMethod(UpdateRecrutamentoRequest::class, 'failedValidation');
            $method->invoke($request, $validator);
            $this->fail('A validação deveria interromper a requisição.');
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            $response = $e->getResponse();
            $this->assertSame(400, $response->getStatusCode());
            $payload = $response->getData(true);
            $this->assertSame('Informe os dados do currículo.', $payload['msg']);
            $this->assertArrayHasKey('curriculos', $payload['erros']);
        }
    }

    private function validar(array $payload): \Illuminate\Validation\Validator
    {
        $request = $this->requestComRota($payload, (int) ($payload['curriculos']['id'] ?? 0));

        return Validator::make($request->all(), $request->rules(), $request->messages());
    }

    private function requestComRota(array $payload, int $idRota): UpdateRecrutamentoRequest
    {
        $request = UpdateRecrutamentoRequest::create('/', 'PUT', $payload);
        $prepare = new \ReflectionMethod(UpdateRecrutamentoRequest::class, 'prepareForValidation');
        $prepare->invoke($request);
        $request->setRouteResolver(static function () use ($idRota) {
            return new class($idRota)
            {
                public function __construct(private int $idRota)
                {
                }

                public function parameter(string $name, mixed $default = null): mixed
                {
                    return $name === 'curriculo' ? $this->idRota : $default;
                }
            };
        });

        return $request;
    }

    private function autenticarComGateWhatsapp(bool $permite): void
    {
        $usuario = new User();
        $usuario->empresa_id = 104;
        $this->actingAs($usuario);

        $this->mock(WhatsappNotificationGateService::class, function ($mock) use ($permite) {
            $mock->shouldReceive('podeEnviar')->andReturn($permite);
        });
    }

    private function payloadCurriculo(): array
    {
        return [
            'id' => 10,
            'nome' => 'Candidato Teste',
            'cpf' => '000.000.000-00',
            'email' => 'candidato@exemplo.test',
            'nascimento' => '10/10/1990',
            'cep' => '65000-000',
            'logradouro' => 'Rua das Flores',
            'bairro' => 'Centro',
            'municipio' => 'Sao Luis',
            'uf' => 'MA',
            'telefones' => [
                ['numero' => '98999999999', 'tipo' => 'celular', 'principal' => true],
            ],
        ];
    }

    private function payloadRejeicao(): array
    {
        return [
            'curriculos' => $this->payloadCurriculo(),
            'selecionado' => 'nao',
            'envia_mail_desclassificacao' => false,
        ];
    }

    private function payloadSelecao(): array
    {
        return [
            'curriculos' => $this->payloadCurriculo(),
            'selecionado' => 'sim',
            'vagas_abertas_id' => 20,
            'vaga_id' => 30,
            'contato_realizado' => true,
            'interesse' => false,
            'envia_mail_proxima_etapa' => true,
            'tem_provas' => false,
        ];
    }
}
