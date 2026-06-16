<?php

namespace MuykiLabs\Guardrails\Events;

use MuykiLabs\Guardrails\Enums\GuardDirection;
use MuykiLabs\Guardrails\Enums\ViolationStrategy;
use MuykiLabs\Guardrails\Support\Violation;

class GuardrailViolated
{
    /**
     * @param  list<Violation>  $violations
     */
    public function __construct(
        public readonly GuardDirection $direction,
        public readonly array $violations,
        public readonly ViolationStrategy $strategy,
        public readonly mixed $value = null,
        public readonly ?string $policy = null,
    ) {}
}
