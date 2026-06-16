<?php

namespace MuykiLabs\Guardrails\Guards;

use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;
use MuykiLabs\Guardrails\Support\Violation;

class AllowDenyListGuard implements Guard
{
    public const MODE_ALLOW = 'allow';

    public const MODE_DENY = 'deny';

    /**
     * @param  list<string>  $terms
     */
    public function __construct(
        protected string $mode,
        protected array $terms,
    ) {}

    public function name(): string
    {
        return $this->mode === self::MODE_ALLOW ? 'allow_list' : 'deny_list';
    }

    public function apply(GuardContext $context): GuardResult
    {
        $haystack = mb_strtolower($context->text());

        $hits = array_values(array_filter(
            $this->terms,
            fn (string $term): bool => str_contains($haystack, mb_strtolower($term)),
        ));

        if ($this->mode === self::MODE_DENY) {
            return $hits === []
                ? GuardResult::pass($context->value)
                : GuardResult::fail(null, [$this->violation('deny_list', 'Input contains a denied term.', $hits)]);
        }

        // Allow-list mode: the text must mention at least one allowed term.
        if ($hits !== []) {
            return GuardResult::pass($context->value);
        }

        return GuardResult::fail(null, [
            $this->violation('allow_list', 'Input does not match any allowed term.', $this->terms),
        ]);
    }

    /**
     * @param  list<string>  $matches
     */
    protected function violation(string $type, string $message, array $matches): Violation
    {
        return new Violation(
            guard: $this->name(),
            type: $type,
            message: $message,
            matches: $matches,
        );
    }
}
