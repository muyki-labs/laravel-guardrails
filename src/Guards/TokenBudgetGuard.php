<?php

namespace MuykiLabs\Guardrails\Guards;

use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Contracts\TokenCounter;
use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;
use MuykiLabs\Guardrails\Support\Violation;

class TokenBudgetGuard implements Guard
{
    public function __construct(
        protected TokenCounter $counter,
        protected int $max,
        protected int $charsPerToken = 4,
    ) {}

    public function name(): string
    {
        return 'max_tokens';
    }

    public function apply(GuardContext $context): GuardResult
    {
        $text = $context->text();
        $tokens = $this->counter->count($text);

        if ($tokens <= $this->max) {
            return GuardResult::pass($context->value);
        }

        $truncated = mb_substr($text, 0, $this->max * max(1, $this->charsPerToken));

        $violation = new Violation(
            guard: $this->name(),
            type: 'token_budget',
            message: "Input exceeds the token budget ({$tokens} > {$this->max}).",
            meta: ['tokens' => $tokens, 'max' => $this->max],
        );

        return GuardResult::fail($truncated, [$violation]);
    }
}
