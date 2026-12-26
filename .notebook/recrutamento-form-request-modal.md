# Recrutamento — Form Request alinhado ao modal

## Fluxo
- PUT `/g/curriculos/recrutamentos/{curriculo}` → `UpdateRecrutamentoRequest` → `RecrutamentoController::update()`
- Modal: `resources/views/g/curriculos/recrutamento/index.blade.php` + `resources/js/g/curriculos/recrutamento/app.js`

## Contrato
- Backend exige o que o modal marca com `*`: currículo, endereço, telefone principal, `selecionado` e combos condicionais.
- `standby` pede vaga e contato; e-mail de avanço/provas só em `sim`.
- WhatsApp só é obrigatório com contato, telefone principal WhatsApp e gate da empresa.
- Data da entrevista continua opcional; se vier, formato `d/m/Y às H:i`.
- O interceptor axios (`resources/js/bootstrap.js`) já mostra `msg` + lista de `erros` no 400. `tratarErroAlteracao` não dispara toast extra quando há `response`, para não cobrir essa mensagem. Sem `response`, usa `mensagemErroValidacao`/fallback genérico.
- Flags aceitam boolean JSON e `'true'`/`'false'`; o controller ainda converte com `== 'true'`.

## Testes
- `tests/Unit/Http/Requests/UpdateRecrutamentoRequestTest.php`
- `tests/Unit/Http/DataDaEntrevistaTest.php`
- `tests/js/mensagemErroValidacao.test.mjs`
