<?php

namespace MuykiLabs\Guardrails\Guards;

use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Enums\RedactionStrategy;
use MuykiLabs\Guardrails\Pii\PiiManager;
use MuykiLabs\Guardrails\Pii\Redactor;
use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;

class PiiRedactionGuard implements Guard
{
    /**
     * @param  list<string>  $types
     */
    public function __construct(
        protected PiiManager $pii,
        protected array $types = [],
        protected RedactionStrategy $strategy = RedactionStrategy::Mask,
    ) {}

    public function name(): string
    {
        return 'strip_pii';
    }

    public function apply(GuardContext $context): GuardResult
    {
        $text = $context->text();

        $matches = $this->pii->detector()->detect($text, $this->types);

        if ($matches === []) {
            return GuardResult::pass($context->value);
        }

        $redacted = $this->pii->redactor()->redact($text, $matches, $this->strategy);

        return GuardResult::sanitized($redacted, [
            Redactor::violation($this->name(), $matches),
        ]);
    }
}
