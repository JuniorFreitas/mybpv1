import { test, expect } from '@playwright/test';
import { expectPaginaOperacional } from './helpers';

test.describe('Regressão — Administração', () => {
    test('ADMZ-UI-01 Fornecedores', async ({ page }) => {
        const r = await expectPaginaOperacional(page, '/g/administracao/fornecedor', {
            permitirNegado: true,
        });
        if (r === 'ok') {
            await expect(page.locator('body')).toContainText(/fornecedor/i);
        }
    });

    test('ADMZ-UI-02 Documentos legais — contrato', async ({ page }) => {
        const r = await expectPaginaOperacional(page, '/g/administracao/documentoslegais/contrato', {
            permitirNegado: true,
        });
        if (r === 'ok') {
            await expect(page.locator('body')).toContainText(/contrato|documento/i);
        }
    });

    test('ADMZ-UI-03 Carta oferta template', async ({ page }) => {
        const r = await expectPaginaOperacional(page, '/g/administracao/carta-oferta-template', {
            permitirNegado: true,
        });
        if (r === 'ok') {
            await expect(page.locator('body')).toContainText(/carta|oferta|template/i);
        }
    });

    test('ADMZ-UI-04 Ata reunião', async ({ page }) => {
        const r = await expectPaginaOperacional(page, '/g/administracao/atareuniao', {
            permitirNegado: true,
        });
        if (r === 'ok') {
            await expect(page.locator('body')).toContainText(/ata|reuni/i);
        }
    });
});
