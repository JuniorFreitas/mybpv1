import { test } from '@playwright/test';
import { expectAutenticado, expectPaginaOperacional } from './helpers';

test.describe('Regressão — Entrevistas', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/g/dashboard', { waitUntil: 'domcontentloaded' });
        test.skip(page.url().includes('/g/login'), 'Sessão inválida');
        await expectAutenticado(page);
    });

    test('ENT-UI-01 Parecer RH', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/entrevistas/parecer_rh', { permitirNegado: true });
    });

    test('ENT-UI-02 Resultado integrado', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/entrevistas/resultado-integrado', { permitirNegado: true });
    });

    test('ENT-UI-03 Entrevista RH', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/entrevistas/entrevista-rh', { permitirNegado: true });
    });

    test('ENT-UI-04 Entrevista gestor', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/entrevistas/entrevista-gestor', { permitirNegado: true });
    });

    test('ENT-UI-05 Parecer teste prático', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/entrevistas/parecer-teste-pratico', { permitirNegado: true });
    });
});
