import { Page, expect, test } from '@playwright/test';

/** Empresa padrão do smoke (override: PLAYWRIGHT_EMPRESA_ID). Coimbra local: 111969. */
export const EMPRESA_E2E = Number(process.env.PLAYWRIGHT_EMPRESA_ID ?? 104);

export async function expectAutenticado(page: Page): Promise<void> {
    await expect(page).not.toHaveURL(/\/g\/login\/?$/);
}

/**
 * Navega e valida que a página não redirecionou para login nem exibiu erro fatal.
 * Telas sem permissão podem 403/redirect — use `permitirNegado` nesse caso.
 */
export async function expectPaginaOperacional(
    page: Page,
    path: string,
    options: { permitirNegado?: boolean; titulo?: RegExp } = {},
): Promise<'ok' | 'negado'> {
    const response = await page.goto(path, { waitUntil: 'domcontentloaded' });
    const status = response?.status() ?? 0;

    if (page.url().includes('/g/login')) {
        throw new Error(`Sessão inválida ao abrir ${path}`);
    }

    if (status >= 500) {
        throw new Error(`HTTP ${status} em ${path}`);
    }

    const corpo = page.locator('body');
    await expect(corpo).toBeVisible();

    const texto = (await corpo.innerText().catch(() => '')).toLowerCase();

    if (/não encontramos esta página|pagina não encontrada|página não encontrada/.test(texto) || status === 404) {
        throw new Error(`404 em ${path}`);
    }

    // Evita falso positivo em páginas 200 que mencionam "permissão" no menu/termos.
    const negado =
        status === 403 ||
        (status === 200 &&
            /acesso negado|você não tem permissão|voce nao tem permissao|não autorizado a acessar|nao autorizado a acessar/.test(
                texto,
            ));

    if (negado) {
        if (options.permitirNegado) {
            return 'negado';
        }
        throw new Error(`Acesso negado em ${path}`);
    }

    if (options.titulo) {
        await expect(page.getByText(options.titulo).first()).toBeVisible({ timeout: 20_000 });
    }

    return 'ok';
}

export type RotaSmoke = {
    id: string;
    path: string;
    modulo: string;
    prioridade: 'P0' | 'P1' | 'P2';
    /** Se true, 403/sem permissão não falha o smoke. */
    permitirNegado?: boolean;
};

/**
 * Inventário canônico de rotas index/listagem para regressão completa.
 * Critério: páginas operacionais do menu /g (sem {id}, upload, PDF, anexo).
 */
