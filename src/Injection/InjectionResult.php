<?php

namespace MuykiLabs\Guardrails\Injection;

class InjectionResult
{
    /**
     * @param  list<string>  $reasons
     */
    public function __construct(
        public readonly bool $detected,
        public readonly float $score = 0.0,
        public readonly array $reasons = [],
    ) {}

    public static function clean(): self
    {
        return new self(false, 0.0);
    }
}
