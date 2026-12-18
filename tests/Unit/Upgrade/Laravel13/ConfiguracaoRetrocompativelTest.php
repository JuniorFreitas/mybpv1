<?php

namespace Tests\Unit\Upgrade\Laravel13;

use Illuminate\Foundation\Application;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Garante que o upgrade para o Laravel 13 não invalida sessões, chaves de
 * cache/Redis nem objetos já serializados em produção.
 */
class ConfiguracaoRetrocompativelTest extends TestCase
{
    #[Test]
    public function framework_esta_na_versao_13(): void
    {
        $this->assertSame(13, (int) explode('.', Application::VERSION)[0]);
    }

    #[Test]
    public function sessao_continua_serializada_em_php_para_nao_derrubar_usuarios_logados(): void
    {
        $this->assertSame('php', config('session.serialization', 'php'));
    }

    #[Test]
    public function cache_continua_aceitando_objetos_serializados(): void
    {
        $this->assertNotFalse(
            config('cache.serializable_classes'),
            'serializable_classes=false impede ler models já gravados no cache (ex.: getEmpresa_*).'
        );
    }

    #[Test]
    public function prefixos_de_cache_redis_e_cookie_mantem_formato_legado(): void
    {
        $appSlug = Str::slug((string) env('APP_NAME', 'laravel'), '_');

        $this->assertSame(
            env('CACHE_PREFIX', $appSlug . '_cache'),
            config('cache.prefix')
        );
        $this->assertSame(
            env('REDIS_PREFIX', $appSlug . '_database_'),
            config('database.redis.options.prefix')
        );
        $this->assertSame(
            env('SESSION_COOKIE', $appSlug . '_session'),
            config('session.cookie')
        );
    }
}
