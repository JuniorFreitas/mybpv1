<?php

namespace ZapMeSdk\Traits;

trait ShareableConstructor
{
    /**
     * The ZapMe API url.
     */
    private string $url = 'https://api.zapme.com.br';

    /**
     * ZapMe API.
     */
    private ?string $api = null;

    /**
     * ZapMe Secret Key.
     */
    private ?string $secret = null;

    public function __construct(string $url, string $api, string $secret)
    {
        $this->url = $url;
        $this->api = $api;
        $this->secret = $secret;
    }
}
