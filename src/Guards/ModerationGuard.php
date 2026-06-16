<?php

namespace MuykiLabs\Guardrails\Guards;

use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Enums\Severity;
use MuykiLabs\Guardrails\Moderation\ModerationManager;
use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;
use MuykiLabs\Guardrails\Support\Violation;

class ModerationGuard implements Guard
{
    public function __construct(
        protected ModerationManager $moderation,
    ) {}

    public function name(): string
    {
        return 'moderation';
    }

    public function apply(GuardContext $context): GuardResult
    {
        $result = $this->moderation->moderator()->moderate($context->text());

        if (! $result->flagged || $result->score < $this->moderation->threshold()) {
            return GuardResult::pass($context->value);
        }

        $categories = $result->flaggedCategories($this->moderation->threshold());

        $violation = new Violation(
            guard: $this->name(),
            type: 'moderation',
            message: 'Content flagged by moderation'.($categories === [] ? '.' : ': '.implode(', ', $categories)),
            severity: Severity::High,
            matches: $categories,
            meta: ['score' => $result->score],
        );

        return GuardResult::fail(null, [$violation]);
    }
}
