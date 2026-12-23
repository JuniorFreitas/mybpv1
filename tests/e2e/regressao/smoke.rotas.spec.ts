import { test, expect } from '@playwright/test';
import {
    anotarSkipPermissao,
    expectAutenticado,
    expectPaginaOperacional,
    rotasPorPrioridade,
    todasRotasRegressao,
} from './helpers';

const completa = process.env.PLAYWRIGHT_COMPLETA === '1' || process.env.PLAYWRIGHT_INCLUIR_P2 === '1';
const rotasSmoke = completa
    ? todasRotasRegressao()
    : rotasPorPrioridade('P0', 'P1');

/**
 * Smoke de regressão: cada rota do inventário deve abrir autenticada sem 5xx.
 * PLAYWRIGHT_COMPLETA=1 (ou PLAYWRIGHT_INCLUIR_P2=1) inclui P2.
 */
test.describe(`Regressão — smoke de rotas (${completa ? 'COMPLETA P0+P1+P2' : 'P0+P1'})`, () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/g/dashboard', { waitUntil: 'domcontentloaded' });
        test.skip(
            page.url().includes('/g/login'),
            'Sessão Playwright inválida — rode: npm run test:e2e:regressao:login',
        );
        await expectAutenticado(page);
    });

    for (const rota of rotasSmoke) {
        test(`${rota.id} [${rota.prioridade}] ${rota.modulo} → ${rota.path}`, async ({ page }) => {
            const resultado = await expectPaginaOperacional(page, rota.path, {
                permitirNegado: rota.permitirNegado ?? false,
            });

            if (resultado === 'negado') {
                anotarSkipPermissao(rota.id, rota.path);
                return;
            }

            const url = page.url();
            const okPath =
                url.includes(rota.path) ||
                (rota.path.includes('movimentacao/') && url.includes('/g/planejamento/movimentacao'));
            expect(okPath).toBeTruthy();
        });
    }
});
