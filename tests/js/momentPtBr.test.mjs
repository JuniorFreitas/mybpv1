import assert from 'node:assert/strict'
import fs from 'node:fs'
import os from 'node:os'
import path from 'node:path'
import test from 'node:test'
import { pathToFileURL } from 'node:url'
import { build } from 'vite'

// Empacota como o navegador recebe: no Node puro o moment resolveria outro arquivo e o teste enganaria.
test('data e hora dos campos saem como dia/mês/ano', async () => {
    const saida = fs.mkdtempSync(path.join(os.tmpdir(), 'mybp-moment-'))

    try {
        await build({
            configFile: false,
            logLevel: 'silent',
            build: {
                outDir: saida,
                minify: false,
                lib: { entry: path.resolve('resources/js/utils/momentPtBr.js'), formats: ['es'], fileName: () => 'saida.mjs' }
            }
        })
        const { default: moment } = await import(pathToFileURL(path.join(saida, 'saida.mjs')).href)

        assert.equal(moment('2026-12-21T17:00').format('L [às] HH:mm'), '21/12/2026 às 17:00')
    } finally {
        fs.rmSync(saida, { recursive: true, force: true })
    }
})
