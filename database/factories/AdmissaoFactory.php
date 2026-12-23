<?php

namespace Database\Factories;

use App\Models\Admissao;
use Illuminate\Database\Eloquent\Model;

/**
 * E2-05 — Admissão de um colaborador (feedback → currículo → usuário são criados juntos).
 *
 *     $admissao = AdmissaoFactory::new()->daEmpresa($empresa)->create();
 *
 * Salário no formato brasileiro (`2.500,00`): o mutator `setSalarioAttribute` tira os pontos e troca a
 * vírgula; `2500.00` viraria 250000.
 *
 * @extends FabricaBase<Admissao>
 */
class AdmissaoFactory extends FabricaBase
{
    protected $model = Admissao::class;

    public function definition(): array
    {
        return [
            'feedback_id' => FeedbackCurriculoFactory::new(),
            'status' => Admissao::STATUS_ADMISSAO_ADMITIDO,
            'tipo_admissao' => Admissao::TIPO_ADMISSAO_FIXO,
            'data_admissao' => $this->faker->dateTimeBetween('-3 years', '-1 month')->format('Y-m-d'),
            'cargo' => 'Auxiliar Administrativo',
            'funcao' => 'Auxiliar Administrativo',
            'salario' => '2.500,00',
            'matricula' => (string) $this->faker->unique()->numberBetween(1000, 999999),
            'filial' => false,
            'usa_lentes_corretivas' => false,
        ];
    }

    public function daEmpresa(Model|int $empresa): static
    {
        return $this->state(['feedback_id' => FeedbackCurriculoFactory::new()->daEmpresa($empresa)]);
    }

    public function demitido(): static
    {
        return $this->state(['status' => Admissao::STATUS_DEMITIDO]);
    }
}
