<?php

namespace MuykiLabs\Guardrails\Audit;

use DateTimeInterface;
use MuykiLabs\Guardrails\Contracts\AuditStore;
use Psr\Log\LoggerInterface;

class LogAuditStore implements AuditStore
{
    public function __construct(
        protected LoggerInterface $logger,
    ) {}

    public function record(AuditEntry $entry): void
    {
        $this->logger->warning('guardrails.violation', $entry->toArray());
    }

    public function prune(DateTimeInterface $before): int
    {
        return 0;
    }
}
