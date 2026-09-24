<?php

namespace Modules\Subscription\Services;

use RuntimeException;

class DcbT3Exception extends RuntimeException
{
    public function __construct(string $message, public readonly array $providerResponse = [])
    {
        parent::__construct($message);
    }
}
