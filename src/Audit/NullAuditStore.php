<?php

namespace MuykiLabs\Guardrails\Audit;

use DateTimeInterface;
use MuykiLabs\Guardrails\Contracts\AuditStore;

class NullAuditStore implements AuditStore
{
    public function record(AuditEntry $entry): void
    {
        //
    }

    public function prune(DateTimeInterface $before): int
    {
        return 0;
    }
}
