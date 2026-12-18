<?php

namespace Tests\Unit\Upgrade\Laravel13;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * O Laravel 13 passou a restringir classes desserializadas do cache via
 * `cache.serializable_classes`. O sistema guarda models e coleções no cache,
 * então elas precisam voltar como objetos e não como __PHP_Incomplete_Class.
 */
class CacheSerializacaoModelTest extends TestCase
{
    private string $diretorio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->diretorio = storage_path('framework/testing/cache-l13-' . uniqid());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->diretorio);

        parent::tearDown();
    }

    #[Test]
    public function model_gravado_no_cache_volta_como_model(): void
    {
        $store = Cache::build(['driver' => 'file', 'path' => $this->diretorio]);
        $tag = new Tag(['nome' => 'Upgrade', 'empresa_id' => 7]);

        $store->put('tag_l13', $tag, 60);
        $lido = $store->get('tag_l13');

        $this->assertInstanceOf(Tag::class, $lido);
        $this->assertSame('Upgrade', $lido->nome);
        $this->assertSame(7, $lido->empresa_id);
    }

    #[Test]
    public function colecao_de_models_gravada_no_cache_volta_como_colecao(): void
    {
        $store = Cache::build(['driver' => 'file', 'path' => $this->diretorio]);
        $colecao = new Collection([
            new Tag(['nome' => 'A', 'empresa_id' => 1]),
            new Tag(['nome' => 'B', 'empresa_id' => 1]),
        ]);

        $store->put('tags_l13', $colecao, 60);
        $lida = $store->get('tags_l13');

        $this->assertInstanceOf(Collection::class, $lida);
        $this->assertContainsOnlyInstancesOf(Tag::class, $lida);
        $this->assertSame(['A', 'B'], $lida->pluck('nome')->all());
    }
}
