<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\SaudeOcupacional;

use App\Domain\SaudeOcupacional\Enums\UnidadePeriodicidadeAso;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\SaudeOcupacional\EloquentPeriodicidadeAsoResolver;
use App\Models\ExameTipo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentPeriodicidadeAsoResolverTest extends TestCase
{
    private EloquentPeriodicidadeAsoResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();

        Schema::dropIfExists('empresas_exame_tipos_periodicidades');
        Schema::dropIfExists('exame_tipos');

        Schema::create('exame_tipos', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('empresas_exame_tipos_periodicidades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('exame_tipo_id');
            $table->string('unidade');
            $table->unsignedInteger('valor');
            $table->timestamps();
        });

        $this->resolver = new EloquentPeriodicidadeAsoResolver;
    }

    #[Test]
    public function resolve_padrao_demissional_e_custom_isolado_por_tenant(): void
    {
        DB::table('exame_tipos')->insert([
            'id' => 1,
            'label' => 'Admissional',
            'ativo' => true,
        ]);
        DB::table('exame_tipos')->insert([
            'id' => 2,
            'label' => ExameTipo::LABEL_DEMISSIONAL,
            'ativo' => true,
        ]);
        DB::table('exame_tipos')->insert([
            'id' => 3,
            'label' => 'Periódico',
            'ativo' => true,
        ]);

        DB::table('empresas_exame_tipos_periodicidades')->insert([
            'empresa_id' => 10,
            'exame_tipo_id' => 3,
            'unidade' => 'dias',
            'valor' => 90,
        ]);
        DB::table('empresas_exame_tipos_periodicidades')->insert([
            'empresa_id' => 20,
            'exame_tipo_id' => 3,
            'unidade' => 'anos',
            'valor' => 2,
        ]);

        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $semTipo = $this->resolver->resolverParaTipo($tenant10, null);
        $this->assertNotNull($semTipo);
        $this->assertSame(UnidadePeriodicidadeAso::ANOS, $semTipo->unidade());
        $this->assertSame(1, $semTipo->valor());

        $this->assertNull($this->resolver->resolverParaTipo($tenant10, 2));

        $admissionalSemConfig = $this->resolver->resolverParaTipo($tenant10, 1);
        $this->assertNotNull($admissionalSemConfig);
        $this->assertSame(1, $admissionalSemConfig->valor());

        $periodico10 = $this->resolver->resolverParaTipo($tenant10, 3);
        $this->assertNotNull($periodico10);
        $this->assertSame(UnidadePeriodicidadeAso::DIAS, $periodico10->unidade());
        $this->assertSame(90, $periodico10->valor());

        $periodico20 = $this->resolver->resolverParaTipo($tenant20, 3);
        $this->assertNotNull($periodico20);
        $this->assertSame(UnidadePeriodicidadeAso::ANOS, $periodico20->unidade());
        $this->assertSame(2, $periodico20->valor());
    }
}
