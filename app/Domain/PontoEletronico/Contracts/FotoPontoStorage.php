<?php

declare(strict_types=1);

namespace App\Domain\PontoEletronico\Contracts;

use App\Domain\PontoEletronico\ValueObjects\FotoPontoBase64;

interface FotoPontoStorage
{
    public function salvar(FotoPontoBase64 $foto): string;

    public function excluir(string $nomeArquivo): void;

    public function tamanhoBytes(string $nomeArquivo): int;
}
