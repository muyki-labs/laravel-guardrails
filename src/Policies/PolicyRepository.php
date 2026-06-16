<?php

namespace MuykiLabs\Guardrails\Policies;

use Illuminate\Contracts\Config\Repository as Config;
use MuykiLabs\Guardrails\Enums\GuardDirection;
use MuykiLabs\Guardrails\Exceptions\GuardrailException;
use MuykiLabs\Guardrails\GuardrailsManager;
use MuykiLabs\Guardrails\Support\GuardPipeline;

class PolicyRepository
{
    public function __construct(
        protected GuardrailsManager $manager,
        protected Config $config,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->config->get('guardrails.policies', []);
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $name): array
    {
        $policies = $this->all();

        if (! isset($policies[$name])) {
            throw new GuardrailException("Guardrails policy [{$name}] is not defined.");
        }

        return $policies[$name];
    }

    /**
     * Build a pipeline preconfigured with the policy's input guards.
     */
    public function pipeline(string $name, GuardDirection $direction = GuardDirection::Input): GuardPipeline
    {
        $policy = $this->get($name);

        $pipeline = $this->manager->for(null, $direction)->onViolation(
            $policy['strategy'] ?? $this->manager->defaultStrategy()->value,
        );

        $section = $direction === GuardDirection::Input ? 'input' : 'output';

        foreach ($policy[$section] ?? [] as $guard => $options) {
            $pipeline->guardWith($guard, is_array($options) ? $options : []);
        }

        return $pipeline->withPolicyName($name)->direction($direction);
    }
}