export const ROTAS_REGRESSAO: RotaSmoke[] = [
    // ——— Auth / home ———
    { id: 'AUTH-01', path: '/g/dashboard', modulo: 'Dashboard', prioridade: 'P0' },
    { id: 'AUTH-02', path: '/g/alterar-senha', modulo: 'Alterar senha', prioridade: 'P1', permitirNegado: true },

    // ——— Admissão ———
    { id: 'ADM-01', path: '/g/admissao/admissao', modulo: 'Processo admissão', prioridade: 'P0' },
    { id: 'ADM-02', path: '/g/preadmissao', modulo: 'Pré-admissão', prioridade: 'P0' },
    { id: 'ADM-03', path: '/g/posadmissao', modulo: 'Pós-admissão', prioridade: 'P0' },
    { id: 'ADM-04', path: '/g/historico', modulo: 'Histórico', prioridade: 'P0' },
    { id: 'ADM-05', path: '/g/controle-exames', modulo: 'Controle exames', prioridade: 'P0' },
    { id: 'ADM-06', path: '/g/admissao/import', modulo: 'Importação admissão', prioridade: 'P1', permitirNegado: true },
    { id: 'ADM-07', path: '/g/apontamento/cih', modulo: 'CIH', prioridade: 'P0' },
    { id: 'ADM-08', path: '/g/apontamento/intermitente', modulo: 'Intermitente', prioridade: 'P1', permitirNegado: true },
    { id: 'ADM-09', path: '/g/admissao/documentos/carta-oferta', modulo: 'Carta oferta', prioridade: 'P0' },
    { id: 'ADM-10', path: '/g/acesso-clinica', modulo: 'Acesso clínica', prioridade: 'P2', permitirNegado: true },

    // ——— Planejamento ———
    { id: 'PLA-01', path: '/g/planejamento/movimentacao', modulo: 'Movimentação', prioridade: 'P0' },
    { id: 'PLA-02', path: '/g/planejamento/requisicao-vaga', modulo: 'Requisição de vaga', prioridade: 'P0' },
    { id: 'PLA-03', path: '/g/planejamento/mobilizacao', modulo: 'Mobilização', prioridade: 'P1', permitirNegado: true },
    { id: 'PLA-04', path: '/g/planejamento/movimentacao/ferias-prevista', modulo: 'Férias prevista', prioridade: 'P0' },
    { id: 'PLA-05', path: '/g/planejamento/movimentacao/demissao-prevista', modulo: 'Demissão prevista', prioridade: 'P0' },
    { id: 'PLA-06', path: '/g/planejamento/movimentacao/transferencia-prevista', modulo: 'Transferência', prioridade: 'P0' },
    { id: 'PLA-07', path: '/g/planejamento/movimentacao/valor-extra-prevista', modulo: 'Valor extra', prioridade: 'P0' },
    { id: 'PLA-08', path: '/g/planejamento/movimentacao/mudanca-cargo', modulo: 'Mudança cargo', prioridade: 'P0' },
    { id: 'PLA-09', path: '/g/planejamento/movimentacao/admissoes-prevista', modulo: 'Admissão prevista', prioridade: 'P1' },
    { id: 'PLA-10', path: '/g/planejamento/movimentacao/intermitente-fixo-prevista', modulo: 'Intermitente fixo', prioridade: 'P1', permitirNegado: true },

    // ——— Recrutamento / entrevistas ———
    { id: 'REC-01', path: '/g/curriculos/recrutamentos', modulo: 'Recrutamento', prioridade: 'P0' },
    { id: 'REC-02', path: '/g/curriculos/curriculos-selecionados', modulo: 'Currículos selecionados', prioridade: 'P0' },
    { id: 'ENT-01', path: '/g/entrevistas/parecer_rh', modulo: 'Parecer RH', prioridade: 'P0' },
    { id: 'ENT-02', path: '/g/entrevistas/parecer-rota', modulo: 'Parecer rota', prioridade: 'P1', permitirNegado: true },
    { id: 'ENT-03', path: '/g/entrevistas/resultado-integrado', modulo: 'Resultado integrado', prioridade: 'P0' },
    { id: 'ENT-04', path: '/g/entrevistas/parecer-entrevista-tecnica', modulo: 'Parecer entrevista técnica', prioridade: 'P1', permitirNegado: true },
    { id: 'ENT-05', path: '/g/entrevistas/parecer-teste-pratico', modulo: 'Parecer teste prático', prioridade: 'P1', permitirNegado: true },
    { id: 'ENT-06', path: '/g/entrevistas/entrevista-rh', modulo: 'Entrevista RH', prioridade: 'P1', permitirNegado: true },
    { id: 'ENT-07', path: '/g/entrevistas/entrevista-gestor', modulo: 'Entrevista gestor', prioridade: 'P1', permitirNegado: true },

    // ——— Cadastros ———
    { id: 'CAD-01', path: '/g/cadastro/centrocusto', modulo: 'Centro de custo', prioridade: 'P0' },
    { id: 'CAD-02', path: '/g/cadastro/vagas', modulo: 'Vagas / cargos', prioridade: 'P0' },
    { id: 'CAD-03', path: '/g/cadastro/vagas-abertas', modulo: 'Vagas abertas', prioridade: 'P0' },
    { id: 'CAD-04', path: '/g/cadastro/documentos-preadmissao', modulo: 'Docs pré-admissão', prioridade: 'P0' },
    { id: 'CAD-05', path: '/g/usuarios', modulo: 'Usuários', prioridade: 'P0' },
    { id: 'CAD-06', path: '/g/cadastro/areas', modulo: 'Áreas', prioridade: 'P0' },
    { id: 'CAD-07', path: '/g/cadastro/beneficios', modulo: 'Benefícios', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-08', path: '/g/cadastro/departamento', modulo: 'Departamentos', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-09', path: '/g/cadastro/projetos', modulo: 'Projetos', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-10', path: '/g/cadastro/empresa-exame', modulo: 'Empresa exames', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-11', path: '/g/cadastro/aso-periodicidade', modulo: 'Periodicidade ASO', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-12', path: '/g/cadastro/dossietipos', modulo: 'Tipos de dossiê', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-13', path: '/g/cadastro/instrutor', modulo: 'Instrutor', prioridade: 'P2', permitirNegado: true },
    { id: 'CAD-14', path: '/g/cadastro/treinamentosgi', modulo: 'Lista treinamentos', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-15', path: '/g/cadastro/padroestreinamento', modulo: 'Padrões treinamento', prioridade: 'P2', permitirNegado: true },
    { id: 'CAD-16', path: '/g/certificado', modulo: 'Certificados', prioridade: 'P2', permitirNegado: true },
    { id: 'CAD-17', path: '/g/cadastro/empresatreinamento', modulo: 'Empresa treinamento', prioridade: 'P2', permitirNegado: true },
    { id: 'CAD-18', path: '/g/cadastro/provas', modulo: 'Provas / simulados', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-19', path: '/g/cadastro/carteirastreinamento', modulo: 'Carteiras treinamento', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-20', path: '/g/cadastro/assinaturacarteira', modulo: 'Assinatura carteira', prioridade: 'P2', permitirNegado: true },

    // ——— Avaliações / performance ———
    { id: 'AVA-01', path: '/g/cadastro/avaliacoes/avaliar', modulo: 'Avaliar', prioridade: 'P1', permitirNegado: true },
    { id: 'AVA-02', path: '/g/cadastro/avaliacoes/avaliacao', modulo: 'Avaliações', prioridade: 'P1', permitirNegado: true },
    { id: 'AVA-03', path: '/g/cadastro/avaliacoes/avaliacaotipo', modulo: 'Tipos avaliação', prioridade: 'P2', permitirNegado: true },
    { id: 'AVA-04', path: '/g/cadastro/avaliacoes/avaliadortipo', modulo: 'Tipos avaliador', prioridade: 'P2', permitirNegado: true },
    { id: 'AVA-05', path: '/g/cadastro/avaliacoes/avaliacaotopico', modulo: 'Competências', prioridade: 'P2', permitirNegado: true },
    { id: 'AVA-06', path: '/g/cadastro/avaliacoes/performance/avaliacao', modulo: 'Performance avaliações', prioridade: 'P2', permitirNegado: true },

    // ——— Customizações / config ———
    { id: 'CFG-01', path: '/g/administracao/aprovacao-extra-config', modulo: 'Aprovação Extra', prioridade: 'P0', permitirNegado: true },
    { id: 'CFG-02', path: '/g/configuracoes/whatsapp', modulo: 'WhatsApp config', prioridade: 'P0', permitirNegado: true },
    { id: 'CFG-03', path: '/g/configuracoes/notificacoes', modulo: 'Notificações', prioridade: 'P1', permitirNegado: true },
    { id: 'CFG-04', path: '/g/administracao/gestor-aprovacao-config', modulo: 'Gestor aprovação', prioridade: 'P2', permitirNegado: true },

    // ——— Administração ———
    { id: 'ADMZ-01', path: '/g/administracao/clientes', modulo: 'Clientes', prioridade: 'P1', permitirNegado: true },
    { id: 'ADMZ-02', path: '/g/administracao/fornecedor', modulo: 'Fornecedores', prioridade: 'P1', permitirNegado: true },
    { id: 'ADMZ-03', path: '/g/administracao/documentoslegais/contrato', modulo: 'Docs contrato', prioridade: 'P1', permitirNegado: true },
    { id: 'ADMZ-04', path: '/g/administracao/documentoslegais/empresa', modulo: 'Docs empresa', prioridade: 'P1', permitirNegado: true },
    { id: 'ADMZ-05', path: '/g/administracao/documentoslegais/ssma', modulo: 'Docs SSMA', prioridade: 'P1', permitirNegado: true },
    { id: 'ADMZ-06', path: '/g/administracao/documentoslegais/tipodocumento', modulo: 'Tipos documento', prioridade: 'P2', permitirNegado: true },
    { id: 'ADMZ-07', path: '/g/administracao/documentoslegais/formacontrato', modulo: 'Formas contrato', prioridade: 'P2', permitirNegado: true },
    { id: 'ADMZ-08', path: '/g/administracao/carta-oferta-template', modulo: 'Carta oferta template', prioridade: 'P1', permitirNegado: true },
    { id: 'ADMZ-09', path: '/g/administracao/atareuniao', modulo: 'Ata reunião', prioridade: 'P1', permitirNegado: true },
    { id: 'ADMZ-10', path: '/g/administracao/aniversariantes', modulo: 'Aniversariantes', prioridade: 'P2', permitirNegado: true },
    { id: 'ADMZ-11', path: '/g/administracao/planejamentodiario', modulo: 'Planejamento diário', prioridade: 'P2', permitirNegado: true },
    { id: 'ADMZ-12', path: '/g/administracao/documento-assinatura', modulo: 'Documento assinatura', prioridade: 'P1', permitirNegado: true },
    { id: 'ADMZ-13', path: '/g/administracao/documentoslegais/tiposervico', modulo: 'Tipos serviço', prioridade: 'P2', permitirNegado: true },
    { id: 'ADMZ-14', path: '/g/administracao/pesquisaclima', modulo: 'Pesquisa clima', prioridade: 'P2', permitirNegado: true },

    // ——— Treinamento operacional ———
    { id: 'TRE-01', path: '/g/portaria', modulo: 'Portaria', prioridade: 'P1', permitirNegado: true },
    { id: 'TRE-02', path: '/g/treinamento', modulo: 'Treinamento', prioridade: 'P0' },
    { id: 'TRE-03', path: '/g/treinamento/import', modulo: 'Importação treinamento', prioridade: 'P2', permitirNegado: true },
    { id: 'TRE-04', path: '/g/certificado', modulo: 'Emissão certificados', prioridade: 'P2', permitirNegado: true },
    { id: 'TRE-05', path: '/g/treinamento/vencimentos', modulo: 'Vencimentos treinamento', prioridade: 'P2', permitirNegado: true },
    { id: 'TRE-06', path: '/g/treinamento/proximovencimento', modulo: 'Próximo vencimento', prioridade: 'P2', permitirNegado: true },
    { id: 'TRE-07', path: '/g/cadastro/treinamentoindustria', modulo: 'Treinamento indústria', prioridade: 'P2', permitirNegado: true },
    { id: 'TRE-08', path: '/g/cadastro/etiquetasbloqueio', modulo: 'Etiquetas bloqueio', prioridade: 'P2', permitirNegado: true },

    // ——— Cloud / chamados / ocorrências ———
    { id: 'CLD-01', path: '/g/cloud', modulo: 'Cloud', prioridade: 'P1', permitirNegado: true },
    { id: 'CLD-02', path: '/g/clouds/cadastro', modulo: 'Cloud cadastro', prioridade: 'P2', permitirNegado: true },
    { id: 'CLD-03', path: '/g/clouds/configuracoes', modulo: 'Cloud config', prioridade: 'P2', permitirNegado: true },
    { id: 'OPS-01', path: '/g/ocorrencia', modulo: 'Ocorrências', prioridade: 'P0' },
    { id: 'OPS-02', path: '/g/bp-chamados', modulo: 'Chamados', prioridade: 'P1', permitirNegado: true },
    { id: 'OPS-03', path: '/g/galeria', modulo: 'Galeria', prioridade: 'P2', permitirNegado: true },
    { id: 'OPS-04', path: '/g/weekly-report', modulo: 'Weekly report', prioridade: 'P2', permitirNegado: true },
    { id: 'OPS-05', path: '/g/testemunhal', modulo: 'Testemunhal', prioridade: 'P2', permitirNegado: true },

    // ——— Cadastros complementares ———
    { id: 'CAD-21', path: '/g/cadastro/tipocih', modulo: 'Tipos CIH', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-22', path: '/g/cadastro/pcmso', modulo: 'PCMSO', prioridade: 'P2', permitirNegado: true },
    { id: 'CAD-23', path: '/g/cadastro/empresa-temporaria', modulo: 'Empresa temporária', prioridade: 'P2', permitirNegado: true },
    { id: 'CAD-24', path: '/g/papeis', modulo: 'Grupos de usuários', prioridade: 'P1', permitirNegado: true },
    { id: 'CAD-25', path: '/g/habilidades', modulo: 'Habilidades', prioridade: 'P2', permitirNegado: true },
    { id: 'CAD-26', path: '/g/admissao/tipos_dependentes', modulo: 'Tipos dependentes', prioridade: 'P2', permitirNegado: true },
    { id: 'CAD-27', path: '/g/periodos-aquisitivos', modulo: 'Períodos aquisitivos', prioridade: 'P2', permitirNegado: true },
    { id: 'CAD-28', path: '/g/planejamento/requisicao-vaga/configurar-campos', modulo: 'Campos requisição vaga', prioridade: 'P1', permitirNegado: true },

    // ——— Avaliações performance (suite completa) ———
    { id: 'AVA-07', path: '/g/cadastro/avaliacoes/performance/avaliar', modulo: 'Performance avaliar', prioridade: 'P2', permitirNegado: true },
    { id: 'AVA-08', path: '/g/cadastro/avaliacoes/performance/avaliacaotipo', modulo: 'Performance tipos', prioridade: 'P2', permitirNegado: true },
    { id: 'AVA-09', path: '/g/cadastro/avaliacoes/performance/avaliadortipo', modulo: 'Performance avaliadores tipo', prioridade: 'P2', permitirNegado: true },
    { id: 'AVA-10', path: '/g/cadastro/avaliacoes/performance/avaliacaotopico', modulo: 'Performance competências', prioridade: 'P2', permitirNegado: true },
    { id: 'AVA-11', path: '/g/cadastro/avaliacoes/avaliadores', modulo: 'Avaliadores', prioridade: 'P2', permitirNegado: true },

    // ——— Controle de ponto ———
    { id: 'PTO-01', path: '/g/controle-ponto/ponto-eletronico', modulo: 'Ponto eletrônico', prioridade: 'P1', permitirNegado: true },
    { id: 'PTO-02', path: '/g/controle-ponto/folha-ponto', modulo: 'Folha ponto', prioridade: 'P1', permitirNegado: true },
    { id: 'PTO-03', path: '/g/controle-ponto/escalas', modulo: 'Escalas', prioridade: 'P2', permitirNegado: true },
    { id: 'PTO-04', path: '/g/controle-ponto/feriados', modulo: 'Feriados', prioridade: 'P2', permitirNegado: true },
    { id: 'PTO-05', path: '/g/controle-ponto/configuracoes', modulo: 'Config ponto', prioridade: 'P2', permitirNegado: true },
    { id: 'PTO-06', path: '/g/controle-ponto/perimetros', modulo: 'Perímetros', prioridade: 'P2', permitirNegado: true },
    { id: 'PTO-07', path: '/g/controle-ponto/ajustar-jornadas', modulo: 'Ajustar jornadas', prioridade: 'P2', permitirNegado: true },
    { id: 'PTO-08', path: '/g/controle-ponto/folha-manual', modulo: 'Folha manual', prioridade: 'P2', permitirNegado: true },
    { id: 'PTO-09', path: '/g/controle-ponto/ocorrencias_jornadas', modulo: 'Ocorrências jornadas', prioridade: 'P2', permitirNegado: true },

    // ——— Relatórios ———
    { id: 'REL-01', path: '/g/relatorios/vencimentoasos', modulo: 'Vencimento ASOs', prioridade: 'P1', permitirNegado: true },
    { id: 'REL-02', path: '/g/relatorios/vencimento-treinamento', modulo: 'Rel. treinamentos', prioridade: 'P1', permitirNegado: true },
    { id: 'REL-03', path: '/g/relatorios/ferias', modulo: 'Rel. férias', prioridade: 'P1', permitirNegado: true },
    { id: 'REL-04', path: '/g/relatorios/vencimento-ferias', modulo: 'Vencimento férias', prioridade: 'P1', permitirNegado: true },
    { id: 'REL-05', path: '/g/relatorios/medidasadministrativas', modulo: 'Medidas administrativas', prioridade: 'P2', permitirNegado: true },
    { id: 'REL-06', path: '/g/relatorios/centrodecusto', modulo: 'Rel. centro custo', prioridade: 'P1', permitirNegado: true },
    { id: 'REL-07', path: '/g/relatorios/efetivo', modulo: 'Efetivo', prioridade: 'P1', permitirNegado: true },
    { id: 'REL-08', path: '/g/relatorios/avaliacao-de-experiencia', modulo: 'Avaliação experiência', prioridade: 'P2', permitirNegado: true },
    { id: 'REL-09', path: '/g/relatorios/aniversariantes', modulo: 'Rel. aniversariantes', prioridade: 'P2', permitirNegado: true },
    { id: 'REL-10', path: '/g/relatorios/controleusuarios', modulo: 'Controle usuários', prioridade: 'P2', permitirNegado: true },
    { id: 'REL-11', path: '/g/relatorios/nps', modulo: 'NPS', prioridade: 'P2', permitirNegado: true },
    { id: 'REL-12', path: '/g/relatorios/tipos-exames', modulo: 'Tipos exames', prioridade: 'P2', permitirNegado: true },

    // ——— Financeiro ———
    { id: 'FIN-01', path: '/g/plano-conta', modulo: 'Plano de contas', prioridade: 'P2', permitirNegado: true },
    { id: 'FIN-02', path: '/g/classificacao-plano-conta', modulo: 'Classificação plano conta', prioridade: 'P2', permitirNegado: true },
    { id: 'FIN-03', path: '/g/fluxo-caixa', modulo: 'Fluxo de caixa', prioridade: 'P2', permitirNegado: true },
    { id: 'FIN-04', path: '/g/formas-pagamento', modulo: 'Formas de pagamento', prioridade: 'P2', permitirNegado: true },
];

/** Rotas tocadas pelo hardening IDOR/BOLA. */
export const ROTAS_SEGURANCA_REGRESSAO: RotaSmoke[] = [
    { id: 'SEC-01', path: '/g/usuarios', modulo: 'Usuários (IDOR)', prioridade: 'P0', permitirNegado: true },
    { id: 'SEC-02', path: '/g/cadastro/centrocusto', modulo: 'Centro custo (filial)', prioridade: 'P0' },
    { id: 'SEC-03', path: '/g/cadastro/vagas-abertas', modulo: 'Vagas abertas / portal', prioridade: 'P1', permitirNegado: true },
    { id: 'SEC-04', path: '/g/cadastro/documentos-preadmissao', modulo: 'Docs pré-admissão', prioridade: 'P1', permitirNegado: true },
];

export function rotasPorPrioridade(...niveis: Array<RotaSmoke['prioridade']>): RotaSmoke[] {
    return ROTAS_REGRESSAO.filter((r) => niveis.includes(r.prioridade));
}

export function todasRotasRegressao(): RotaSmoke[] {
    return ROTAS_REGRESSAO;
}

export function anotarSkipPermissao(id: string, path: string): void {
    test.info().annotations.push({
        type: 'note',
        description: `${id} ${path}: sem permissão na sessão atual (aceitável no smoke)`,
    });
}
