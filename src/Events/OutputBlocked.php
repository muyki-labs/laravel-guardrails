<?php

namespace MuykiLabs\Guardrails\Events;

use MuykiLabs\Guardrails\Support\Violation;

class OutputBlocked
{
    /**
     * @param  list<Violation>  $violations
     */
    public function __construct(
        public readonly array $violations,
        public readonly mixed $value = null,
        public readonly ?string $policy = null,
    ) {}
}
