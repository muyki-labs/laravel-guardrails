<?php

namespace MuykiLabs\Guardrails\Support;

use MuykiLabs\Guardrails\Enums\ViolationStrategy;
use MuykiLabs\Guardrails\Exceptions\GuardrailViolation;

class ViolationHandler
{
    /**
     * Resolve the final value (or throw) for a set of hard violations.
     *
     * @param  list<Violation>  $violations
     */
    public static function handle(
        ViolationStrategy $strategy,
        mixed $sanitized,
        array $violations,
        mixed $original,
    ): mixed {
        return match ($strategy) {
            ViolationStrategy::Redact => $sanitized,
            ViolationStrategy::Null => null,
            // In a standalone pipeline "retry" has no call to repeat, so it
            // fails closed exactly like "throw". The LLM wrapper handles the
            // retry loop itself before reaching this point.
            ViolationStrategy::Throw, ViolationStrategy::Retry => throw new GuardrailViolation($violations, $original),
        };
    }
}
