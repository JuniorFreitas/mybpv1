<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Cih;

use App\Domain\Cih\Exceptions\TipoCihNaoEncontradoException;
use App\Domain\Cih\ValueObjects\LabelTipoCih;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Cih\EloquentTipoCihRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentTipoCihRepositoryTest extends TestCase
{
    private EloquentTipoCihRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();

        Schema::dropIfExists('cih_tags');
        Schema::create('cih_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('label');
            $table->boolean('ativo')->default(true);
            $table->boolean('anexo_obrigatorio')->default(false);
            $table->timestamps();
        });

        $this->repository = new EloquentTipoCihRepository;
    }

    #[Test]
    public function cria_atualiza_verifica_duplicidade_e_alterna_isolado_por_tenant(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $criado10 = $this->repository->criar($tenant10, LabelTipoCih::fromString('Hora Extra'), true);
        $criado20 = $this->repository->criar($tenant20, LabelTipoCih::fromString('Hora Extra'), false);

        $this->assertTrue($this->repository->existeLabelNoTenant($tenant10, LabelTipoCih::fromString('Hora Extra')));
        $this->assertFalse($this->repository->existeLabelNoTenant($tenant10, LabelTipoCih::fromString('Hora Extra'), $criado10->id()));
        $this->assertTrue($this->repository->existeLabelNoTenant($tenant20, LabelTipoCih::fromString('Hora Extra')));

        $atualizado10 = $this->repository->atualizar(
            $tenant10,
            $criado10->id(),
            LabelTipoCih::fromString('Hora Extra Noturna'),
            false
        );
        $this->assertSame('Hora Extra Noturna', $atualizado10->label()->valor());
        $this->assertFalse($atualizado10->anexoObrigatorio());
        $this->assertSame('Hora Extra', DB::table('cih_tags')->where('id', $criado20->id())->value('label'));

        $alternado10 = $this->repository->alternarAtivo($tenant10, $criado10->id());
        $this->assertFalse($alternado10->ativo());
        $this->assertTrue((bool) DB::table('cih_tags')->where('id', $criado20->id())->value('ativo'));
    }

    #[Test]
    public function bloqueia_atualizar_e_alternar_registro_de_outro_tenant(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $criado20 = $this->repository->criar($tenant20, LabelTipoCih::fromString('Falta'), false);

        try {
            $this->repository->atualizar($tenant10, $criado20->id(), LabelTipoCih::fromString('Outro'));
            $this->fail('Esperava TipoCihNaoEncontradoException ao atualizar registro de outro tenant.');
        } catch (TipoCihNaoEncontradoException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->expectException(TipoCihNaoEncontradoException::class);
        $this->repository->alternarAtivo($tenant10, $criado20->id());
    }
}
