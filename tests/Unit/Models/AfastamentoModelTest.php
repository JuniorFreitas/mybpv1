<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Afastamento;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AfastamentoModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);

        Schema::dropIfExists('afastamentos');
        Schema::create('afastamentos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('feedback_id');
            $table->unsignedBigInteger('cadastrado_id')->nullable();
            $table->string('motivo')->nullable();
            $table->date('data_inicio')->nullable();
            $table->date('data_fim')->nullable();
            $table->text('observacao')->nullable();
            $table->timestamps();
        });
    }

    #[Test]
    public function define_tabela_fillable_casts_e_accessors_br(): void
    {
        $model = new Afastamento([
            'feedback_id' => 1,
            'cadastrado_id' => 2,
            'motivo' => 'Férias',
            'data_inicio' => '2026-04-01',
            'data_fim' => '2026-04-10',
        ]);

        $this->assertSame('afastamentos', $model->getTable());
        $this->assertSame('01/04/2026', $model->data_inicio_br);
        $this->assertSame('10/04/2026', $model->data_fim_br);
        $this->assertSame('01/04/2026 até 10/04/2026', $model->periodo);
        $this->assertSame('create', $model->getDescriptionForEvent('create'));
    }

    #[Test]
    public function cria_e_atualiza_preservando_datas_explicitas_ou_via_mutator_periodo(): void
    {
        $criado = Afastamento::create([
            'feedback_id' => 1,
            'cadastrado_id' => 7,
            'motivo' => 'Licença',
            'periodo' => '05/05/2026 até 12/05/2026',
        ]);

        $this->assertSame('2026-05-05', substr((string) $criado->data_inicio, 0, 10));
        $this->assertSame('2026-05-12', substr((string) $criado->data_fim, 0, 10));

        $criado->fill([
            'data_inicio' => '2026-06-01',
            'data_fim' => '2026-06-03',
        ])->save();

        $recarregado = Afastamento::findOrFail($criado->id);
        $this->assertSame('01/06/2026 até 03/06/2026', $recarregado->periodo);
    }

    #[Test]
    public function cobre_relacao_feedback_tap_activity_e_preenchimento_de_cadastrado_id_autenticado(): void
    {
        $user = new User;
        $user->forceFill(['id' => 55, 'empresa_id' => 10]);
        Auth::setUser($user);

        $semDatas = new Afastamento(['feedback_id' => 1, 'motivo' => 'Teste']);
        $this->assertNull($semDatas->data_inicio_br);
        $this->assertNull($semDatas->data_fim_br);
        $this->assertSame('feedback_id', $semDatas->Feedback()->getLocalKeyName());

        $activity = new Activity;
        $semDatas->tapActivity($activity, 'created');
        $this->assertSame('', $activity->descricao);

        $criado = Afastamento::create([
            'feedback_id' => 1,
            'motivo' => 'Licença',
            'periodo' => '01/07/2026 até 05/07/2026',
        ]);
        $this->assertSame(55, (int) $criado->cadastrado_id);

        Auth::logout();
    }
}
