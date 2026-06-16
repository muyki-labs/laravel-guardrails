<?php

namespace MuykiLabs\Guardrails\Support;

use Closure;
use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Enums\GuardDirection;
use MuykiLabs\Guardrails\Enums\ViolationStrategy;
use MuykiLabs\Guardrails\Events\GuardrailPassed;
use MuykiLabs\Guardrails\Events\GuardrailViolated;
use MuykiLabs\Guardrails\Events\InputRedacted;
use MuykiLabs\Guardrails\Events\OutputBlocked;
use MuykiLabs\Guardrails\GuardrailsManager;

class GuardPipeline
{
    /**
     * @var list<Guard>
     */
    protected array $guards = [];

    protected bool $hasValue = false;

    public function __construct(
        protected GuardrailsManager $manager,
        protected mixed $value = null,
        protected GuardDirection $direction = GuardDirection::Input,
        protected ViolationStrategy $strategy = ViolationStrategy::Throw,
        protected ?string $policy = null,
    ) {}

    public function withValue(mixed $value): static
    {
        $this->value = $value;
        $this->hasValue = true;

        return $this;
    }

    public function direction(GuardDirection $direction): static
    {
        $this->direction = $direction;

        return $this;
    }

    public function withPolicyName(?string $policy): static
    {
        $this->policy = $policy;

        return $this;
    }

    public function asOutput(): static
    {
        return $this->direction(GuardDirection::Output);
    }

    /**
     * @param  list<string>  $types
     */
    public function stripPII(array $types = [], ?string $strategy = null): static
    {
        return $this->add('strip_pii', ['types' => $types, 'strategy' => $strategy]);
    }

    /**
     * @param  list<string>  $types
     */
    public function noPII(array $types = []): static
    {
        return $this->asOutput()->add('no_pii', ['types' => $types]);
    }

    public function blockPromptInjection(): static
    {
        return $this->add('prompt_injection');
    }

    public function maxTokens(int $max): static
    {
        return $this->add('max_tokens', ['max' => $max]);
    }

    public function maxLength(int $max): static
    {
        return $this->add('max_length', ['max' => $max]);
    }

    /**
     * @param  list<string>  $terms
     */
    public function allow(array $terms): static
    {
        return $this->add('allow_list', ['terms' => $terms]);
    }

    /**
     * @param  list<string>  $terms
     */
    public function deny(array $terms): static
    {
        return $this->add('deny_list', ['terms' => $terms]);
    }

    /**
     * @param  array<string, mixed>|Closure(mixed): bool  $rules
     */
    public function validateSchema(array|Closure $rules): static
    {
        return $this->asOutput()->add('schema', ['rules' => $rules]);
    }

    public function blockToxic(): static
    {
        return $this->add('moderation');
    }

    public function moderate(): static
    {
        return $this->add('moderation');
    }

    public function using(Guard $guard): static
    {
        $this->guards[] = $guard;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function guardWith(string $name, array $options = []): static
    {
        return $this->add($name, $options);
    }

    public function onViolation(string|ViolationStrategy $strategy): static
    {
        $this->strategy = $strategy instanceof ViolationStrategy
            ? $strategy
            : ViolationStrategy::fromName($strategy);

        return $this;
    }

    /**
     * Run the guards and return an aggregate result without applying the
     * violation strategy (does not throw).
     */
    public function check(mixed $value = null): GuardResult
    {
        if (func_num_args() > 0) {
            $this->withValue($value);
        }

        return $this->run();
    }

    public function passes(mixed $value = null): bool
    {
        return func_num_args() > 0 ? $this->check($value)->passed : $this->check()->passed;
    }

    public function fails(mixed $value = null): bool
    {
        return ! (func_num_args() > 0 ? $this->passes($value) : $this->passes());
    }

    /**
     * Run the guards, apply the violation strategy, and return the resolved
     * value (or throw a GuardrailViolation).
     */
    public function guard(mixed $value = null): mixed
    {
        if (func_num_args() > 0) {
            $this->withValue($value);
        }

        $original = $this->value;
        $result = $this->run();

        if ($result->passed) {
            event(new GuardrailPassed($this->direction, $result->value, $this->policy));

            return $result->value;
        }

        event(new GuardrailViolated(
            $this->direction,
            $result->violations,
            $this->strategy,
            $result->value,
            $this->policy,
        ));

        if ($this->direction === GuardDirection::Output) {
            event(new OutputBlocked($result->violations, $result->value, $this->policy));
        }

        return ViolationHandler::handle($this->strategy, $result->value, $result->violations, $original);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    protected function add(string $name, array $options = []): static
    {
        $this->guards[] = $this->manager->makeGuard($name, $options);

        return $this;
    }

    protected function run(): GuardResult
    {
        $context = new GuardContext($this->value, $this->direction, $this->policy);

        $hard = [];

        foreach ($this->guards as $guard) {
            $before = $context->text();
            $result = $guard->apply($context);
            $context->value = $result->value;

            if ($result->failed()) {
                $hard = array_merge($hard, $result->violations);

                continue;
            }

            if ($result->violations !== [] && $this->direction === GuardDirection::Input) {
                event(new InputRedacted($before, $context->text(), $result->violations, $this->policy));
            }
        }

        return new GuardResult($hard === [], $context->value, array_values($hard));
    }
}
