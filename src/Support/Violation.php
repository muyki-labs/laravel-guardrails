<?php

namespace MuykiLabs\Guardrails\Support;

use MuykiLabs\Guardrails\Enums\Severity;

class Violation
{
    /**
     * @param  array<int, mixed>  $matches
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $guard,
        public readonly string $type,
        public readonly string $message,
        public readonly Severity $severity = Severity::Medium,
        public readonly array $matches = [],
        public readonly array $meta = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'guard' => $this->guard,
            'type' => $this->type,
            'message' => $this->message,
            'severity' => $this->severity->value,
            'matches' => $this->matches,
            'meta' => $this->meta,
        ];
    }
}
