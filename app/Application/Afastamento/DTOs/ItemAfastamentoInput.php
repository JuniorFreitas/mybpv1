<?php

declare(strict_types=1);

namespace App\Application\Afastamento\DTOs;

final readonly class ItemAfastamentoInput
{
    /**
     * @param  list<array<string, mixed>>  $anexos
     * @param  list<int>  $anexosDel
     */
    public function __construct(
        public ?int $id,
        public ?int $feedbackId,
        public bool $novo,
        public string $motivo,
        public string $periodo,
        public ?string $observacao,
        public array $anexos = [],
        public array $anexosDel = [],
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function fromArray(array $dados): self
    {
        $id = isset($dados['id']) && is_numeric($dados['id']) ? (int) $dados['id'] : null;
        $feedbackId = isset($dados['feedback_id']) && is_numeric($dados['feedback_id'])
            ? (int) $dados['feedback_id']
            : null;
        $novo = array_key_exists('novo', $dados) && filter_var($dados['novo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== false && $dados['novo'] !== null && $dados['novo'] !== '';
        $motivo = isset($dados['motivo']) ? (string) $dados['motivo'] : '';
        $periodo = isset($dados['periodo']) ? (string) $dados['periodo'] : '';
        $observacao = array_key_exists('observacao', $dados) && $dados['observacao'] !== null
            ? (string) $dados['observacao']
            : null;

        $anexos = [];
        if (isset($dados['anexos']) && is_array($dados['anexos'])) {
            foreach ($dados['anexos'] as $anexo) {
                if (is_array($anexo)) {
                    $anexos[] = $anexo;
                }
            }
        }

        $anexosDel = [];
        if (isset($dados['anexosDel']) && is_array($dados['anexosDel'])) {
            foreach ($dados['anexosDel'] as $anexoId) {
                if (is_numeric($anexoId) && (int) $anexoId > 0) {
                    $anexosDel[] = (int) $anexoId;
                }
            }
        }

        return new self(
            id: $id,
            feedbackId: $feedbackId,
            novo: $novo,
            motivo: $motivo,
            periodo: $periodo,
            observacao: $observacao,
            anexos: $anexos,
            anexosDel: $anexosDel,
        );
    }
}
