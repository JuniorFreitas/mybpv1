<?php

declare(strict_types=1);

namespace App\Infrastructure\PontoEletronico;

use App\Domain\PontoEletronico\Contracts\FotoPontoStorage;
use App\Domain\PontoEletronico\ValueObjects\FotoPontoBase64;
use App\Models\Arquivo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class LaravelFotoPontoStorage implements FotoPontoStorage
{
    public function salvar(FotoPontoBase64 $foto): string
    {
        $nomeArquivo = Str::random(40).'.'.$foto->extensao();
        Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->put($nomeArquivo, $foto->conteudoBinario());

        return $nomeArquivo;
    }

    public function excluir(string $nomeArquivo): void
    {
        if ($nomeArquivo === '') {
            return;
        }

        $disk = Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO);
        if ($disk->exists($nomeArquivo)) {
            $disk->delete($nomeArquivo);
        }
    }

    public function tamanhoBytes(string $nomeArquivo): int
    {
        return (int) Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->size($nomeArquivo);
    }
}
