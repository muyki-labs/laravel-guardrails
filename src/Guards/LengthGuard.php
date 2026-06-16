<?php

namespace MuykiLabs\Guardrails\Guards;

use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;
use MuykiLabs\Guardrails\Support\Violation;

class LengthGuard implements Guard
{
    public function __construct(
        protected int $max,
    ) {}

    public function name(): string
    {
        return 'max_length';
    }

    public function apply(GuardContext $context): GuardResult
    {
        $text = $context->text();
        $length = mb_strlen($text);

        if ($length <= $this->max) {
            return GuardResult::pass($context->value);
        }

        $violation = new Violation(
            guard: $this->name(),
            type: 'length',
            message: "Input exceeds the maximum length ({$length} > {$this->max}).",
            meta: ['length' => $length, 'max' => $this->max],
        );

        return GuardResult::fail(mb_substr($text, 0, $this->max), [$violation]);
    }
}
