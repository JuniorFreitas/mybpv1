<?php

namespace App\Http\Requests\Recrutamento;

use App\Domain\Whatsapp\Enums\TipoMensagemWhatsapp;
use App\Domain\Whatsapp\Services\WhatsappNotificationGateService;
use App\Models\Curriculo;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateRecrutamentoRequest extends FormRequest
{
    private const FLAGS_BOOLEANAS = [
        'contato_realizado',
        'interesse',
        'tem_provas',
        'envia_mail_provas',
        'envia_mail_proxima_etapa',
        'envia_mail_desclassificacao',
        'envia_whatsapp',
    ];

    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $normalizado = [];

        foreach (self::FLAGS_BOOLEANAS as $campo) {
            if ($this->exists($campo)) {
                $normalizado[$campo] = $this->normalizarFlag($this->input($campo));
            }
        }

        if ($this->exists('data_entrevista') && $this->input('data_entrevista') === '') {
            $normalizado['data_entrevista'] = null;
        }

        if ($normalizado !== []) {
            $this->merge($normalizado);
        }
    }

    public function rules(): array
    {
        $selecionado = $this->input('selecionado');
        $rejeitado = $selecionado === 'nao';
        $emProcesso = in_array($selecionado, ['sim', 'standby'], true);
        $selecionadoSim = $selecionado === 'sim';
        $contatoRealizado = $this->flagVerdadeira($this->input('contato_realizado'));
        $temInteresse = $this->flagVerdadeira($this->input('interesse'));
        $temProvas = $this->flagVerdadeira($this->input('tem_provas'));

        return [
            'curriculos' => ['required', 'array'],
            'curriculos.id' => ['required', 'integer', 'min:1', $this->regraCurriculoDaRota()],
            'curriculos.nome' => ['required', 'string', 'min:3', 'max:255'],
            'curriculos.cpf' => ['required', 'string', 'max:20'],
            'curriculos.email' => ['required', 'email', 'max:255'],
            'curriculos.nascimento' => ['required', 'date_format:d/m/Y'],
            'curriculos.cep' => ['required', 'string', 'max:20'],
            'curriculos.logradouro' => ['required', 'string', 'min:3', 'max:255'],
            'curriculos.bairro' => ['required', 'string', 'min:3', 'max:255'],
            'curriculos.municipio' => ['required', 'string', 'min:3', 'max:255'],
            'curriculos.uf' => ['required', 'string', 'size:2'],
            'curriculos.telefones' => ['required', 'array', 'min:1', 'tel_principal_mark'],
            'curriculos.telefones.*.numero' => ['required', 'string', 'max:30'],
            'selecionado' => ['required', 'in:sim,nao,standby'],
            'envia_mail_desclassificacao' => Rule::when($rejeitado, ['required', 'boolean']),
            'vagas_abertas_id' => Rule::when($emProcesso, ['required_without:vaga_id', 'nullable', 'integer', 'min:1']),
            'vaga_id' => Rule::when($emProcesso, ['required_without:vagas_abertas_id', 'nullable', 'integer', 'min:1']),
            'contato_realizado' => Rule::when($emProcesso, ['required', 'boolean']),
            'envia_mail_proxima_etapa' => Rule::when($selecionadoSim, ['required', 'boolean']),
            'envia_mail_provas' => Rule::when($selecionadoSim && $temProvas, ['required', 'boolean']),
            'envia_whatsapp' => Rule::when($this->exigeWhatsapp(), ['required', 'boolean']),
            'interesse' => Rule::when($emProcesso && $contatoRealizado, ['required', 'boolean']),
            'local_entrevista' => Rule::when($emProcesso && $contatoRealizado && $temInteresse, ['required', 'string', 'min:1', 'max:255']),
            // A data continua opcional no modal; quando vier, precisa estar em dia/mês/ano.
            'data_entrevista' => Rule::when($temInteresse, ['nullable', 'date_format:d/m/Y à\s H:i']),
            'tem_provas' => ['sometimes', 'nullable', 'boolean'],
            'obs' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'curriculos.required' => 'Informe os dados do currículo.',
            'curriculos.id.required' => 'Informe o identificador do currículo.',
            'curriculos.nome.required' => 'Informe o nome do candidato.',
            'curriculos.nome.min' => 'Informe o nome do candidato.',
            'curriculos.cpf.required' => 'Informe o CPF do candidato.',
            'curriculos.email.required' => 'Informe o e-mail do candidato.',
            'curriculos.email.email' => 'Informe um e-mail válido.',
            'curriculos.nascimento.required' => 'Informe a data de nascimento.',
            'curriculos.nascimento.date_format' => 'Data de nascimento inválida. Use dia/mês/ano.',
            'curriculos.cep.required' => 'Informe o CEP.',
            'curriculos.logradouro.required' => 'Informe o endereço.',
            'curriculos.bairro.required' => 'Informe o bairro.',
            'curriculos.municipio.required' => 'Informe o município.',
            'curriculos.uf.required' => 'Selecione a UF.',
            'curriculos.telefones.required' => 'Informe pelo menos um telefone.',
            'curriculos.telefones.min' => 'Informe pelo menos um telefone.',
            'curriculos.telefones.*.numero.required' => 'Informe o número do telefone.',
            'selecionado.required' => 'Selecione se o candidato foi selecionado.',
            'selecionado.in' => 'Selecione se o candidato foi selecionado.',
            'envia_mail_desclassificacao.required' => 'Informe se envia e-mail de desclassificação.',
            'vagas_abertas_id.required_without' => 'Selecione uma vaga.',
            'vaga_id.required_without' => 'Selecione uma vaga.',
            'contato_realizado.required' => 'Informe se o contato foi realizado.',
            'envia_mail_proxima_etapa.required' => 'Informe se envia e-mail de avanço de etapa.',
            'envia_mail_provas.required' => 'Informe se envia e-mail com links de provas.',
            'envia_whatsapp.required' => 'Informe se envia notificação por WhatsApp.',
            'interesse.required' => 'Informe se o candidato tem interesse.',
            'local_entrevista.required' => 'Informe o local da entrevista.',
            'data_entrevista.date_format' => 'Data da entrevista inválida. Use dia/mês/ano e hora, por exemplo 21/12/2026 às 17:00. Atualize a página e informe novamente.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'msg' => $validator->errors()->first(),
            'erros' => $validator->errors(),
        ], 400));
    }

    private function regraCurriculoDaRota(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $rota = $this->route('curriculo') ?? $this->route('recrutamento');
            $idRota = $rota instanceof Curriculo ? (int) $rota->getKey() : (int) $rota;

            if ($idRota > 0 && (int) $value !== $idRota) {
                $fail('O currículo informado não corresponde ao cadastro em edição.');
            }
        };
    }

    private function exigeWhatsapp(): bool
    {
        if (! $this->flagVerdadeira($this->input('contato_realizado'))) {
            return false;
        }

        if (! $this->telefonePrincipalEhWhatsapp()) {
            return false;
        }

        $usuario = auth()->user();
        if (! $usuario) {
            return false;
        }

        $gate = app(WhatsappNotificationGateService::class);
        $empresaId = (int) $usuario->empresa_id;

        return $gate->podeEnviar(TipoMensagemWhatsapp::RecrutamentoSelecao, $empresaId, null, false)
            || $gate->podeEnviar(TipoMensagemWhatsapp::RecrutamentoProvas, $empresaId, null, false);
    }

    private function telefonePrincipalEhWhatsapp(): bool
    {
        foreach ((array) $this->input('curriculos.telefones', []) as $telefone) {
            if (! is_array($telefone)) {
                continue;
            }

            $principal = $telefone['principal'] ?? false;
            if ($principal === true || $principal === 1 || $principal === '1' || $principal === 'true') {
                return ($telefone['tipo'] ?? '') === 'whatsapp';
            }
        }

        return false;
    }

    private function normalizarFlag(mixed $valor): mixed
    {
        if ($valor === '' || $valor === null) {
            return null;
        }

        if ($this->flagVerdadeira($valor)) {
            return true;
        }

        if (in_array($valor, [false, 0, '0', 'false', 'nao'], true)) {
            return false;
        }

        return $valor;
    }

    private function flagVerdadeira(mixed $valor): bool
    {
        return in_array($valor, [true, 1, '1', 'true', 'sim'], true);
    }
}
