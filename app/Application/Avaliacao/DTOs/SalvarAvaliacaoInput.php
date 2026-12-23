<?php

declare(strict_types=1);

namespace App\Application\Avaliacao\DTOs;

final readonly class SalvarAvaliacaoInput
{
    /**
     * Campos explicitamente permitidos para persistência de Avaliação.
     * empresa_id é deliberadamente excluído para impedir mass-assignment cross-tenant.
     */
    private const CAMPOS_PERMITIDOS = [
        'titulo',
        'ano_avaliacao',
        'avaliacao_tipo_id',
        'data_inicio_prazo',
        'data_fim_prazo',
        'status',
        'ativo',
        'auto_avaliacao',
        'fluxo',
        'tipo_pj',
        'mostrar_notas_avaliador_final',
    ];

    /**
     * @param  array<string, mixed>  $atributos
     */
    public function __construct(public array $atributos) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function fromArray(array $dados): self
    {
        $filtrados = [];

        foreach (self::CAMPOS_PERMITIDOS as $campo) {
            if (array_key_exists($campo, $dados)) {
                $filtrados[$campo] = $dados[$campo];
            }
        }

        $filtrados['mostrar_notas_avaliador_final'] = (bool) ($dados['mostrar_notas_avaliador_final'] ?? false);

        return new self($filtrados);
    }

    public function status(): ?string
    {
        if (! array_key_exists('status', $this->atributos) || $this->atributos['status'] === null) {
            return null;
        }

        return (string) $this->atributos['status'];
    }

    /**
     * @return array<string, mixed>
     */
    public function comStatus(?string $status): array
    {
        $atributos = $this->atributos;

        if ($status !== null) {
            $atributos['status'] = $status;
        }

        return $atributos;
    }
}
