<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\Attributes\Test;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * Garante as fronteiras de dependência entre camadas DDD/Clean Architecture
 * e exige filtro explícito de tenant quando Infrastructure usa withoutGlobalScopes.
 */
class DddLayerBoundariesTest extends TestCase
{
    /**
     * Zerado na Onda 7: nenhuma classe de Domain importa Models/DB/HTTP/auth.
     */
    private const DOMAIN_ALLOWLIST = [];

    /**
     * Zerado na Onda 7: nenhuma classe de Application importa Models/HTTP/Infrastructure/auth.
     */
    private const APPLICATION_ALLOWLIST = [];

    #[Test]
    public function domain_nao_depende_de_http_models_infra_db_ou_auth(): void
    {
        $proibidos = [
            'App\\Http\\',
            'Illuminate\\Http\\',
            'App\\Models\\',
            'App\\Infrastructure\\',
            'Illuminate\\Support\\Facades\\DB',
            'DB::',
            'auth(',
            'Auth::',
        ];

        $violacoes = $this->verificarCamada('app/Domain', $proibidos, self::DOMAIN_ALLOWLIST);

        $this->assertSame([], $violacoes, implode("\n", $violacoes));
    }

    #[Test]
    public function application_nao_depende_de_http_models_infra_ou_auth(): void
    {
        $proibidos = [
            'App\\Http\\',
            'Illuminate\\Http\\',
            'App\\Models\\',
            'App\\Infrastructure\\',
            'auth(',
            'Auth::',
        ];

        $violacoes = $this->verificarCamada('app/Application', $proibidos, self::APPLICATION_ALLOWLIST);

        $this->assertSame([], $violacoes, implode("\n", $violacoes));
    }

    #[Test]
    public function infrastructure_nao_usa_without_global_scopes_sem_filtro_tenant(): void
    {
        $dir = base_path('app/Infrastructure');
        $violacoes = [];

        foreach ($this->listarArquivosPhp($dir) as $relativePath => $fullPath) {
            $lines = file($fullPath, FILE_IGNORE_NEW_LINES) ?: [];
            foreach ($lines as $index => $line) {
                if (! str_contains($line, 'withoutGlobalScope')) {
                    continue;
                }

                $trimmed = ltrim($line);
                if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*')) {
                    continue;
                }

                $janela = implode("\n", array_slice($lines, $index, 20));
                if (preg_match('/empresa_id|tenantId/i', $janela) !== 1) {
                    $violacoes[] = sprintf(
                        '%s:%d usa withoutGlobalScopes sem filtro explícito de empresa_id/tenantId na sequência.',
                        $relativePath,
                        $index + 1
                    );
                }
            }
        }

        $this->assertSame([], $violacoes, implode("\n", $violacoes));
    }

    #[Test]
    public function nao_existem_pastas_genericas_soltas_em_domain_ou_application(): void
    {
        $this->assertDirectoryDoesNotExist(
            base_path('app/Application/UseCases'),
            'UseCases devem residir dentro de seu Bounded Context (ex.: app/Application/<Contexto>/UseCases).'
        );
        $this->assertDirectoryDoesNotExist(
            base_path('app/Domain/Support'),
            'Utilitários transversais de domínio devem residir em app/Domain/Shared/.'
        );
    }

    /**
     * @param  list<string>  $padroesProibidos
     * @param  list<string>  $allowlist
     * @return list<string>
     */
    private function verificarCamada(string $subpath, array $padroesProibidos, array $allowlist): array
    {
        $violacoes = [];
        $baseDir = base_path($subpath);

        foreach ($this->listarArquivosPhp($baseDir) as $relativePath => $fullPath) {
            if (in_array($relativePath, $allowlist, true)) {
                continue;
            }

            $codigoSemComentarios = $this->removerComentarios((string) file_get_contents($fullPath));
            foreach ($padroesProibidos as $padrao) {
                if (str_contains($codigoSemComentarios, $padrao)) {
                    $violacoes[] = sprintf('%s contém dependência proibida: %s', $relativePath, $padrao);
                }
            }
        }

        return $violacoes;
    }

    /**
     * @return array<string, string> mapa relativePath => fullPath
     */
    private function listarArquivosPhp(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $result = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $fullPath = $file->getPathname();
            $relative = ltrim(str_replace(base_path(), '', $fullPath), DIRECTORY_SEPARATOR);
            $relative = str_replace('\\', '/', $relative);
            $result[$relative] = $fullPath;
        }

        ksort($result);

        return $result;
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
