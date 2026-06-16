<?php

namespace MuykiLabs\Guardrails\Events;

use MuykiLabs\Guardrails\Support\Violation;

class GuardrailRetried
{
    /**
     * @param  list<Violation>  $violations
     */
    public function __construct(
        public readonly int $attempt,
        public readonly array $violations,
        public readonly ?string $policy = null,
    ) {}
}
