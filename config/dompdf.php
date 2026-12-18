<?php

$allowedRemoteHosts = array_values(array_unique(array_filter([
    parse_url((string) env('APP_URL', ''), PHP_URL_HOST),
    parse_url((string) env('AWS_URL', ''), PHP_URL_HOST),
    env('AWS_BUCKET') ? env('AWS_BUCKET') . '.s3.amazonaws.com' : null,
    env('AWS_BUCKET') && env('AWS_DEFAULT_REGION')
        ? env('AWS_BUCKET') . '.s3.' . env('AWS_DEFAULT_REGION') . '.amazonaws.com'
        : null,
    ...array_map('trim', explode(',', (string) env('DOMPDF_ALLOWED_REMOTE_HOSTS', ''))),
])));

return [
    'show_warnings' => false,
    'public_path' => null,
    'convert_entities' => true,

    'options' => [
        'font_dir' => storage_path('fonts'),
        'font_cache' => storage_path('fonts'),
        'temp_dir' => sys_get_temp_dir(),
        'chroot' => realpath(base_path()),

        'allowed_protocols' => [
            'data://' => ['rules' => []],
            'file://' => ['rules' => []],
            'https://' => ['rules' => []],
        ],

        'artifactPathValidation' => null,
        'log_output_file' => null,
        'enable_font_subsetting' => false,
        'pdf_backend' => 'CPDF',
        'default_media_type' => 'screen',
        'default_paper_size' => 'a4',
        'default_paper_orientation' => 'portrait',
        'default_font' => 'serif',
        'dpi' => 96,

        // Hardening: bloqueia PHP embarcado, JavaScript em PDF e SSRF arbitrário
        'enable_php' => false,
        'enable_javascript' => false,
        'enable_remote' => false,
        'allowed_remote_hosts' => $allowedRemoteHosts !== [] ? $allowedRemoteHosts : ['sistema.mybp.com.br', 'qa.mybp.com.br'],

        'font_height_ratio' => 1.1,
        'enable_html5_parser' => true,
    ],
];
