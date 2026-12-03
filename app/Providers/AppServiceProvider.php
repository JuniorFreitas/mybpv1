<?php

namespace App\Providers;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(
            \App\Contracts\IntegracaoSpa\EmpresaIntegracaoSpaQuery::class,
            \App\Services\IntegracaoSpa\EmpresaIntegracaoSpaEloquent::class
        );
        $this->app->bind(
            \App\Contracts\IntegracaoSpa\VagaIntegracaoSpaQuery::class,
            \App\Services\IntegracaoSpa\VagaIntegracaoSpaEloquent::class
        );
        $this->app->bind(\App\Domain\Ai\LlmClient::class, \App\Infrastructure\Ai\GeminiHttpClient::class);
        $this->app->bind(\App\Domain\Ai\LlmProxy::class, \App\Infrastructure\Ai\FallbackLlmProxy::class);
        $this->app->singleton(\App\Domain\Ajuda\BaseConhecimentoManual::class, \App\Infrastructure\Ajuda\BaseConhecimentoManualJsonl::class);

        $this->app->singleton(\App\Domain\IntegrationHub\Contracts\CredentialStoreInterface::class, function () {
            $driver = (string) config('integration_hub.credential_driver', 'local');

            return $driver === 'ssm'
                ? new \App\Infrastructure\IntegrationHub\AwsSsmCredentialStore()
                : new \App\Infrastructure\IntegrationHub\EncryptedLocalCredentialStore();
        });

        $this->app->singleton(\App\Domain\IntegrationHub\Contracts\OutboxPublisherInterface::class, function () {
            $driver = (string) config('integration_hub.queue_driver', 'local');

            return $driver === 'sqs'
                ? new \App\Infrastructure\IntegrationHub\AwsSqsOutboxPublisher()
                : new \App\Infrastructure\IntegrationHub\InMemoryOutboxPublisher();
        });

        if ($this->app->isLocal()) {
            $this->app->register(\Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Telas públicas de assinatura digital: cabeçalho com a logo da empresa da URL (/{apelido}/assinatura/...).
        \Illuminate\Support\Facades\View::composer('assinatura.layout', function ($view) {
            if (!$view->offsetExists('marca')) {
                $view->with('marca', app(\App\Services\Marca\MarcaClienteService::class)
                    ->dadosPorApelido(request()->segment(1)));
            }
        });

        if ($this->app->isProduction() || config('app.vite_ambiente') === 'prod') {
            \URL::forceScheme('https');
        }

        if (\App\Support\Mail\LocalMailRedirect::shouldForceAlwaysTo(
            $this->app->environment(),
            \App\Support\Mail\LocalMailRedirect::smtpHost()
        )) {
            $redirectTo = config('mail.local_redirect_to');
            if (is_string($redirectTo)) {
                $redirectTo = trim($redirectTo);
            }
            if (is_string($redirectTo) && $redirectTo !== '') {
                Mail::alwaysTo($redirectTo);
            }
        }

        Schema::defaultStringLength(250);

        // ✅ Observer para invalidar cache de RH automaticamente
        \App\Models\User::observe(\App\Observers\UserRHCacheObserver::class);

        \App\Models\Cliente::observe(\App\Observers\ClienteIntegracaoSpaEmpresasAtivasCacheObserver::class);
        \App\Models\Arquivo::observe(\App\Observers\ArquivoLogotipoIntegracaoSpaEmpresasAtivasCacheObserver::class);
        \App\Models\VagasAbertas::observe(\App\Observers\VagasAbertasIntegracaoSpaPaginaCacheObserver::class);

        \Illuminate\Support\Facades\Event::listen(
            \App\Domain\IntegrationHub\Events\IntegrationDomainTriggerEvent::class,
            \App\Domain\IntegrationHub\Listeners\QueueIntegrationOnDomainEvent::class
        );

        \Route::resourceVerbs([
            'create' => 'novo',
            'edit' => 'editar',
            'update' => 'atualizar',
            'store' => 'cadastrar',
            'show' => 'exibir',
            'destroy' => 'apagar'
        ]);
    }
}
