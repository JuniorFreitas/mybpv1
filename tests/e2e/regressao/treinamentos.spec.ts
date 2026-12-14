import { test } from '@playwright/test';
import { expectAutenticado, expectPaginaOperacional } from './helpers';

test.describe('Regressão — Treinamentos', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/g/dashboard', { waitUntil: 'domcontentloaded' });
        test.skip(page.url().includes('/g/login'), 'Sessão inválida');
        await expectAutenticado(page);
    });

    test('TRE-UI-01 Treinamento', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/treinamento', { permitirNegado: true });
    });

    test('TRE-UI-02 Portaria', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/portaria', { permitirNegado: true });
    });

    test('TRE-UI-03 Carteiras treinamento', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/cadastro/carteirastreinamento', { permitirNegado: true });
    });

    test('TRE-UI-04 Certificados', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/certificado', { permitirNegado: true });
    });

    test('TRE-UI-05 Lista treinamentos SGI', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/cadastro/treinamentosgi', { permitirNegado: true });
    });
});
