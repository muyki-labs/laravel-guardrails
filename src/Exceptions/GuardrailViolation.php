<?php

namespace MuykiLabs\Guardrails\Exceptions;

use MuykiLabs\Guardrails\Support\Violation;

class GuardrailViolation extends GuardrailException
{
    /**
     * @param  list<Violation>  $violations
     */
    public function __construct(
        public readonly array $violations,
        public readonly mixed $value = null,
        string $message = '',
    ) {
        parent::__construct($message !== '' ? $message : $this->summarize());
    }

    /**
     * @return list<Violation>
     */
    public function violations(): array
    {
        return $this->violations;
    }

    /**
     * The guard names that reported a violation.
     *
     * @return list<string>
     */
    public function guards(): array
    {
        return array_values(array_unique(array_map(
            fn (Violation $violation): string => $violation->guard,
            $this->violations,
        )));
    }

    protected function summarize(): string
    {
        if ($this->violations === []) {
            return 'Guardrail violation.';
        }

        $messages = array_map(
            fn (Violation $violation): string => "[{$violation->guard}] {$violation->message}",
            $this->violations,
        );

        return 'Guardrail violation: '.implode('; ', $messages);
    }
}
