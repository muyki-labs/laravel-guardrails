<?php

namespace MuykiLabs\Guardrails\Audit;

use DateTimeInterface;
use MuykiLabs\Guardrails\Contracts\AuditStore;
use MuykiLabs\Guardrails\Models\GuardrailLog;

class DatabaseAuditStore implements AuditStore
{
    public function record(AuditEntry $entry): void
    {
        $data = $entry->toArray();

        GuardrailLog::query()->create([
            'direction' => $data['direction'],
            'guard' => $data['guard'],
            'policy' => $data['policy'],
            'severity' => $data['severity'],
            'strategy' => $data['strategy'],
            'violations' => $data['violations'],
            'meta' => $data['meta'],
            'occurred_at' => $entry->occurredAt,
        ]);
    }

    public function prune(DateTimeInterface $before): int
    {
        return GuardrailLog::query()
            ->where('occurred_at', '<', $before)
            ->delete();
    }
}
