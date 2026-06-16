<?php

namespace MuykiLabs\Guardrails\Contracts;

use DateTimeInterface;
use MuykiLabs\Guardrails\Audit\AuditEntry;

interface AuditStore
{
    /**
     * Persist a guardrail audit entry.
     */
    public function record(AuditEntry $entry): void;

    /**
     * Remove audit entries older than the given timestamp. Returns the number
     * of removed records (0 for stores that do not support pruning).
     */
    public function prune(DateTimeInterface $before): int;
}
