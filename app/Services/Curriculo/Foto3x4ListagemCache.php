<?php

namespace App\Services\Curriculo;

use App\Models\Arquivo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

/**
 * Thumb 3x4 para listagens (processo/treinamentos).
 *
 * Na listagem: só lê Redis (rápido). Em miss devolve URL leve e aquece o
 * base64 depois da resposta HTTP — não bloqueia o atualizar com AWS/resize.
 */
class Foto3x4ListagemCache
{
    private const PREFIX = 'foto3x4_list_b64:';

    /** Thumb 72x96 cabe folgado; acima disso o cache guardou a foto original. */
    private const MAX_DATA_URL_BYTES = 24000;

    /** Memo por request. */
    private static array $memo = [];

    /** Paths a aquecer após a resposta (disco+path). */
    private static array $pendentesAquecimento = [];

    /**
     * Uso na listagem: cache hit → data URL; miss → URL do thumb (sem AWS/resize aqui).
     */
    public static function paraListagem(?Arquivo $foto): ?string
    {
        if (!$foto || !$foto->file) {
            return null;
        }

        $disco = (string) ($foto->disco ?: Arquivo::DISCO_FOTOCURRICULO);
        $path = ($foto->imagem && $foto->thumb) ? (string) $foto->thumb : (string) $foto->file;
        if ($path === '') {
            return null;
        }

        $cacheKey = self::chave($disco, $path);
        if (array_key_exists($cacheKey, self::$memo)) {
            return self::$memo[$cacheKey];
        }

        $cached = Cache::get($cacheKey);
        if (self::dataUrlAceitavel($cached)) {
            return self::$memo[$cacheKey] = $cached;
        }
        if (is_string($cached) && $cached !== '') {
            Cache::forget($cacheKey);
        }

        // Miss: não gera no request da listagem
        self::$pendentesAquecimento[$cacheKey] = ['disco' => $disco, 'path' => $path];

        $url = (string) $foto->urlThumb;

        return self::$memo[$cacheKey] = ($url !== '' ? $url : null);
    }

    /**
     * Agenda geração do base64 após enviar a resposta ao cliente.
     */
    public static function agendarAquecimentoAposResposta(): void
    {
        $pendentes = array_values(self::$pendentesAquecimento);
        self::$pendentesAquecimento = [];

        if ($pendentes === []) {
            return;
        }

        dispatch(function () use ($pendentes) {
            foreach ($pendentes as $item) {
                try {
                    self::gerarECachear((string) $item['disco'], (string) $item['path']);
                } catch (\Throwable) {
                    // aquecimento best-effort — não quebra a listagem
                }
            }
        })->afterResponse();
    }

    /**
     * Foto de impressão: prefere o thumb, redimensiona e nunca embute o original.
     */
    public static function paraPdf(?Arquivo $foto): ?string
    {
        if (!$foto || !$foto->file) {
            return null;
        }

        $disco = (string) ($foto->disco ?: Arquivo::DISCO_FOTOCURRICULO);
        $original = (string) $foto->file;
        $thumb = ($foto->imagem && $foto->thumb) ? (string) $foto->thumb : '';

        // Impressão precisa de 240x320; o thumb de listagem (72x96) fica pequeno demais.
        $binario = self::lerBinario($disco, $original);
        if ($binario === null && $thumb !== '' && $thumb !== $original) {
            $binario = self::lerBinario($disco, $thumb);
        }
        if ($binario === null) {
            return null;
        }

        try {
            $img = Image::make($binario);
            $img->orientate();
            $img->fit(240, 320);

            return 'data:image/jpeg;base64,' . base64_encode((string) $img->encode('jpg', 78));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Gera thumb minúsculo e grava no Redis (uso interno / aquecimento).
     */
    public static function gerarECachear(string $disco, string $path): ?string
    {
        $cacheKey = self::chave($disco, $path);
        $cached = Cache::get($cacheKey);
        if (self::dataUrlAceitavel($cached)) {
            return self::$memo[$cacheKey] = $cached;
        }
        if (is_string($cached) && $cached !== '') {
            Cache::forget($cacheKey);
        }

        $binario = self::lerBinario($disco, $path);
        if ($binario === null) {
            return null;
        }

        try {
            $img = Image::make($binario);
            $img->orientate();
            $img->fit(72, 96, function ($constraint) {
                $constraint->upsize();
            });
            $dataUrl = 'data:image/jpeg;base64,' . base64_encode((string) $img->encode('jpg', 68));
        } catch (\Throwable) {
            return null;
        }

        if (!self::dataUrlAceitavel($dataUrl)) {
            return null;
        }

        $ttl = (int) config('cache.ttl.foto3x4_listagem', 10800);
        Cache::put($cacheKey, $dataUrl, now()->addSeconds(max(60, $ttl)));

        return self::$memo[$cacheKey] = $dataUrl;
    }

    private static function dataUrlAceitavel(mixed $cached): bool
    {
        return is_string($cached)
            && str_starts_with($cached, 'data:image/')
            && strlen($cached) <= self::MAX_DATA_URL_BYTES;
    }

    /**
     * Invalida thumb de listagem (file e/ou thumb no disco).
     */
    public static function forget(string $disco, string $file, ?string $thumb = null): void
    {
        Cache::forget(self::chave($disco, $file));
        unset(self::$memo[self::chave($disco, $file)]);
        unset(self::$pendentesAquecimento[self::chave($disco, $file)]);

        if ($thumb !== null && $thumb !== '') {
            Cache::forget(self::chave($disco, $thumb));
            unset(self::$memo[self::chave($disco, $thumb)]);
            unset(self::$pendentesAquecimento[self::chave($disco, $thumb)]);
        }
    }

    private static function chave(string $disco, string $path): string
    {
        return self::PREFIX . md5($disco . ':' . $path);
    }

    private static function lerBinario(string $disco, string $path): ?string
    {
        try {
            if ($disco === Arquivo::DISCO_FOTOCURRICULO) {
                $data = Arquivo::getFotocurriculoAnexoContentAndMime($path);
                if ($data === null || empty($data['content'])) {
                    return null;
                }

                return $data['content'];
            }

            $disk = Storage::disk($disco);
            if (!$disk->exists($path)) {
                return null;
            }
            $content = $disk->get($path);
            if ($content === false || $content === null || $content === '') {
                return null;
            }

            return $content;
        } catch (\Throwable) {
            return null;
        }
    }
}
