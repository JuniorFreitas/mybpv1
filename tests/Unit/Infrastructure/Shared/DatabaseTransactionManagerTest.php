<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Shared;

use App\Infrastructure\Shared\DatabaseTransactionManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class DatabaseTransactionManagerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tx_probe');
        Schema::create('tx_probe', function (Blueprint $table): void {
            $table->id();
            $table->string('nome');
        });
    }

    #[Test]
    public function faz_commit_quando_callback_conclui_com_sucesso(): void
    {
        $tx = new DatabaseTransactionManager;

        $resultado = $tx->executar(static function (): int {
            DB::table('tx_probe')->insert(['nome' => 'ok']);

            return 123;
        });

        $this->assertSame(123, $resultado);
        $this->assertSame(1, DB::table('tx_probe')->count());
    }

    #[Test]
    public function faz_rollback_quando_callback_lanca_excecao(): void
    {
        $tx = new DatabaseTransactionManager;

        try {
            $tx->executar(static function (): void {
                DB::table('tx_probe')->insert(['nome' => 'descartar']);
                throw new RuntimeException('falha simulada');
            });
            $this->fail('Deveria ter relançado RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertSame('falha simulada', $e->getMessage());
        }

        $this->assertSame(0, DB::table('tx_probe')->count());
    }
}
