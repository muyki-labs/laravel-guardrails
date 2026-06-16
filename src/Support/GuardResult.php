<?php

namespace MuykiLabs\Guardrails\Support;

class GuardResult
{
    /**
     * @param  list<Violation>  $violations
     */
    public function __construct(
        public readonly bool $passed,
        public readonly mixed $value,
        public readonly array $violations = [],
    ) {}

    /**
     * The value passed the guard unchanged (or with a harmless transform).
     */
    public static function pass(mixed $value): self
    {
        return new self(true, $value);
    }

    /**
     * The guard sanitized the value but did not consider it a hard failure.
     *
     * @param  list<Violation>  $violations
     */
    public static function sanitized(mixed $value, array $violations = []): self
    {
        return new self(true, $value, $violations);
    }

    /**
     * The guard found a violation that must be handled by the strategy.
     *
     * @param  list<Violation>  $violations
     */
    public static function fail(mixed $value, array $violations): self
    {
        return new self(false, $value, $violations);
    }

    public function failed(): bool
    {
        return ! $this->passed;
    }
}
