import { test, expect } from '@playwright/test';
import { EMPRESA_E2E, expectAutenticado, expectPaginaOperacional } from './helpers';

/**
 * Regressão browser dos controles IDOR/BOLA (auditoria 2026-12-14).
 *
 * - Bloco anônimo: não depende de storageState
 * - Bloco autenticado: usa playwright/.auth/user.json (mesmo host de PLAYWRIGHT_BASE_URL)
 */
test.describe('Regressão segurança — superfície anônima', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    test('SEC-E2E-02 /publico/lista-vagas sem sessão → 401', async ({ request }) => {
        const res = await request.get('/publico/lista-vagas');
        expect(res.status()).toBe(401);
    });

    test('SEC-E2E-05 centro-custos anônimo bloqueado (401 auth ou 419 CSRF)', async ({ request }) => {
        const res = await request.post('/publico/centro-custos', {
            data: { empresa_id: EMPRESA_E2E },
            headers: { Accept: 'application/json' },
        });
        // Sem cookie de sessão: CSRF 419; com sessão guest sem auth: 401.
        expect([401, 419]).toContain(res.status());
    });

    test('SEC-E2E-07 portal cadastra-curriculo anônimo não 5xx', async ({ request }) => {
        const res = await request.post(`/publico/portal-vagas/${EMPRESA_E2E}/cadastra-curriculo`, {
            data: {
                cpf: '000.000.000-00',
                nome: 'E2E Atacante',
                email: 'e2e-atacante@example.com',
                id: 0,
            },
            headers: { Accept: 'application/json' },
        });
        expect(res.status()).toBeLessThan(500);
        expect([400, 401, 403, 404, 419, 422]).toContain(res.status());
    });

    test('SEC-E2E-08 prova get-simulado sem sessão bloqueado', async ({ request }) => {
        const res = await request.post('/prova/get-simulado', {
            data: {
                empresa_id: EMPRESA_E2E,
                vagas_abertas_id: 1,
                simulado_id: 1,
                simulado_vaga_id: 1,
                feedback_id: 1,
            },
            headers: { Accept: 'application/json' },
        });
        expect([403, 404, 419, 302, 401]).toContain(res.status());
    });

    test('SEC-E2E-10 login page abre', async ({ page }) => {
        const res = await page.goto('/g/login', { waitUntil: 'domcontentloaded' });
        expect(res?.status()).toBeLessThan(500);
        await expect(page.locator('#login, input[name="login"], input[type="email"]').first()).toBeVisible();
    });
});

test.describe('Regressão segurança — sessão autenticada', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/g/dashboard', { waitUntil: 'domcontentloaded' });
        test.skip(page.url().includes('/g/login'), 'Sessão Playwright inválida/expirada para este host — rode npm run test:e2e:regressao:login');
        await expectAutenticado(page);
    });

    test('SEC-E2E-01 catálogo /publico/lista-vagas autenticado → 200', async ({ page }) => {
        const res = await page.request.get('/publico/lista-vagas');
        expect(res.status()).toBe(200);
        const body = await res.json();
        expect(Array.isArray(body.vagas)).toBeTruthy();
    });

    test('SEC-E2E-03 forçar empresa_id alheio não quebra sessão', async ({ page }) => {
        const outra = EMPRESA_E2E === 104 ? 999999 : 104;
        const res = await page.request.get(`/publico/lista-vagas?empresa_id=${outra}`);
        expect([200, 404]).toContain(res.status());
        await expectAutenticado(page);
    });

    test('SEC-E2E-04 centro-custos autenticado (com/sem filial)', async ({ page }) => {
        const res = await page.request.post('/publico/centro-custos', {
            data: {},
            headers: { Accept: 'application/json' },
        });
        expect(res.status()).toBe(200);
        const body = await res.json();
        const centros = body.centro_custos ?? body;
        expect(centros !== undefined).toBeTruthy();
    });

    test('SEC-E2E-06 tela de usuários abre (ou 403)', async ({ page }) => {
        const resultado = await expectPaginaOperacional(page, '/g/usuarios', {
            permitirNegado: true,
        });
        expect(['ok', 'negado']).toContain(resultado);
    });

    test('SEC-E2E-09 dashboard e centro custo', async ({ page }) => {
        await expectPaginaOperacional(page, '/g/dashboard');
        await expectPaginaOperacional(page, '/g/cadastro/centrocusto', { permitirNegado: true });
    });
});
