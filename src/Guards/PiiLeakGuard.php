<?php

namespace MuykiLabs\Guardrails\Guards;

use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Enums\RedactionStrategy;
use MuykiLabs\Guardrails\Enums\Severity;
use MuykiLabs\Guardrails\Pii\PiiManager;
use MuykiLabs\Guardrails\Pii\Redactor;
use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;
use MuykiLabs\Guardrails\Support\Violation;

class PiiLeakGuard implements Guard
{
    /**
     * @param  list<string>  $types
     */
    public function __construct(
        protected PiiManager $pii,
        protected array $types = [],
    ) {}

    public function name(): string
    {
        return 'no_pii';
    }

    public function apply(GuardContext $context): GuardResult
    {
        $text = $context->text();

        $matches = $this->pii->detector()->detect($text, $this->types);

        if ($matches === []) {
            return GuardResult::pass($context->value);
        }

        // Provide a masked value so the "redact" strategy can still return
        // something safe instead of leaking the detected PII.
        $masked = $this->pii->redactor()->redact($text, $matches, RedactionStrategy::Mask);

        $base = Redactor::violation($this->name(), $matches);

        $violation = new Violation(
            guard: $this->name(),
            type: 'pii_leak',
            message: 'Output contains PII that must not be exposed.',
            severity: Severity::High,
            matches: $base->matches,
        );

        return GuardResult::fail($masked, [$violation]);
    }
}
