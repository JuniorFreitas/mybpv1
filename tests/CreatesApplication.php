<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        // Teste nunca lê o .env da máquina (nem o de produção): roda igual ao CI e não alcança
        // Telegram, WhatsApp, S3 ou banco reais por uma credencial esquecida no ambiente local.
        $app->loadEnvironmentFrom('.env.testes-sem-arquivo');

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
