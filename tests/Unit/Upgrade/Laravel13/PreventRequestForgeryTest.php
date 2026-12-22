<?php

namespace Tests\Unit\Upgrade\Laravel13;

use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Session\TokenMismatchException;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Laravel 13 renomeou o middleware CSRF para PreventRequestForgery e passou a
 * aceitar requisições same-origin pelo header Sec-Fetch-Site. Os testes HTTP
 * pulam CSRF, então aqui o middleware roda como em produção.
 */
class PreventRequestForgeryTest extends TestCase
{
    private Store $sessao;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sessao = new Store('mybp_test', new ArraySessionHandler(120));
        $this->sessao->start();
    }

    protected function tearDown(): void
    {
        PreventRequestForgery::flushState();

        parent::tearDown();
    }

    #[Test]
    public function middleware_do_app_estende_prevent_request_forgery(): void
    {
        $this->assertTrue(is_subclass_of(VerifyCsrfToken::class, PreventRequestForgery::class));
    }

    #[Test]
    public function get_passa_sem_token(): void
    {
        $this->assertSame(200, $this->executar($this->requisicao('GET'))->getStatusCode());
    }

    #[Test]
    public function post_same_origin_passa_sem_token(): void
    {
        $request = $this->requisicao('POST', ['Sec-Fetch-Site' => 'same-origin']);

        $this->assertSame(200, $this->executar($request)->getStatusCode());
    }

    #[Test]
    public function post_cross_site_sem_token_e_bloqueado(): void
    {
        $this->expectException(TokenMismatchException::class);

        $this->executar($this->requisicao('POST', ['Sec-Fetch-Site' => 'cross-site']));
    }

    #[Test]
    public function post_same_site_sem_token_e_bloqueado(): void
    {
        $this->expectException(TokenMismatchException::class);

        $this->executar($this->requisicao('POST', ['Sec-Fetch-Site' => 'same-site']));
    }

    #[Test]
    public function post_sem_header_e_sem_token_e_bloqueado(): void
    {
        $this->expectException(TokenMismatchException::class);

        $this->executar($this->requisicao('POST'));
    }

    #[Test]
    public function post_cross_site_com_token_valido_passa(): void
    {
        $request = $this->requisicao(
            'POST',
            ['Sec-Fetch-Site' => 'cross-site', 'X-CSRF-TOKEN' => $this->sessao->token()]
        );

        $this->assertSame(200, $this->executar($request)->getStatusCode());
    }

    #[Test]
    public function post_com_token_invalido_e_bloqueado(): void
    {
        $this->expectException(TokenMismatchException::class);

        $this->executar($this->requisicao('POST', ['X-CSRF-TOKEN' => 'token-invalido']));
    }

    private function requisicao(string $metodo, array $headers = []): Request
    {
        $request = Request::create('/g/qualquer-rota', $metodo);
        foreach ($headers as $nome => $valor) {
            $request->headers->set($nome, $valor);
        }
        $request->setLaravelSession($this->sessao);

        return $request;
    }

    private function executar(Request $request): Response
    {
        $middleware = new class($this->app, $this->app->make(Encrypter::class)) extends VerifyCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };

        return $middleware->handle($request, fn () => new Response('ok'));
    }
}
