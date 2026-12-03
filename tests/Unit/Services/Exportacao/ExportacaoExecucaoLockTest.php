<?php

namespace Tests\Unit\Services\Exportacao;

use App\Services\Exportacao\ExportacaoExecucaoLock;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\TestCase;

class ExportacaoExecucaoLockTest extends TestCase
{
    private ExportacaoExecucaoLock $lock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lock = new ExportacaoExecucaoLock(new Repository(new ArrayStore()));
    }

    public function test_primeira_tentativa_adquire_o_lock(): void
    {
        $this->assertNotNull($this->lock->tentar('1:arquivo.xlsx', 600));
    }

    public function test_segunda_tentativa_com_a_mesma_chave_e_bloqueada(): void
    {
        $this->lock->tentar('1:arquivo.xlsx', 600);

        $this->assertNull($this->lock->tentar('1:arquivo.xlsx', 600));
    }

    public function test_chaves_diferentes_nao_se_bloqueiam(): void
    {
        $this->lock->tentar('1:arquivo.xlsx', 600);

        $this->assertNotNull($this->lock->tentar('1:outro.xlsx', 600));
    }

    public function test_lock_liberado_pode_ser_adquirido_de_novo(): void
    {
        $primeiro = $this->lock->tentar('1:arquivo.xlsx', 600);
        $primeiro->release();

        $this->assertNotNull($this->lock->tentar('1:arquivo.xlsx', 600));
    }
}
