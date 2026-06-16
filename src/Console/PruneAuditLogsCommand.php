<?php

namespace MuykiLabs\Guardrails\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use MuykiLabs\Guardrails\Audit\AuditManager;

class PruneAuditLogsCommand extends Command
{
    protected $signature = 'guardrails:prune {--days= : Delete audit entries older than this many days}';

    protected $description = 'Prune old guardrail audit log entries';

    public function handle(AuditManager $audit): int
    {
        $days = (int) ($this->option('days') ?? config('guardrails.audit.retention_days', 90));

        $before = CarbonImmutable::now()->subDays($days);

        $deleted = $audit->store()->prune($before);

        $this->components->info("Pruned {$deleted} guardrail audit entr(ies) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
