<?php

namespace MuykiLabs\Guardrails;

use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use MuykiLabs\Guardrails\Audit\AuditManager;
use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Contracts\TokenCounter;
use MuykiLabs\Guardrails\Enums\GuardDirection;
use MuykiLabs\Guardrails\Enums\RedactionStrategy;
use MuykiLabs\Guardrails\Enums\ViolationStrategy;
use MuykiLabs\Guardrails\Exceptions\GuardrailException;
use MuykiLabs\Guardrails\Guards\AllowDenyListGuard;
use MuykiLabs\Guardrails\Guards\LengthGuard;
use MuykiLabs\Guardrails\Guards\ModerationGuard;
use MuykiLabs\Guardrails\Guards\PiiLeakGuard;
use MuykiLabs\Guardrails\Guards\PiiRedactionGuard;
use MuykiLabs\Guardrails\Guards\PromptInjectionGuard;
use MuykiLabs\Guardrails\Guards\SchemaValidationGuard;
use MuykiLabs\Guardrails\Guards\TokenBudgetGuard;
use MuykiLabs\Guardrails\Injection\InjectionManager;
use MuykiLabs\Guardrails\Moderation\ModerationManager;
use MuykiLabs\Guardrails\Pii\PiiManager;
use MuykiLabs\Guardrails\Policies\PolicyRepository;
use MuykiLabs\Guardrails\Support\GuardedCall;
use MuykiLabs\Guardrails\Support\GuardPipeline;

class GuardrailsManager
{
    /**
     * Custom guard factories registered via extend().
     *
     * @var array<string, Closure(array<string, mixed>, self): Guard>
     */
    protected array $customGuards = [];

    public function __construct(
        protected Container $container,
    ) {}

    /**
     * Start a guard pipeline for the given value.
     */
    public function for(mixed $value, GuardDirection $direction = GuardDirection::Input): GuardPipeline
    {
        $pipeline = new GuardPipeline(
            manager: $this,
            direction: $direction,
            strategy: $this->defaultStrategy(),
        );

        if (func_num_args() > 0) {
            $pipeline->withValue($value);
        }

        return $pipeline;
    }

    /**
     * Start a pipeline preconfigured from a named policy.
     */
    public function policy(string $name, GuardDirection $direction = GuardDirection::Input): GuardPipeline
    {
        return $this->policies()->pipeline($name, $direction);
    }

    /**
     * Wrap an LLM callable with input and output guards.
     *
     * @param  callable(mixed): mixed  $llm
     */
    public function pipe(callable $llm): GuardedCall
    {
        return new GuardedCall($this, $llm);
    }

    /**
     * Register a custom guard factory resolvable by name.
     *
     * @param  Closure(array<string, mixed>, self): Guard  $factory
     */
    public function extend(string $name, Closure $factory): static
    {
        $this->customGuards[$name] = $factory;

        return $this;
    }

    /**
     * Build a guard by name with the given options.
     *
     * @param  array<string, mixed>  $options
     */
    public function makeGuard(string $name, array $options = []): Guard
    {
        if (isset($this->customGuards[$name])) {
            return ($this->customGuards[$name])($options, $this);
        }

        return match ($name) {
            'strip_pii' => new PiiRedactionGuard(
                $this->pii(),
                $this->types($options),
                RedactionStrategy::fromName($options['strategy'] ?? $this->config('pii.redaction', 'mask')),
            ),
            'no_pii' => new PiiLeakGuard($this->pii(), $this->types($options)),
            'prompt_injection' => new PromptInjectionGuard($this->injection()),
            'max_tokens' => new TokenBudgetGuard(
                $this->tokenCounter(),
                (int) ($options['max'] ?? $this->config('token.default_budget', 4000)),
                (int) $this->config('token.per_token', 4),
            ),
            'max_length' => new LengthGuard((int) ($options['max'] ?? 5000)),
            'allow_list' => new AllowDenyListGuard(AllowDenyListGuard::MODE_ALLOW, $this->terms($options)),
            'deny_list' => new AllowDenyListGuard(AllowDenyListGuard::MODE_DENY, $this->terms($options)),
            'moderation' => new ModerationGuard($this->moderation()),
            'schema' => new SchemaValidationGuard(
                $this->container->make(ValidationFactory::class),
                $options['rules'] ?? $options,
            ),
            default => throw new GuardrailException("Unknown guard [{$name}]."),
        };
    }

    public function defaultStrategy(): ViolationStrategy
    {
        return ViolationStrategy::fromName((string) $this->config('default_strategy', 'throw'));
    }

    public function defaultRetries(): int
    {
        return (int) $this->config('wrapper.retries', 1);
    }

    public function pii(): PiiManager
    {
        return $this->container->make(PiiManager::class);
    }

    public function moderation(): ModerationManager
    {
        return $this->container->make(ModerationManager::class);
    }

    public function injection(): InjectionManager
    {
        return $this->container->make(InjectionManager::class);
    }

    public function audit(): AuditManager
    {
        return $this->container->make(AuditManager::class);
    }

    public function policies(): PolicyRepository
    {
        return $this->container->make(PolicyRepository::class);
    }

    public function tokenCounter(): TokenCounter
    {
        return $this->container->make(TokenCounter::class);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return list<string>
     */
    protected function types(array $options): array
    {
        $types = $options['types'] ?? null;

        if (! is_array($types) || $types === []) {
            $types = $this->config('pii.types', []);
        }

        return array_values((array) $types);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return list<string>
     */
    protected function terms(array $options): array
    {
        $terms = $options['terms'] ?? $options[0] ?? [];

        return array_values((array) $terms);
    }

    protected function config(string $key, mixed $default = null): mixed
    {
        return $this->container->make('config')->get("guardrails.{$key}", $default);
    }
}
