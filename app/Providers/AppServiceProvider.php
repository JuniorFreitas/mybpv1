<?php

namespace App\Providers;

use App\Contracts\IntegracaoSpa\EmpresaIntegracaoSpaQuery;
use App\Contracts\IntegracaoSpa\VagaIntegracaoSpaQuery;
use App\Domain\Admissao\Contracts\CartaOfertaDespachanteGateway;
use App\Domain\Admissao\Contracts\CartaOfertaRepository;
use App\Domain\Admissao\Contracts\CotaAssinaturaCartaOfertaGateway;
use App\Domain\Afastamento\Contracts\AfastamentoAnexoGateway;
use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Ai\LlmClient;
use App\Domain\Ai\LlmProxy;
use App\Domain\Ajuda\BaseConhecimentoManual;
use App\Domain\Anexo\Contracts\AnexoAcessoRepository;
use App\Domain\AssinaturaDigital\Contracts\ConfiguracaoCotaAssinaturaRepository;
use App\Domain\AssinaturaDigital\Contracts\DespachanteEmailAssinaturaGateway;
use App\Domain\AssinaturaDigital\Contracts\DocumentoAssinaturaRepository;
use App\Domain\Avaliacao\Contracts\AvaliacaoRepository;
use App\Domain\Cih\Contracts\CihAprovacaoRepository;
use App\Domain\Cih\Contracts\NotificadorAprovacaoCih;
use App\Domain\Cih\Contracts\TipoCihRepository;
use App\Domain\Identidade\Contracts\PapelRepository;
use App\Domain\Movimentacao\Contracts\AprovacaoExtraConfigRepository;
use App\Domain\Movimentacao\Contracts\MovimentacaoAprovacaoRepository;
use App\Domain\PontoEletronico\Contracts\FotoPontoStorage;
use App\Domain\PontoEletronico\Contracts\PontoEletronicoRepository;
use App\Domain\Recrutamento\Contracts\DadosVagaDescricaoRepository;
use App\Domain\Recrutamento\Contracts\NotificadorRequisicaoVaga;
use App\Domain\Recrutamento\Contracts\RequisicaoVagaRepository;
use App\Domain\Recrutamento\Contracts\VinculoAtivoRepository;
use App\Domain\SaudeOcupacional\Contracts\AnexoResultadoExameGateway;
use App\Domain\SaudeOcupacional\Contracts\PeriodicidadeAsoResolver;
use App\Domain\SaudeOcupacional\Contracts\ResultadoExameRepository;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Treinamento\Contracts\PadraoTreinamentoRepository;
use App\Domain\Whatsapp\Contracts\WhatsappBloqueioMetricsRecorder;
use App\Domain\Whatsapp\Contracts\WhatsappConfigProvider;
use App\Infrastructure\Admissao\EloquentCartaOfertaRepository;
use App\Infrastructure\Admissao\LaravelCartaOfertaDespachanteGateway;
use App\Infrastructure\Admissao\LaravelCotaAssinaturaCartaOfertaGateway;
use App\Infrastructure\Afastamento\EloquentAfastamentoAnexoGateway;
use App\Infrastructure\Afastamento\EloquentAfastamentoRepository;
use App\Infrastructure\Ai\FallbackLlmProxy;
use App\Infrastructure\Ai\GeminiHttpClient;
use App\Infrastructure\Ajuda\BaseConhecimentoManualJsonl;
use App\Infrastructure\Anexo\EloquentAnexoAcessoRepository;
use App\Infrastructure\AssinaturaDigital\EloquentConfiguracaoCotaAssinaturaRepository;
use App\Infrastructure\AssinaturaDigital\EloquentDocumentoAssinaturaRepository;
use App\Infrastructure\AssinaturaDigital\LaravelDespachanteEmailAssinaturaGateway;
use App\Infrastructure\Avaliacao\EloquentAvaliacaoRepository;
use App\Infrastructure\Cih\EloquentCihAprovacaoRepository;
use App\Infrastructure\Cih\EloquentTipoCihRepository;
use App\Infrastructure\Cih\LaravelNotificadorAprovacaoCih;
use App\Infrastructure\Identidade\EloquentPapelRepository;
use App\Infrastructure\Movimentacao\EloquentAprovacaoExtraConfigRepository;
use App\Infrastructure\Movimentacao\EloquentMovimentacaoAprovacaoRepository;
use App\Infrastructure\PontoEletronico\EloquentPontoEletronicoRepository;
use App\Infrastructure\PontoEletronico\LaravelFotoPontoStorage;
use App\Infrastructure\Recrutamento\EloquentDadosVagaDescricaoRepository;
use App\Infrastructure\Recrutamento\EloquentRequisicaoVagaRepository;
use App\Infrastructure\Recrutamento\EloquentVinculoAtivoRepository;
use App\Infrastructure\Recrutamento\LaravelNotificadorRequisicaoVaga;
use App\Infrastructure\SaudeOcupacional\EloquentAnexoResultadoExameGateway;
use App\Infrastructure\SaudeOcupacional\EloquentPeriodicidadeAsoResolver;
use App\Infrastructure\SaudeOcupacional\EloquentResultadoExameRepository;
use App\Infrastructure\Shared\DatabaseTransactionManager;
use App\Infrastructure\Shared\LaravelTenantContext;
use App\Infrastructure\Shared\Queue\EsquecerUsuarioDoWorker;
use App\Infrastructure\Treinamento\EloquentPadraoTreinamentoRepository;
use App\Infrastructure\Whatsapp\WhatsappBloqueioMetrics;
use App\Infrastructure\Whatsapp\WhatsappConfigService;
use App\Models\Arquivo;
use App\Models\Cliente;
use App\Models\User;
use App\Models\VagasAbertas;
use App\Observers\ArquivoLogotipoIntegracaoSpaEmpresasAtivasCacheObserver;
use App\Observers\ClienteIntegracaoSpaEmpresasAtivasCacheObserver;
use App\Observers\UserRHCacheObserver;
use App\Observers\VagasAbertasIntegracaoSpaPaginaCacheObserver;
use App\Services\IntegracaoSpa\EmpresaIntegracaoSpaEloquent;
use App\Services\IntegracaoSpa\VagaIntegracaoSpaEloquent;
use App\Services\Marca\MarcaClienteService;
use App\Support\Mail\LocalMailRedirect;
use Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
            EmpresaIntegracaoSpaQuery::class,
            EmpresaIntegracaoSpaEloquent::class
        );
        $this->app->bind(
            VagaIntegracaoSpaQuery::class,
            VagaIntegracaoSpaEloquent::class
        );
        $this->app->bind(LlmClient::class, GeminiHttpClient::class);
        $this->app->bind(LlmProxy::class, FallbackLlmProxy::class);
        $this->app->singleton(BaseConhecimentoManual::class, BaseConhecimentoManualJsonl::class);
        $this->app->scoped(TenantContext::class, LaravelTenantContext::class);
        $this->app->bind(TransactionManager::class, DatabaseTransactionManager::class);
        $this->app->bind(AfastamentoRepository::class, EloquentAfastamentoRepository::class);
        $this->app->bind(AfastamentoAnexoGateway::class, EloquentAfastamentoAnexoGateway::class);
        $this->app->bind(AnexoAcessoRepository::class, EloquentAnexoAcessoRepository::class);
        $this->app->bind(AprovacaoExtraConfigRepository::class, EloquentAprovacaoExtraConfigRepository::class);
        $this->app->bind(MovimentacaoAprovacaoRepository::class, EloquentMovimentacaoAprovacaoRepository::class);
        $this->app->bind(TipoCihRepository::class, EloquentTipoCihRepository::class);
        $this->app->bind(CihAprovacaoRepository::class, EloquentCihAprovacaoRepository::class);
        $this->app->bind(NotificadorAprovacaoCih::class, LaravelNotificadorAprovacaoCih::class);
        $this->app->bind(PeriodicidadeAsoResolver::class, EloquentPeriodicidadeAsoResolver::class);
        $this->app->bind(ResultadoExameRepository::class, EloquentResultadoExameRepository::class);
        $this->app->bind(AnexoResultadoExameGateway::class, EloquentAnexoResultadoExameGateway::class);
        $this->app->bind(FotoPontoStorage::class, LaravelFotoPontoStorage::class);
        $this->app->bind(PontoEletronicoRepository::class, EloquentPontoEletronicoRepository::class);
        $this->app->bind(DadosVagaDescricaoRepository::class, EloquentDadosVagaDescricaoRepository::class);
        $this->app->bind(RequisicaoVagaRepository::class, EloquentRequisicaoVagaRepository::class);
        $this->app->bind(VinculoAtivoRepository::class, EloquentVinculoAtivoRepository::class);
        $this->app->bind(NotificadorRequisicaoVaga::class, LaravelNotificadorRequisicaoVaga::class);
        $this->app->bind(WhatsappConfigProvider::class, WhatsappConfigService::class);
        $this->app->bind(WhatsappBloqueioMetricsRecorder::class, WhatsappBloqueioMetrics::class);
        $this->app->bind(CartaOfertaRepository::class, EloquentCartaOfertaRepository::class);
        $this->app->bind(CotaAssinaturaCartaOfertaGateway::class, LaravelCotaAssinaturaCartaOfertaGateway::class);
        $this->app->bind(CartaOfertaDespachanteGateway::class, LaravelCartaOfertaDespachanteGateway::class);
        $this->app->bind(AvaliacaoRepository::class, EloquentAvaliacaoRepository::class);
        $this->app->bind(DocumentoAssinaturaRepository::class, EloquentDocumentoAssinaturaRepository::class);
        $this->app->bind(DespachanteEmailAssinaturaGateway::class, LaravelDespachanteEmailAssinaturaGateway::class);
        $this->app->bind(ConfiguracaoCotaAssinaturaRepository::class, EloquentConfiguracaoCotaAssinaturaRepository::class);
        $this->app->bind(PapelRepository::class, EloquentPapelRepository::class);
        $this->app->bind(PadraoTreinamentoRepository::class, EloquentPadraoTreinamentoRepository::class);

        if ($this->app->isLocal()) {
            $this->app->register(IdeHelperServiceProvider::class);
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
        View::composer('assinatura.layout', function ($view) {
            if (! $view->offsetExists('marca')) {
                $view->with('marca', app(MarcaClienteService::class)
                    ->dadosPorApelido(request()->segment(1)));
            }
        });

        if ($this->app->isProduction() || config('app.vite_ambiente') === 'prod') {
            \URL::forceScheme('https');
        }

        if (LocalMailRedirect::shouldForceAlwaysTo(
            $this->app->environment(),
            LocalMailRedirect::smtpHost()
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
        User::observe(UserRHCacheObserver::class);

        Cliente::observe(ClienteIntegracaoSpaEmpresasAtivasCacheObserver::class);
        Arquivo::observe(ArquivoLogotipoIntegracaoSpaEmpresasAtivasCacheObserver::class);
        VagasAbertas::observe(VagasAbertasIntegracaoSpaPaginaCacheObserver::class);

        // Isolamento de contexto de autenticação entre jobs em workers persistentes (Horizon/Queue):
        // evita vazamento de tenant quando jobs chamam Auth::loginUsingId() sem Auth::logout().
        Queue::before(function ($event) {
            if (($event->connectionName ?? null) !== 'sync') {
                EsquecerUsuarioDoWorker::executar();
            }
        });
        Queue::after(function ($event) {
            if (($event->connectionName ?? null) !== 'sync') {
                EsquecerUsuarioDoWorker::executar();
            }
        });
        Queue::failing(function ($event) {
            if (($event->connectionName ?? null) !== 'sync') {
                EsquecerUsuarioDoWorker::executar();
            }
        });

        \Route::resourceVerbs([
            'create' => 'novo',
            'edit' => 'editar',
            'update' => 'atualizar',
            'store' => 'cadastrar',
            'show' => 'exibir',
            'destroy' => 'apagar',
        ]);
    }
}
