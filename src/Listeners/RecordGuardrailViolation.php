<?php

namespace MuykiLabs\Guardrails\Listeners;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use MuykiLabs\Guardrails\Audit\AuditEntry;
use MuykiLabs\Guardrails\Audit\AuditManager;
use MuykiLabs\Guardrails\Enums\GuardDirection;
use MuykiLabs\Guardrails\Enums\Severity;
use MuykiLabs\Guardrails\Events\GuardrailViolated;
use MuykiLabs\Guardrails\Events\InputRedacted;
use MuykiLabs\Guardrails\Support\Violation;

class RecordGuardrailViolation
{
    public function __construct(
        protected AuditManager $audit,
    ) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(GuardrailViolated::class, [self::class, 'handleViolated']);
        $events->listen(InputRedacted::class, [self::class, 'handleRedacted']);
    }

    public function handleViolated(GuardrailViolated $event): void
    {
        if (! $this->audit->enabled()) {
            return;
        }

        $this->audit->store()->record(new AuditEntry(
            direction: $event->direction,
            guard: $this->firstGuard($event->violations),
            severity: $this->maxSeverity($event->violations),
            violations: $event->violations,
            policy: $event->policy,
            strategy: $event->strategy->value,
            occurredAt: CarbonImmutable::now(),
        ));
    }

    public function handleRedacted(InputRedacted $event): void
    {
        if (! $this->audit->enabled()) {
            return;
        }

        $this->audit->store()->record(new AuditEntry(
            direction: GuardDirection::Input,
            guard: $this->firstGuard($event->violations),
            severity: $this->maxSeverity($event->violations),
            violations: $event->violations,
            policy: $event->policy,
            strategy: 'redact',
            occurredAt: CarbonImmutable::now(),
        ));
    }

    /**
     * @param  list<Violation>  $violations
     */
    protected function firstGuard(array $violations): string
    {
        return $violations[0]->guard ?? 'pipeline';
    }

    /**
     * @param  list<Violation>  $violations
     */
    protected function maxSeverity(array $violations): Severity
    {
        $severity = Severity::Low;

        foreach ($violations as $violation) {
            if ($violation->severity->weight() > $severity->weight()) {
                $severity = $violation->severity;
            }
        }

        return $severity;
    }
}
