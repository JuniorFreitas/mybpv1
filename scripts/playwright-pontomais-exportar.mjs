import { createWriteStream } from 'node:fs';
import { mkdir, mkdtemp, rm, stat } from 'node:fs/promises';
import { join } from 'node:path';
import { pipeline } from 'node:stream/promises';
import { fileURLToPath } from 'node:url';
import { parseArgs } from 'node:util';
import { chromium } from 'playwright';

const portais = {
    superportal: 'https://superportal-empregador.vr.com.br/',
    'rh-digital': 'https://app2.pontomais.com.br/',
};
const uso = 'Uso: node scripts/playwright-pontomais-exportar.mjs [--superportal | --rh-digital] [--perfil nome]';
const configuracao = lerArgumentos();

if (configuracao) {
    process.umask(0o077);
    await exportarRelatorio(configuracao);
}

function lerArgumentos() {
    try {
        const { values } = parseArgs({
            options: {
                superportal: { type: 'boolean' },
                'rh-digital': { type: 'boolean' },
                perfil: { type: 'string', default: 'padrao' },
                help: { type: 'boolean' },
            },
        });

        if (values.help) {
            console.log(uso);
            return null;
        }

        if ((values.superportal && values['rh-digital']) || !/^[a-z0-9_-]{1,40}$/.test(values.perfil)) {
            throw new Error('Argumentos inválidos');
        }

        return { portal: values['rh-digital'] ? 'rh-digital' : 'superportal', perfil: values.perfil };
    } catch {
        console.error(uso);
        console.error('Escolha um portal e use um nome de perfil com letras minúsculas, números, hífen ou sublinhado.');
        process.exitCode = 1;
        return null;
    }
}

async function exportarRelatorio({ portal, perfil }) {
    let sessao;
    let etapa = 'abrir o perfil local do Chrome';

    try {
        const basePerfis = fileURLToPath(new URL('../.dev/pontomais/perfis/', import.meta.url));
        const pastaPerfil = join(basePerfis, portal, perfil);
        await mkdir(pastaPerfil, { recursive: true, mode: 0o700 });
        sessao = await chromium.launchPersistentContext(pastaPerfil, {
            channel: 'chrome',
            headless: false,
            chromiumSandbox: true,
            acceptDownloads: true,
            // Mantém o armazenamento de credenciais padrão do Chrome no perfil local.
            ignoreDefaultArgs: ['--password-store=basic', '--use-mock-keychain'],
        });

        const downloadCsv = new Promise((resolve) => {
            const acompanharDownloads = (aba) => {
                aba.on('download', (download) => {
                    if (/\.csv$/i.test(download.suggestedFilename())) {
                        resolve(download);
                    } else {
                        console.log('Selecione o formato CSV no relatório.');
                    }
                });
            };

            sessao.pages().forEach(acompanharDownloads);
            sessao.on('page', acompanharDownloads);
            sessao.once('close', () => resolve(null));
        });

        etapa = 'abrir o portal da VR';
        const aba = sessao.pages()[0] ?? await sessao.newPage();
        const resposta = await aba.goto(portais[portal], { waitUntil: 'domcontentloaded' });
        if (resposta && !resposta.ok()) {
            throw new Error('Portal indisponível');
        }

        console.log(`Perfil local do Chrome: ${portal}/${perfil}.`);
        console.log('Se o portal pedir, faça o login e conclua o reCAPTCHA no Chrome.');
        console.log('Em Relatórios, escolha Registros de Ponto, selecione o período e clique em Baixar → CSV.');

        const download = await downloadCsv;
        if (download === null) {
            console.log('Navegador fechado antes da exportação do CSV.');
            process.exitCode = 1;
            return;
        }

        etapa = 'salvar o CSV do Pontomais';
        const pastaLocal = fileURLToPath(new URL('../output/playwright/pontomais/', import.meta.url));
        await mkdir(pastaLocal, { recursive: true, mode: 0o700 });
        const pastaExportacao = await mkdtemp(join(pastaLocal, 'exportacao-'));
        const arquivo = join(pastaExportacao, 'registros-de-ponto.csv');

        try {
            await pipeline(await download.createReadStream(), createWriteStream(arquivo, { mode: 0o600 }));
            if ((await stat(arquivo)).size === 0) {
                throw new Error('Relatório vazio');
            }
        } catch (erro) {
            await rm(pastaExportacao, { recursive: true, force: true });
            throw erro;
        }

        console.log(`CSV salvo em ${arquivo}`);
    } catch {
        console.error(`Não foi possível ${etapa}.`);
        process.exitCode = 1;
    } finally {
        await sessao?.close();
    }
}
