import { defineConfig, devices } from '@playwright/test'
import os from 'os'
import path from 'path'

// Telas sobre o banco do .env.test, com os usuários criados por ambiente/usuarios-mybp-test.php.
// MYBP_VER=1 abre as janelas do Chrome para acompanhar. Sem screenshot: o banco tem dados de pessoas.
process.env.MYBP_NAVEGAR_URL ??= 'http://127.0.0.1:8124'
process.env.MYBP_NAVEGAR_LOG ??= path.join(os.tmpdir(), 'mybp-navegar/storage/logs/laravel.log')

export default defineConfig({
    testDir: './tests/e2e/telas-mybp-test',
    timeout: 1_800_000,
    workers: 4,
    fullyParallel: true,
    reporter: [['list']],
    outputDir: 'output/playwright/mybp-test',
    use: {
        ...devices['Desktop Chrome'],
        channel: 'chrome',
        headless: !process.env.MYBP_VER,
        baseURL: process.env.MYBP_NAVEGAR_URL,
        locale: 'pt-BR',
        screenshot: 'off'
    },
    webServer: {
        command: 'PHP_CLI_SERVER_WORKERS=12 php -S 127.0.0.1:8124 -t public tests/e2e/telas/ambiente/navegar.php',
        url: `${process.env.MYBP_NAVEGAR_URL}/g/login`,
        timeout: 60_000,
        reuseExistingServer: true,
        stdout: 'ignore',
        stderr: 'ignore'
    }
})
