<?php

namespace Database\Factories;

use App\Models\FeedbackCurriculo;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * E2-05 — Participação de um currículo num processo seletivo da empresa (`feedback_curriculos`).
 * A empresa vem do usuário do currículo.
 *
 * Atenção: com um usuário logado, o `EmpresaObserver` (TenantTrait) troca o `empresa_id` pelo da
 * empresa de quem está logado.
 *
 * @extends FabricaBase<FeedbackCurriculo>
 */
class FeedbackCurriculoFactory extends FabricaBase
{
    protected $model = FeedbackCurriculo::class;

    public function definition(): array
    {
        return [
            'curriculo_id' => CurriculoFactory::new(),
            'empresa_id' => fn (array $a) => User::withoutGlobalScopes()->findOrFail($a['curriculo_id'])->empresa_id,
            'selecionado' => 'sim',
            'interesse' => true,
            'contato_realizado' => true,
        ];
    }

    public function daEmpresa(Model|int $empresa): static
    {
        return $this->state(['curriculo_id' => CurriculoFactory::new()->daEmpresa($empresa)]);
    }
}
