import assert from 'node:assert/strict'
import fs from 'node:fs'
import path from 'node:path'
import test from 'node:test'
import { fileURLToPath, pathToFileURL } from 'node:url'

const raiz = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..')
const moduloUrl = pathToFileURL(path.join(raiz, 'resources/js/usuarioAutenticado.js')).href

function resetWindow({ pathname = '/g/posadmissao', getImpl } = {}) {
    const chamadas = []
    globalThis.window = {
        location: { pathname },
        URL_ADMIN: 'http://localhost:8000/g',
        MYBP_SESSAO_AUTENTICADA: true,
        AUTENTICADO: {},
        axios: {
            get(url, config) {
                chamadas.push({ url, config })
                if (getImpl) {
                    return getImpl(url, config)
                }
                return Promise.resolve({
                    data: {
                        user_id: 72036,
                        cliente_id: 104,
                        empresa_id: 104,
                        temFilial: true,
                        nome: 'Usuario Teste'
                    }
                })
            }
        }
    }
    return chamadas
}

async function carregarModulo() {
    return import(moduloUrl)
}

test('duas chamadas simultaneas disparam um unico GET autenticado', async () => {
    const chamadas = resetWindow()
    const { carregarUsuarioAutenticado, obterUsuarioAutenticado } = await carregarModulo()

    const [a, b] = await Promise.all([carregarUsuarioAutenticado(), carregarUsuarioAutenticado()])

    assert.equal(chamadas.length, 1)
    assert.equal(chamadas[0].url, 'http://localhost:8000/g/usuario/autenticado/')
    assert.equal(a.user_id, 72036)
    assert.equal(b.cliente_id, 104)
    assert.equal(obterUsuarioAutenticado().temFilial, true)
    assert.equal(window.AUTENTICADO, obterUsuarioAutenticado())
})

test('depois do payload em memoria nao dispara outro GET', async () => {
    const chamadas = resetWindow()
    const { carregarUsuarioAutenticado } = await carregarModulo()

    await carregarUsuarioAutenticado()
    await carregarUsuarioAutenticado()

    assert.equal(chamadas.length, 1)
})

test('rota guest nao chama autenticado', async () => {
    const chamadas = resetWindow({ pathname: '/login' })
    const { carregarUsuarioAutenticado } = await carregarModulo()

    const dados = await carregarUsuarioAutenticado()

    assert.equal(chamadas.length, 0)
    assert.equal(dados.user_id, undefined)
})

test('pagina sem sessao autenticada nao chama autenticado', async () => {
    const chamadas = resetWindow({ pathname: '/vagas' })
    window.MYBP_SESSAO_AUTENTICADA = false
    const { carregarUsuarioAutenticado } = await carregarModulo()

    const dados = await carregarUsuarioAutenticado()

    assert.equal(chamadas.length, 0)
    assert.equal(dados.user_id, undefined)
})

test('falha libera nova tentativa', async () => {
    let tentativas = 0
    const chamadas = resetWindow({
        getImpl() {
            tentativas += 1
            if (tentativas === 1) {
                return Promise.reject(new Error('falha'))
            }
            return Promise.resolve({ data: { user_id: 1, cliente_id: 104 } })
        }
    })
    const { carregarUsuarioAutenticado } = await carregarModulo()

    await assert.rejects(() => carregarUsuarioAutenticado())
    const dados = await carregarUsuarioAutenticado()

    assert.equal(chamadas.length, 2)
    assert.equal(dados.user_id, 1)
})

test('frontend nao dispara GET autenticado fora do loader compartilhado', () => {
    const arquivos = []
    const visitar = (dir) => {
        for (const entrada of fs.readdirSync(dir, { withFileTypes: true })) {
            const caminho = path.join(dir, entrada.name)
            if (entrada.isDirectory()) {
                visitar(caminho)
                continue
            }
            if (/\.(js|vue)$/.test(entrada.name)) {
                arquivos.push(caminho)
            }
        }
    }
    visitar(path.join(raiz, 'resources/js'))

    const ofensores = arquivos.filter((arquivo) => {
        if (arquivo.endsWith(`${path.sep}usuarioAutenticado.js`)) {
            return false
        }
        return fs.readFileSync(arquivo, 'utf8').includes('usuario/autenticado')
    })

    assert.deepEqual(ofensores, [])
})
