<?php

namespace Tests\Unit\Services\Curriculo;

use App\Models\Arquivo;
use App\Services\Curriculo\Foto3x4ListagemCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Foto3x4ListagemCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);
        Cache::flush();
    }

    public function test_cache_com_foto_original_grande_devolve_url_leve(): void
    {
        $foto = new Arquivo();
        $foto->forceFill([
            'file' => 'original-grande.jpg',
            'thumb' => 'original-grande_p.jpg',
            'disco' => Arquivo::DISCO_FOTOCURRICULO,
            'imagem' => true,
        ]);

        $chave = 'foto3x4_list_b64:' . md5(Arquivo::DISCO_FOTOCURRICULO . ':original-grande_p.jpg');
        Cache::put($chave, 'data:image/jpeg;base64,' . str_repeat('A', 30000), 60);

        $thumb = Foto3x4ListagemCache::paraListagem($foto);

        $this->assertNotNull($thumb);
        $this->assertStringNotContainsString('data:image/jpeg;base64,AAA', (string) $thumb);
        $this->assertStringContainsString('original-grande_p.jpg', (string) $thumb);
        $this->assertNull(Cache::get($chave));
    }

    public function test_cache_com_thumb_pequeno_continua_em_data_url(): void
    {
        $foto = new Arquivo();
        $foto->forceFill([
            'file' => 'thumb-ok.jpg',
            'thumb' => 'thumb-ok_p.jpg',
            'disco' => Arquivo::DISCO_FOTOCURRICULO,
            'imagem' => true,
        ]);

        $dataUrl = 'data:image/jpeg;base64,' . base64_encode('thumb-pequeno');
        $chave = 'foto3x4_list_b64:' . md5(Arquivo::DISCO_FOTOCURRICULO . ':thumb-ok_p.jpg');
        Cache::put($chave, $dataUrl, 60);

        $this->assertSame($dataUrl, Foto3x4ListagemCache::paraListagem($foto));
    }

    public function test_pdf_sem_arquivo_nao_embute_original(): void
    {
        $foto = new Arquivo();
        $foto->forceFill([
            'file' => 'original-ausente.jpg',
            'thumb' => 'original-ausente_p.jpg',
            'disco' => Arquivo::DISCO_FOTOCURRICULO,
            'imagem' => true,
        ]);

        $this->assertNull(Foto3x4ListagemCache::paraPdf($foto));
        $this->assertNull(Foto3x4ListagemCache::paraPdf(null));
    }

    public function test_pdf_redimensiona_original_sem_embutir_arquivo(): void
    {
        Storage::fake(Arquivo::DISCO_DOCUMENTOS_PRE_ADMISSAO);

        $img = imagecreatetruecolor(800, 600);
        $fundo = imagecolorallocate($img, 220, 220, 220);
        imagefilledrectangle($img, 0, 0, 799, 599, $fundo);
        ob_start();
        imagejpeg($img, null, 90);
        $original = (string) ob_get_clean();
        imagedestroy($img);

        Storage::disk(Arquivo::DISCO_DOCUMENTOS_PRE_ADMISSAO)->put('ficha-original.jpg', $original);

        $foto = new Arquivo();
        $foto->forceFill([
            'file' => 'ficha-original.jpg',
            'thumb' => 'ficha-original_p.jpg',
            'disco' => Arquivo::DISCO_DOCUMENTOS_PRE_ADMISSAO,
            'imagem' => true,
        ]);

        $dataUrl = Foto3x4ListagemCache::paraPdf($foto);
        $this->assertIsString($dataUrl);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $dataUrl);

        $binario = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
        $this->assertNotFalse($binario);
        $this->assertNotSame($original, $binario);

        $info = getimagesizefromstring($binario);
        $this->assertSame(240, $info[0] ?? null);
        $this->assertSame(320, $info[1] ?? null);
    }
}
