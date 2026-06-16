<?php

namespace MuykiLabs\Guardrails\Tests\Fixtures;

use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;
use MuykiLabs\Guardrails\Support\Violation;

/**
 * A trivial custom guard used to exercise the extension points: it fails any
 * text that contains a lowercase letter and offers an uppercased value as the
 * sanitized alternative.
 */
class UppercaseGuard implements Guard
{
    public function name(): string
    {
        return 'uppercase';
    }

    public function apply(GuardContext $context): GuardResult
    {
        $text = $context->text();

        if ($text === mb_strtoupper($text)) {
            return GuardResult::pass($context->value);
        }

        return GuardResult::fail(mb_strtoupper($text), [
            new Violation($this->name(), 'case', 'Text must be uppercase.'),
        ]);
    }
}
