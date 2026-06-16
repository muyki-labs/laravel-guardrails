<?php

namespace MuykiLabs\Guardrails\Events;

use MuykiLabs\Guardrails\Support\Violation;

class InputRedacted
{
    /**
     * @param  list<Violation>  $violations
     */
    public function __construct(
        public readonly string $original,
        public readonly string $redacted,
        public readonly array $violations = [],
        public readonly ?string $policy = null,
    ) {}
}
