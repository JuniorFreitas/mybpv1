<?php

declare(strict_types=1);

namespace App\Domain\Cih\ValueObjects;

use App\Domain\Cih\Enums\EtapaAprovacaoCih;
use App\Domain\Cih\Exceptions\DecisaoCihInvalidaException;

final readonly class DecisaoAprovacaoCih
{
    private const MAX_LENGTH = 60;

    private function __construct(
        private EtapaAprovacaoCih $etapa,
        private string $decisao,
        private ?string $observacao,
    ) {}

    public static function fromRaw(
        ?string $statusGestor,
        ?string $obsGestor,
        ?string $respostaRh,
        ?string $obsRh,
    ): self {
        $ehRh = $respostaRh !== null;
        $etapa = $ehRh ? EtapaAprovacaoCih::RH : EtapaAprovacaoCih::GESTOR;
        $decisaoBruta = $ehRh ? $respostaRh : (string) ($statusGestor ?? '');
        $decisaoNormalizada = trim($decisaoBruta);
        $observacao = $ehRh ? $obsRh : $obsGestor;

        if ($decisaoNormalizada === '') {
            throw new DecisaoCihInvalidaException('A decisão da aprovação de CIH é obrigatória.');
        }

        if (mb_strlen($decisaoNormalizada) > self::MAX_LENGTH) {
            throw new DecisaoCihInvalidaException(
                sprintf('A decisão da aprovação de CIH deve ter no máximo %d caracteres.', self::MAX_LENGTH)
            );
        }

        return new self($etapa, $decisaoNormalizada, $observacao);
    }

    public function etapa(): EtapaAprovacaoCih
    {
        return $this->etapa;
    }

    public function decisao(): string
    {
        return $this->decisao;
    }

    public function observacao(): ?string
    {
        return $this->observacao;
    }

    public function ehEtapaGestor(): bool
    {
        return $this->etapa === EtapaAprovacaoCih::GESTOR;
    }

    public function ehEtapaRh(): bool
    {
        return $this->etapa === EtapaAprovacaoCih::RH;
    }
}
