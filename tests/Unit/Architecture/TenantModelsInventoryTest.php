<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\Attributes\Test;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * Guardrail multi-tenant para Models:
 * 1. Nenhum model pode importar o scope legado App\Scopes\ScopeEmpresa.
 * 2. Todo model com referência a empresa_id deve usar TenantTrait/ScopeEmpresa
 *    ou estar explicitamente catalogado na lista auditada (pendências/regras próprias).
 */
class TenantModelsInventoryTest extends TestCase
{
    /**
     * Models com coluna/atributo empresa_id sem TenantTrait/ScopeEmpresa global,
     * auditados por categoria para acompanhamento nas próximas ondas.
     *
     * @var list<string>
     */
    private const MODELS_SEM_SCOPE_AUDITADOS = [
        // Autenticação, RBAC e Credenciais API (regras próprias de master/login/OAuth2)
        'EmpresaApiCredencial.php',
        'EmpresaDispositivos.php',
        'Papel.php',
        'User.php',
        // Anexos (isolamento controlado pelo Bounded Context Anexo / Arquivo::pertenceAEmpresa)
        'Arquivo.php',
        // Auditoria, logs, filas e notificações
        'AcessoPublicoAuditoria.php',
        'AniversarianteWhatsappMensagem.php',
        'AssinaturaCotaAlertaEnvio.php',
        'AvaliacaoNotificacao.php',
        'ParabensEnviado.php',
        'RecrutamentoHistorico.php',
        // Configurações/catálogos com regras híbridas (global + empresa) ou escopo via agregado pai (Ondas 2-6)
        'AdmissaoAso.php',
        'CartaOfertaAceite.php',
        'CarteiraTreinamento.php',
        'ClienteFilial.php',
        'DocumentosCurriculosAdmissaoEmpresa.php',
        'DocumentosCurriculosCatAdmissaoEmpresa.php',
        'DossieTipo.php',
        'EmpresaWhatsappConfig.php',
        'EmpresaWhatsappTemplate.php',
        'EtiquetaBloqueio.php',
        'Exame.php',
        'ExameRisco.php',
        'GruposChat.php',
        'ItensCloud.php',
        'MensagemChat.php',
        'NpsPergunta.php',
        'NpsResposta.php',
        'ResultadoIntegrado.php',
        'SimuladoCandidato.php',
    ];

    #[Test]
    public function nenhum_model_importa_scope_empresa_legado(): void
    {
        $violacoes = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Models')));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $conteudo = (string) file_get_contents($file->getPathname());
            if (str_contains($conteudo, 'App\\Scopes\\ScopeEmpresa')) {
                $violacoes[] = ltrim(str_replace(base_path(), '', $file->getPathname()), DIRECTORY_SEPARATOR);
            }
        }

        $this->assertSame([], $violacoes, "Models ainda importando App\\Scopes\\ScopeEmpresa:\n".implode("\n", $violacoes));
    }

    #[Test]
    public function todo_model_com_empresa_id_usa_scope_ou_consta_na_lista_auditada(): void
    {
        $semScope = [];

        foreach (glob(app_path('Models/*.php')) ?: [] as $fullPath) {
            $conteudo = (string) file_get_contents($fullPath);
            if (
                ! str_contains($conteudo, 'extends Model')
                && ! str_contains($conteudo, 'extends Authenticatable')
                && ! str_contains($conteudo, 'extends Pivot')
            ) {
                continue;
            }

            $codigo = $this->removerComentarios($conteudo);
            $temTenantTrait = str_contains($codigo, 'TenantTrait');
            $temScopeEmpresa = str_contains($codigo, 'ScopeEmpresa') || str_contains($codigo, 'scopeCliente');
            $temEmpresaId = str_contains($codigo, "'empresa_id'") || str_contains($codigo, '"empresa_id"');

            if (! $temTenantTrait && ! $temScopeEmpresa && $temEmpresaId) {
                $semScope[] = basename($fullPath);
            }
        }

        sort($semScope);
        $esperados = self::MODELS_SEM_SCOPE_AUDITADOS;
        sort($esperados);

        $novosNaoAuditados = array_values(array_diff($semScope, $esperados));
        $jaResolvidos = array_values(array_diff($esperados, $semScope));

        $this->assertSame(
            [],
            $novosNaoAuditados,
            'Novos models com empresa_id sem TenantTrait/ScopeEmpresa: '.implode(', ', $novosNaoAuditados)
        );
        $this->assertSame(
            [],
            $jaResolvidos,
            'Atualize MODELS_SEM_SCOPE_AUDITADOS removendo models que já receberam escopo: '.implode(', ', $jaResolvidos)
        );
    }

    private function removerComentarios(string $codigo): string
    {
        $tokens = token_get_all($codigo);
        $limpo = '';

        foreach ($tokens as $token) {
            if (is_array($token)) {
                if (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }
                $limpo .= $token[1];
            } else {
                $limpo .= $token;
            }
        }

        return $limpo;
    }
}
