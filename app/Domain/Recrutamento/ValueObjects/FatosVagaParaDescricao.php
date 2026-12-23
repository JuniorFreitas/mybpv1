<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\ValueObjects;

final readonly class FatosVagaParaDescricao
{
    public function __construct(
        private ?string $tituloVaga,
        private ?string $cargo,
        private ?string $cbo,
        private ?string $resumoOcupacao,
        private ?string $cidade,
        private ?string $uf,
    ) {}

    /**
     * @return array<string, string>
     */
    public function toArrayFiltrado(): array
    {
        $fatos = [
            'titulo_vaga' => $this->normalizar($this->tituloVaga),
            'cargo' => $this->normalizar($this->cargo),
            'cbo' => $this->normalizar($this->cbo),
            'resumo_ocupacao' => $this->normalizar($this->resumoOcupacao),
            'cidade' => $this->normalizar($this->cidade),
            'uf' => $this->normalizar($this->uf),
        ];

        return array_filter(
            $fatos,
            static fn (?string $valor): bool => $valor !== null,
        );
    }

    private function normalizar(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $limpo = trim($valor);

        return $limpo === '' ? null : $limpo;
    }
}
