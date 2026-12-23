import { defineConfig, devices } from '@playwright/test'
import os from 'os'
import path from 'path'

// Testes de tela em ambiente próprio: banco descartável e usuários criados na hora (tests/e2e/telas/ambiente).
process.env.MYBP_E2E_DIR ??= path.join(os.tmpdir(), 'mybp-e2e')
process.env.MYBP_E2E_URL ??= 'http://127.0.0.1:8123'

export default defineConfig({
    testDir: './tests/e2e/telas',
    timeout: 900_000,
    workers: 5,
    fullyParallel: true,
    reporter: [['list']],
    outputDir: 'output/playwright/telas',
    use: { ...devices['Desktop Chrome'], channel: 'chrome', baseURL: process.env.MYBP_E2E_URL, locale: 'pt-BR', screenshot: 'only-on-failure' },
    webServer: {
        command: 'bash tests/e2e/telas/ambiente/subir.sh',
        url: `${process.env.MYBP_E2E_URL}/g/login`,
        timeout: 120_000,
        reuseExistingServer: false,
        stdout: 'ignore',
        stderr: 'ignore',
        env: process.env as Record<string, string>
    }
})
