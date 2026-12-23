<?php

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * E2-07 — todo model com `empresa_id` tem escopo de empresa pelo `TenantTrait`. O scope antigo
 * `App\Scopes\ScopeEmpresa` não pode voltar (etapa 5: os 11 models que o usavam passaram ao trait).
 * A lista abaixo é o estado de 2026-11-21 e só pode DIMINUIR: model novo com `empresa_id` precisa de
 * escopo; se um model da lista ganhar escopo, tire-o da lista (o teste avisa).
 */
class ModelComEmpresaTemEscopoTest extends TestCase
{
    /**
     * Sem escopo de empresa hoje. Muitos são de propósito (ex.: `User`, `Cliente`, `Sistema`, auditoria e
     * credenciais lidas antes do login); a revisão caso a caso fica para as próximas etapas do E2-07.
     */
    private const SEM_ESCOPO = [
        'AcessoPublicoAuditoria', 'AdmissaoAso', 'AniversarianteWhatsappMensagem', 'Arquivo', 'AssinaturaCotaAlertaEnvio',
        'AvaliacaoNotificacao', 'CartaOfertaAceite', 'CarteiraTreinamento', 'Cliente', 'ClienteFilial',
        'DocumentosCurriculosAdmissaoEmpresa', 'DocumentosCurriculosCatAdmissaoEmpresa', 'DossieTipo',
        'EmpresaApiCredencial', 'EmpresaDispositivos', 'EmpresaWhatsappConfig', 'EmpresaWhatsappTemplate',
        'EtiquetaBloqueio', 'Exame', 'ExameRisco', 'GruposChat', 'ImportacaoTreinamento', 'ItensCloud',
        'MensagemChat', 'NpsPergunta', 'NpsResposta', 'Papel', 'ParabensEnviado', 'RecrutamentoHistorico',
        'ResultadoIntegrado', 'SimuladoCandidato', 'Sistema', 'User',
    ];

    public function test_model_com_empresa_id_tem_escopo_de_empresa(): void
    {
        $semEscopo = [];
        $comScopeAntigo = [];
        foreach ($this->models() as $nome => $codigo) {
            if (! str_contains($codigo, "'empresa_id'")) {
                continue;
            }
            $temTenant = (bool) preg_match('/^\s+use [^;]*\bTenantTrait\b/m', $codigo);
            $temAntigo = (bool) preg_match('/^\s*static::addGlobalScope\(new (\\\\App\\\\Scopes\\\\)?ScopeEmpresa\b/m', $codigo)
                && str_contains($codigo, 'App\\Scopes\\ScopeEmpresa');
            if ($temAntigo) {
                $comScopeAntigo[] = $nome;
            }
            if (! $temTenant) {
                $semEscopo[] = $nome;
            }
        }
        sort($semEscopo);

        $this->assertSame([], $comScopeAntigo, 'Use TenantTrait, não o scope antigo App\\Scopes\\ScopeEmpresa.');
        $this->assertSame([], array_values(array_diff($semEscopo, self::SEM_ESCOPO)), 'Model novo com empresa_id sem escopo de empresa (use TenantTrait).');
        $this->assertSame([], array_values(array_diff(self::SEM_ESCOPO, $semEscopo)), 'Model da lista ganhou escopo (ou saiu): tire-o de SEM_ESCOPO.');
    }

    /**
     * E2-07 (etapa 3): o trait se registra em `bootTenantTrait()`. Se voltar a declarar `boot()`, um model
     * com `boot()` próprio sobrepõe o do trait e fica sem escopo e sem observer, sem nenhum aviso.
     */
    public function test_tenant_trait_nao_declara_boot(): void
    {
        $codigo = (string) file_get_contents(dirname(__DIR__, 3).'/app/Tenant/Traits/TenantTrait.php');

        $this->assertStringContainsString('function bootTenantTrait()', $codigo);
        $this->assertDoesNotMatchRegularExpression('/function boot\(\)/', $codigo);
    }

    /** @return array<string, string> nome curto do model => código */
    private function models(): array
    {
        $raiz = dirname(__DIR__, 3).'/app/Models';
        $models = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz, \FilesystemIterator::SKIP_DOTS)) as $arquivo) {
            if ($arquivo->getExtension() === 'php' && ! str_contains($arquivo->getPathname(), '/Concerns/')) {
                $models[$arquivo->getBasename('.php')] = (string) file_get_contents($arquivo->getPathname());
            }
        }

        return $models;
    }
}
