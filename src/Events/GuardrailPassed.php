<?php

namespace MuykiLabs\Guardrails\Events;

use MuykiLabs\Guardrails\Enums\GuardDirection;

class GuardrailPassed
{
    public function __construct(
        public readonly GuardDirection $direction,
        public readonly mixed $value,
        public readonly ?string $policy = null,
    ) {}
}
