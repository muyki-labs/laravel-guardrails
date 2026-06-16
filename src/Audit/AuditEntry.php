<?php

namespace MuykiLabs\Guardrails\Audit;

use Carbon\CarbonImmutable;
use MuykiLabs\Guardrails\Enums\GuardDirection;
use MuykiLabs\Guardrails\Enums\Severity;
use MuykiLabs\Guardrails\Support\Violation;

class AuditEntry
{
    /**
     * @param  list<Violation>  $violations
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly GuardDirection $direction,
        public readonly string $guard,
        public readonly Severity $severity,
        public readonly array $violations,
        public readonly ?string $policy = null,
        public readonly ?string $strategy = null,
        public readonly array $meta = [],
        public readonly ?CarbonImmutable $occurredAt = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'direction' => $this->direction->value,
            'guard' => $this->guard,
            'policy' => $this->policy,
            'severity' => $this->severity->value,
            'strategy' => $this->strategy,
            'violations' => array_map(
                fn (Violation $violation): array => $violation->toArray(),
                $this->violations,
            ),
            'meta' => $this->meta,
            'occurred_at' => ($this->occurredAt ?? CarbonImmutable::now())->toIso8601String(),
        ];
    }
}
