<?php

namespace MuykiLabs\Guardrails\Console;

use Illuminate\Console\Command;
use MuykiLabs\Guardrails\Enums\GuardDirection;
use MuykiLabs\Guardrails\GuardrailsManager;
use MuykiLabs\Guardrails\Support\GuardPipeline;
use MuykiLabs\Guardrails\Support\Violation;

class CheckTextCommand extends Command
{
    protected $signature = 'guardrails:check
        {text : The text to evaluate}
        {--policy= : Run a named policy instead of the default guards}
        {--direction=input : "input" or "output"}';

    protected $description = 'Run guardrails against a piece of text and report any violations';

    public function handle(GuardrailsManager $manager): int
    {
        $text = (string) $this->argument('text');
        $direction = $this->option('direction') === 'output'
            ? GuardDirection::Output
            : GuardDirection::Input;

        $policy = $this->option('policy');

        if ($policy !== null && ! $manager->policies()->has((string) $policy)) {
            $this->components->error("Policy [{$policy}] is not defined.");

            return self::FAILURE;
        }

        $pipeline = $policy !== null
            ? $manager->policy((string) $policy, $direction)
            : $this->defaultPipeline($manager, $direction);

        $result = $pipeline->check($text);

        if ($result->passed) {
            $this->components->info('No violations detected.');

            if (is_string($result->value) && $result->value !== $text) {
                $this->line('Sanitized: '.$result->value);
            }

            return self::SUCCESS;
        }

        $this->components->error(count($result->violations).' violation(s) detected.');

        $this->table(
            ['Guard', 'Type', 'Severity', 'Message'],
            array_map(fn (Violation $v): array => [
                $v->guard,
                $v->type,
                $v->severity->value,
                $v->message,
            ], $result->violations),
        );

        return self::FAILURE;
    }

    protected function defaultPipeline(GuardrailsManager $manager, GuardDirection $direction): GuardPipeline
    {
        $pipeline = $manager->for(null, $direction);

        if ($direction === GuardDirection::Input) {
            return $pipeline->stripPII()->blockPromptInjection();
        }

        return $pipeline->blockToxic()->noPII();
    }
}
