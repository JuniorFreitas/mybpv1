<?php

declare(strict_types=1);

namespace App\Application\Treinamento\DTOs;

final readonly class SalvarPadraoTreinamentoInput
{
    /**
     * @param  array<int, mixed>  $lotacoes
     * @param  array<int, mixed>  $vencimentoIds
     */
    public function __construct(
        public string $nome,
        public bool $ativo,
        public bool $temCarteira,
        public ?int $carteiraTreinamentoId,
        public bool $temEtiquetaBloqueio,
        public ?int $etiquetaBloqueioId,
        public array $lotacoes,
        public array $vencimentoIds,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function fromArray(array $dados): self
    {
        $carteiraRaw = $dados['carteira_treinamento_id'] ?? null;
        $etiquetaRaw = $dados['etiqueta_bloqueio_id'] ?? null;

        return new self(
            nome: (string) ($dados['nome'] ?? ''),
            ativo: array_key_exists('ativo', $dados) ? (bool) $dados['ativo'] : true,
            temCarteira: (bool) ($dados['tem_carteira'] ?? false),
            carteiraTreinamentoId: ($carteiraRaw === null || $carteiraRaw === '') ? null : (int) $carteiraRaw,
            temEtiquetaBloqueio: (bool) ($dados['tem_etiqueta_bloqueio'] ?? false),
            etiquetaBloqueioId: ($etiquetaRaw === null || $etiquetaRaw === '') ? null : (int) $etiquetaRaw,
            lotacoes: is_array($dados['lotacoes'] ?? null) ? $dados['lotacoes'] : [],
            vencimentoIds: is_array($dados['vencimento_ids'] ?? null) ? $dados['vencimento_ids'] : [],
        );
    }
}
