import { test, expect } from '@playwright/test';
import { expectPaginaOperacional } from './helpers';

test.describe('Regressão — Controle de ponto', () => {
    test('PTO-UI-01 Ponto eletrônico', async ({ page }) => {
        const r = await expectPaginaOperacional(page, '/g/controle-ponto/ponto-eletronico', {
            permitirNegado: true,
        });
        if (r === 'ok') {
            await expect(page.locator('body')).toContainText(/ponto|eletr/i);
        }
    });

    test('PTO-UI-02 Folha ponto', async ({ page }) => {
        const r = await expectPaginaOperacional(page, '/g/controle-ponto/folha-ponto', {
            permitirNegado: true,
        });
        if (r === 'ok') {
            await expect(page.locator('body')).toContainText(/folha|ponto/i);
        }
    });

    test('PTO-UI-03 Escalas', async ({ page }) => {
        const r = await expectPaginaOperacional(page, '/g/controle-ponto/escalas', {
            permitirNegado: true,
        });
        if (r === 'ok') {
            await expect(page.locator('body')).toContainText(/escala/i);
        }
    });
});
