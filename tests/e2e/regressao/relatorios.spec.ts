import { test } from '@playwright/test';
import { expectAutenticado, expectPaginaOperacional } from './helpers';

test.describe('Regressão — Relatórios', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/g/dashboard', { waitUntil: 'domcontentloaded' });
        test.skip(page.url().includes('/g/login'), 'Sessão inválida');
        await expectAutenticado(page);
    });

    test('REL-UI-01 Vencimento ASOs', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/relatorios/vencimentoasos', { permitirNegado: true });
    });

    test('REL-UI-02 Férias', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/relatorios/ferias', { permitirNegado: true });
    });

    test('REL-UI-03 Efetivo', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/relatorios/efetivo', { permitirNegado: true });
    });

    test('REL-UI-04 Centro de custo', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/relatorios/centrodecusto', { permitirNegado: true });
    });

    test('REL-UI-05 Vencimento treinamento', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/relatorios/vencimento-treinamento', { permitirNegado: true });
    });
});
