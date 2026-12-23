<?php

declare(strict_types=1);

namespace App\Domain\Treinamento\ValueObjects;

use App\Domain\Treinamento\Exceptions\PadraoTreinamentoInvalidoException;

final readonly class DadosPadraoTreinamento
{
    /**
     * @param  list<LotacaoPadraoTreinamento>  $lotacoes
     * @param  list<int>  $vencimentoIds
     */
    private function __construct(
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
     * @param  array<int, mixed>  $lotacoesRaw
     * @param  array<int, mixed>  $vencimentoIdsRaw
     */
    public static function criar(
        string $nome,
        bool $ativo,
        bool $temCarteira,
        ?int $carteiraId,
        bool $temEtiquetaBloqueio,
        ?int $etiquetaId,
        array $lotacoesRaw,
        array $vencimentoIdsRaw,
    ): self {
        $nomeLimpo = trim($nome);
        if ($nomeLimpo === '' || mb_strlen($nomeLimpo) > 255) {
            throw new PadraoTreinamentoInvalidoException(
                'Informe um nome válido (até 255 caracteres).',
                'nome',
            );
        }

        if ($temCarteira && ($carteiraId === null || $carteiraId <= 0)) {
            throw new PadraoTreinamentoInvalidoException(
                'Selecione a carteira quando "Usa carteira" estiver ativo.',
                'carteira_treinamento_id',
            );
        }
        $carteiraFinal = $temCarteira ? $carteiraId : null;

        if ($temEtiquetaBloqueio && ($etiquetaId === null || $etiquetaId <= 0)) {
            throw new PadraoTreinamentoInvalidoException(
                'Selecione a etiqueta quando "Usa etiqueta de bloqueio" estiver ativo.',
                'etiqueta_bloqueio_id',
            );
        }
        $etiquetaFinal = $temEtiquetaBloqueio ? $etiquetaId : null;

        if ($lotacoesRaw === []) {
            throw new PadraoTreinamentoInvalidoException(
                'Informe ao menos uma lotação (Matriz e/ou Filial).',
                'lotacoes',
            );
        }

        $lotacoes = [];
        foreach ($lotacoesRaw as $item) {
            if (! is_array($item)) {
                throw new PadraoTreinamentoInvalidoException('Filial inválida na lista de lotações.', 'lotacoes');
            }

            $isMatriz = filter_var($item['is_matriz'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if ($isMatriz) {
                $lotacao = LotacaoPadraoTreinamento::matriz();
            } else {
                $filialId = isset($item['cliente_filial_id']) ? (int) $item['cliente_filial_id'] : 0;
                $lotacao = LotacaoPadraoTreinamento::filial($filialId);
            }

            if (! array_key_exists($lotacao->lotacaoKey, $lotacoes)) {
                $lotacoes[$lotacao->lotacaoKey] = $lotacao;
            }
        }

        $vencimentoIds = [];
        foreach ($vencimentoIdsRaw as $id) {
            $inteiro = (int) $id;
            if ($inteiro > 0) {
                $vencimentoIds[$inteiro] = $inteiro;
            }
        }

        return new self(
            nome: $nomeLimpo,
            ativo: $ativo,
            temCarteira: $temCarteira,
            carteiraTreinamentoId: $carteiraFinal,
            temEtiquetaBloqueio: $temEtiquetaBloqueio,
            etiquetaBloqueioId: $etiquetaFinal,
            lotacoes: array_values($lotacoes),
            vencimentoIds: array_values($vencimentoIds),
        );
    }

    /**
     * @return list<int>
     */
    public function idsFiliais(): array
    {
        $ids = [];
        foreach ($this->lotacoes as $lotacao) {
            if (! $lotacao->isMatriz && $lotacao->clienteFilialId !== null) {
                $ids[] = $lotacao->clienteFilialId;
            }
        }

        return $ids;
    }

    /**
     * @return array<string, mixed>
     */
    public function atributosPersistiveis(): array
    {
        return [
            'nome' => $this->nome,
            'ativo' => $this->ativo,
            'tem_carteira' => $this->temCarteira,
            'carteira_treinamento_id' => $this->carteiraTreinamentoId,
            'tem_etiqueta_bloqueio' => $this->temEtiquetaBloqueio,
            'etiqueta_bloqueio_id' => $this->etiquetaBloqueioId,
        ];
    }
}
