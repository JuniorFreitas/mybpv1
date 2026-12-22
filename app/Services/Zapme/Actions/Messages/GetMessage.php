<?php

namespace ZapMeSdk\Actions\Messages;

use Exception;
use ZapMeSdk\Traits\PerformRequest;
use ZapMeSdk\Traits\ShareableConstructor;

class GetMessage
{
    use PerformRequest;
    use ShareableConstructor;

    /**
     * Path related with the action.
     */
    public function path(int $id): string
    {
        return sprintf('/messages/%s?api=%s&secret=%s', $id, $this->api, $this->secret);
    }

    /**
     * @throws Exception
     */
    public function __invoke(int $id)
    {
        $this->method('GET');

        return $this->request($this->path($id));
    }
}
