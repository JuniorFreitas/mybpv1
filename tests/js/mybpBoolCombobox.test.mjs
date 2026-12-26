import assert from 'node:assert/strict'
import fs from 'node:fs'
import path from 'node:path'
import test from 'node:test'
import { fileURLToPath } from 'node:url'
import { createSSRApp, h } from 'vue'
import { renderToString } from 'vue/server-renderer'

const raiz = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..')
const fonteCombo = fs.readFileSync(path.join(raiz, 'resources/js/components/ui/MybpBoolCombobox.vue'), 'utf8')

async function valorRecebido(propDecl, value) {
    let capturado
    const Child = {
        props: { modelValue: propDecl },
        setup(props) {
            capturado = props.modelValue
            return () => h('div')
        }
    }
    const app = createSSRApp({
        render: () => h(Child, { modelValue: value })
    })
    await renderToString(app)
    return capturado
}

test('Vue converte string vazia em true quando Boolean entra no type', async () => {
    assert.equal(await valorRecebido({ type: [Boolean, String, Number], default: '' }, ''), true)
})

test('MybpBoolCombobox nao declara Boolean no modelValue', () => {
    assert.match(fonteCombo, /modelValue:\s*\{[\s\S]*?default:\s*''/)
    assert.doesNotMatch(fonteCombo, /modelValue:\s*\{[\s\S]*?type:\s*\[[^\]]*Boolean/)
})

test('modelValue sem Boolean preserva vazio, false e true', async () => {
    const decl = { default: '' }
    assert.equal(await valorRecebido(decl, ''), '')
    assert.equal(await valorRecebido(decl, false), false)
    assert.equal(await valorRecebido(decl, true), true)
    assert.equal(await valorRecebido(decl, null), null)
})
