import { defineConfig, devices } from '@playwright/test'
import os from 'os'
import path from 'path'

// Grava em vídeo um passeio pelos testes de tela. MYBP_VIDEO=mybp usa o mybp-test (com dados mascarados);
// sem a variável, usa o banco descartável. Saída em output/playwright/video/.
const mybp = process.env.MYBP_VIDEO === 'mybp'
process.env.MYBP_E2E_DIR ??= path.join(os.tmpdir(), 'mybp-acoes')
if (!mybp) process.env.MYBP_E2E_DADOS ??= '1'
process.env.MYBP_NAVEGAR_LOG ??= path.join(os.tmpdir(), 'mybp-navegar/storage/logs/laravel.log')
const url = mybp ? 'http://127.0.0.1:8124' : 'http://127.0.0.1:8125'
process.env.MYBP_E2E_URL ??= url
process.env.MYBP_NAVEGAR_URL ??= url

export default defineConfig({
    testDir: './tests/e2e/video',
    timeout: 14_400_000,
    workers: 4,
    fullyParallel: true,
    reporter: [['list']],
    outputDir: `output/playwright/video-tmp/${mybp ? 'mybp' : 'descartavel'}`,
    use: { ...devices['Desktop Chrome'], channel: 'chrome', baseURL: url, locale: 'pt-BR' },
    webServer: {
        command: mybp
            ? 'PHP_CLI_SERVER_WORKERS=12 php -S 127.0.0.1:8124 -t public tests/e2e/telas/ambiente/navegar.php'
            : 'bash tests/e2e/telas/ambiente/subir.sh',
        url: `${url}/g/login`,
        timeout: 120_000,
        reuseExistingServer: mybp,
        stdout: 'ignore',
        stderr: 'ignore',
        env: process.env as Record<string, string>
    }
})
