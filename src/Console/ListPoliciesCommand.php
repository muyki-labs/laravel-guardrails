<?php

namespace MuykiLabs\Guardrails\Console;

use Illuminate\Console\Command;
use MuykiLabs\Guardrails\GuardrailsManager;

class ListPoliciesCommand extends Command
{
    protected $signature = 'guardrails:policies';

    protected $description = 'List the configured guardrail policies';

    public function handle(GuardrailsManager $manager): int
    {
        $policies = $manager->policies()->all();

        if ($policies === []) {
            $this->components->warn('No guardrail policies are defined.');

            return self::SUCCESS;
        }

        $rows = [];

        foreach ($policies as $name => $policy) {
            $rows[] = [
                $name,
                $policy['strategy'] ?? $manager->defaultStrategy()->value,
                implode(', ', array_keys($policy['input'] ?? [])) ?: '—',
                implode(', ', array_keys($policy['output'] ?? [])) ?: '—',
            ];
        }

        $this->table(['Policy', 'Strategy', 'Input guards', 'Output guards'], $rows);

        return self::SUCCESS;
    }
}
