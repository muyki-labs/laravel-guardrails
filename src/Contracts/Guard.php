<?php

namespace MuykiLabs\Guardrails\Contracts;

use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;

interface Guard
{
    /**
     * A short, stable identifier for the guard (used in events and audit logs).
     */
    public function name(): string;

    /**
     * Evaluate the guard against the given context.
     */
    public function apply(GuardContext $context): GuardResult;
}
