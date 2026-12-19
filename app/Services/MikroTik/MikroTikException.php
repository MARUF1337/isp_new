<?php

namespace App\Services\MikroTik;

use RuntimeException;

class MikroTikException extends RuntimeException
{
    public static function fromRouterOffline(string $routerName): self
    {
        return new self("Router '{$routerName}' is currently offline or unreachable. The operation has been queued and will retry automatically.");
    }
}