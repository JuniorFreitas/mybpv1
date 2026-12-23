<?php

declare(strict_types=1);

namespace App\Domain\PontoEletronico\ValueObjects;

use App\Domain\PontoEletronico\Exceptions\FotoPontoInvalidaException;

final readonly class FotoPontoBase64
{
    public const MAX_BYTES_PADRAO = 5_242_880;

    private const MIME_PERMITIDOS = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    private function __construct(
        private string $extensao,
        private string $conteudoBinario,
        private string $mimeType,
    ) {}

    public static function fromDataUri(string $dataUri, int $maxBytes = self::MAX_BYTES_PADRAO): self
    {
        if (preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/s', $dataUri, $matches) !== 1) {
            throw new FotoPontoInvalidaException('Formato de imagem inválido. Permitidos: JPG, PNG ou WEBP.');
        }

        $extensao = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $binario = base64_decode($matches[2], true);

        if ($binario === false || $binario === '' || strlen($binario) > $maxBytes) {
            throw new FotoPontoInvalidaException('Imagem inválida ou acima do limite permitido.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeReal = (string) $finfo->buffer($binario);
        if (! in_array($mimeReal, self::MIME_PERMITIDOS, true)) {
            throw new FotoPontoInvalidaException('Conteúdo da imagem inválido.');
        }

        return new self($extensao, $binario, $mimeReal);
    }

    public function extensao(): string
    {
        return $this->extensao;
    }

    public function conteudoBinario(): string
    {
        return $this->conteudoBinario;
    }

    public function mimeType(): string
    {
        return $this->mimeType;
    }

    public function tamanhoBytes(): int
    {
        return strlen($this->conteudoBinario);
    }
}
