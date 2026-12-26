import assert from 'node:assert/strict'
import path from 'node:path'
import test from 'node:test'
import { fileURLToPath, pathToFileURL } from 'node:url'

const raiz = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..')
const moduloUrl = pathToFileURL(path.join(raiz, 'resources/js/utils/foto3x4Thumb.js')).href

const { foto3x4ThumbJaCarregada, marcarFoto3x4ThumbSeCompleta } = await import(moduloUrl)

test('foto ja complete com largura fica visivel sem esperar @load', () => {
    const img = { complete: true, naturalWidth: 72 }
    const item = { _foto3x4Ready: false }

    assert.equal(foto3x4ThumbJaCarregada(img), true)
    assert.equal(marcarFoto3x4ThumbSeCompleta(img, item), true)
    assert.equal(item._foto3x4Ready, true)
})

test('foto ainda carregando nao marca ready', () => {
    const img = { complete: false, naturalWidth: 0 }
    const item = { _foto3x4Ready: false }

    assert.equal(foto3x4ThumbJaCarregada(img), false)
    assert.equal(marcarFoto3x4ThumbSeCompleta(img, item), false)
    assert.equal(item._foto3x4Ready, false)
})

test('imagem quebrada complete sem pixels nao marca ready', () => {
    const img = { complete: true, naturalWidth: 0 }
    const item = { _foto3x4Ready: false }

    assert.equal(marcarFoto3x4ThumbSeCompleta(img, item), false)
    assert.equal(item._foto3x4Ready, false)
})

test('modal da carteira usa chave propria de ready', () => {
    const img = { complete: true, naturalWidth: 48 }
    const form = { _modalFoto3x4Ready: false }

    assert.equal(marcarFoto3x4ThumbSeCompleta(img, form, '_modalFoto3x4Ready'), true)
    assert.equal(form._modalFoto3x4Ready, true)
})
