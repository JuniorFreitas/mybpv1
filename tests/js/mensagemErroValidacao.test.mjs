import assert from 'node:assert/strict'
import test from 'node:test'
import { mensagemErroValidacao } from '../../resources/js/utils/mensagemErroValidacao.js'

test('mostra a mensagem do Form Request quando ha erros de validacao', () => {
    const error = {
        response: {
            status: 400,
            data: {
                msg: 'Informe o e-mail do candidato.',
                erros: { 'curriculos.email': ['Informe o e-mail do candidato.'] }
            }
        }
    }

    assert.equal(mensagemErroValidacao(error, 'Erro ao processar alteração'), 'Informe o e-mail do candidato.')
})

test('nao expoe mensagem interna de 400 sem erros de validacao', () => {
    const error = {
        response: {
            status: 400,
            data: { msg: 'error FEEDBACK: detalhe interno' }
        }
    }

    assert.equal(mensagemErroValidacao(error, 'Erro ao processar alteração'), 'Erro ao processar alteração')
})

test('usa fallback quando nao ha resposta', () => {
    assert.equal(mensagemErroValidacao({}, 'Erro ao processar alteração'), 'Erro ao processar alteração')
})
