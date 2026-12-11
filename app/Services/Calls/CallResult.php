<?php

namespace App\Services\Calls;

final class CallResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly string $message,
        public readonly ?string $reference = null,
    ) {}
}
