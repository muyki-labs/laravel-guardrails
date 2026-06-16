<?php

namespace MuykiLabs\Guardrails\Guards;

use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Enums\Severity;
use MuykiLabs\Guardrails\Injection\InjectionManager;
use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;
use MuykiLabs\Guardrails\Support\Violation;

class PromptInjectionGuard implements Guard
{
    public function __construct(
        protected InjectionManager $injection,
    ) {}

    public function name(): string
    {
        return 'prompt_injection';
    }

    public function apply(GuardContext $context): GuardResult
    {
        $result = $this->injection->detector()->detect($context->text());

        if (! $result->detected) {
            return GuardResult::pass($context->value);
        }

        $violation = new Violation(
            guard: $this->name(),
            type: 'prompt_injection',
            message: 'Potential prompt-injection / jailbreak attempt detected.',
            severity: Severity::High,
            matches: $result->reasons,
            meta: ['score' => $result->score],
        );

        return GuardResult::fail(null, [$violation]);
    }
}
