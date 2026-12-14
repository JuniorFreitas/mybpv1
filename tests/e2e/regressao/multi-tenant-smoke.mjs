/**
 * Gera expressão CDP / Node helper para smoke HTTP multi-tenant.
 * Uso: node tests/e2e/regressao/multi-tenant-smoke.mjs summarize <results.json>
 */
import fs from 'fs';

const cmd = process.argv[2] || 'help';

if (cmd === 'summarize') {
    const file = process.argv[3];
    const data = JSON.parse(fs.readFileSync(file, 'utf8'));
    const results = data.results || data;
    const by = (s) => results.filter((r) => r.status === s);
    const summary = {
        total: results.length,
        ok: by('ok').length,
        forbidden: by('forbidden').length,
        error5xx: by('error5xx').length,
        error4xx: by('error4xx').length,
        not_found: by('not_found').length,
        login: by('login').length,
        exception: by('exception').length,
    };
    console.log(JSON.stringify({ summary, falhas: by('error5xx').concat(by('exception')).concat(by('not_found')) }, null, 2));
    process.exit(0);
}

console.log('Commands: summarize <file.json>');
