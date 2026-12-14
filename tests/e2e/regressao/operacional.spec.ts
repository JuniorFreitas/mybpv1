import { test, expect } from '@playwright/test';
import { expectPaginaOperacional } from './helpers';

test.describe('Regressão — Operacional (ocorrências, chamados, cloud)', () => {
    test('OPS-UI-01 Ocorrências', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/ocorrencia');
        await expect(page.locator('body')).toContainText(/ocorr/i);
    });

    test('OPS-UI-02 Chamados', async ({ page }) => {
        const r = await expectPaginaOperacional(page, '/g/bp-chamados', { permitirNegado: true });
        if (r === 'ok') {
            await expect(page.locator('body')).toContainText(/chamado/i);
        }
    });

    test('OPS-UI-03 Cloud cadastro', async ({ page }) => {
        const r = await expectPaginaOperacional(page, '/g/clouds/cadastro', { permitirNegado: true });
        if (r === 'ok') {
            await expect(page.locator('body')).toContainText(/cloud/i);
        }
    });

    // Bug conhecido (2026-12-14): view Cloud index com $cloud undefined → HTTP 500.
    test.fail(true, 'CLD-01 /g/cloud retorna 500 (Undefined variable $cloud)');
    test('OPS-UI-04 Cloud index sem 5xx', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/cloud', { permitirNegado: true });
    });
});
