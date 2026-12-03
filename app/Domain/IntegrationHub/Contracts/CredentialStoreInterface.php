<?php

namespace App\Domain\IntegrationHub\Contracts;

interface CredentialStoreInterface
{
    /**
     * Grava credenciais de forma write-only e retorna a referência versionada (ex.: caminho SSM).
     */
    public function put(int $tenantId, int $connectionId, int $version, string $username, string $password): string;

    /**
     * Remove uma referência antiga após rotação ou revogação.
     */
    public function delete(string $credentialRef): void;
}
