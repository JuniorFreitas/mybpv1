<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature flags do MyBP Integration Hub
    |--------------------------------------------------------------------------
    | Desligado por padrão (dark launch). Habilite por ambiente após validação.
    */
    'enabled' => filter_var(env('INTEGRATION_HUB_ENABLED', false), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Bloqueio de segurança para conector real VR Pontomais (Gate E0)
    |--------------------------------------------------------------------------
    | Só deve ser true após conclusão e aprovação GO da POC autorizada.
    */
    'allow_real_pontomais' => filter_var(env('INTEGRATION_HUB_ALLOW_REAL_PONTOMAIS', false), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Drivers de fila (outbox -> SQS) e credenciais (write-only -> SSM)
    |--------------------------------------------------------------------------
    | Em produção, usar 'sqs' e 'ssm'. Em local/testing, 'local' permite testes
    | sem recursos AWS externos (o driver local de credenciais é bloqueado em prod).
    */
    'queue_driver' => env('INTEGRATION_HUB_QUEUE_DRIVER', 'local'),
    'credential_driver' => env('INTEGRATION_HUB_CREDENTIAL_DRIVER', 'local'),

    'aws' => [
        'region' => env('INTEGRATION_HUB_AWS_REGION', env('AWS_DEFAULT_REGION', 'us-east-1')),
        'sqs_queue_url' => env('INTEGRATION_HUB_SQS_QUEUE_URL', ''),
        'ssm_prefix' => rtrim((string) env('INTEGRATION_HUB_SSM_PREFIX', '/mybp/dev/integrations'), '/'),
        'endpoint' => env('INTEGRATION_HUB_AWS_ENDPOINT'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Autenticação da API interna (/api/v3/internal/integrations/*)
    |--------------------------------------------------------------------------
    | Suporta rotação dual-key sem indisponibilidade (current + previous).
    */
    'internal_auth' => [
        'key_id' => env('INTEGRATION_HUB_INTERNAL_KEY_ID', 'v1'),
        'secret' => env('INTEGRATION_HUB_INTERNAL_SECRET', ''),
        'previous_key_id' => env('INTEGRATION_HUB_INTERNAL_PREVIOUS_KEY_ID', ''),
        'previous_secret' => env('INTEGRATION_HUB_INTERNAL_PREVIOUS_SECRET', ''),
        'max_clock_skew_seconds' => (int) env('INTEGRATION_HUB_CLOCK_SKEW_SECONDS', 300),
        'nonce_ttl_seconds' => (int) env('INTEGRATION_HUB_NONCE_TTL_SECONDS', 600),
    ],

    /*
    |--------------------------------------------------------------------------
    | Limites operacionais, lease, agendamento e retenção LGPD
    |--------------------------------------------------------------------------
    */
    'scheduling' => [
        'default_interval_minutes' => 30,
        'min_interval_minutes' => 15,
        'max_interval_minutes' => 1440,
        'max_per_tick' => (int) env('INTEGRATION_HUB_SCHEDULE_MAX_PER_TICK', 25),
        'jitter_max_seconds' => (int) env('INTEGRATION_HUB_SCHEDULE_JITTER_SECONDS', 90),
    ],

    'execution' => [
        'lease_seconds' => (int) env('INTEGRATION_HUB_LEASE_SECONDS', 90),
        'max_attempts' => (int) env('INTEGRATION_HUB_MAX_ATTEMPTS', 5),
        'outbox_batch_size' => (int) env('INTEGRATION_HUB_OUTBOX_BATCH_SIZE', 50),
        'max_batch_items' => 200,
    ],

    'retention' => [
        'history_days' => (int) env('INTEGRATION_HUB_HISTORY_RETENTION_DAYS', 90),
        'preview_days' => (int) env('INTEGRATION_HUB_PREVIEW_RETENTION_DAYS', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | Eventos de escrita externos
    |--------------------------------------------------------------------------
    | Proibidos no MVP até validação específica de escopo e autorização.
    */
    'allow_external_write_events' => false,
];
