<?php

namespace MuykiLabs\Guardrails\Support;

use Closure;
use MuykiLabs\Guardrails\Enums\GuardDirection;
use MuykiLabs\Guardrails\Enums\ViolationStrategy;
use MuykiLabs\Guardrails\Events\GuardrailPassed;
use MuykiLabs\Guardrails\Events\GuardrailRetried;
use MuykiLabs\Guardrails\GuardrailsManager;

class GuardedCall
{
    protected ?Closure $inputConfigurator = null;

    protected ?Closure $outputConfigurator = null;

    protected ViolationStrategy $strategy;

    protected ?int $retries = null;

    /**
     * @param  callable(mixed): mixed  $llm
     */
    public function __construct(
        protected GuardrailsManager $manager,
        protected $llm,
    ) {
        $this->strategy = $manager->defaultStrategy();
    }

    /**
     * Configure the guards applied to the input before the LLM call.
     *
     * @param  Closure(GuardPipeline): mixed  $configurator
     */
    public function input(Closure $configurator): static
    {
        $this->inputConfigurator = $configurator;

        return $this;
    }

    /**
     * Configure the guards applied to the LLM output.
     *
     * @param  Closure(GuardPipeline): mixed  $configurator
     */
    public function output(Closure $configurator): static
    {
        $this->outputConfigurator = $configurator;

        return $this;
    }

    public function onViolation(string|ViolationStrategy $strategy): static
    {
        $this->strategy = $strategy instanceof ViolationStrategy
            ? $strategy
            : ViolationStrategy::fromName($strategy);

        return $this;
    }

    public function retries(int $retries): static
    {
        $this->retries = max(0, $retries);

        return $this;
    }

    /**
     * Run input guards, invoke the LLM, then run output guards (retrying the
     * call when the strategy is "retry" and the output is rejected).
     */
    public function run(mixed $input): mixed
    {
        $clean = $this->buildInput($input)->guard();

        $maxRetries = $this->resolveRetries();

        for ($attempt = 0; ; $attempt++) {
            $output = ($this->llm)($clean);
            $pipeline = $this->buildOutput($output);

            if ($this->strategy === ViolationStrategy::Retry && $attempt < $maxRetries) {
                $result = $pipeline->check();

                if ($result->passed) {
                    event(new GuardrailPassed(GuardDirection::Output, $result->value));

                    return $result->value;
                }

                event(new GuardrailRetried($attempt + 1, $result->violations));

                continue;
            }

            return $pipeline->guard();
        }
    }

    protected function buildInput(mixed $input): GuardPipeline
    {
        // The input cannot be "retried", so fall back to throwing for it.
        $strategy = $this->strategy === ViolationStrategy::Retry
            ? ViolationStrategy::Throw
            : $this->strategy;

        $pipeline = $this->manager->for($input)->onViolation($strategy);

        if ($this->inputConfigurator !== null) {
            ($this->inputConfigurator)($pipeline);
        }

        return $pipeline;
    }

    protected function buildOutput(mixed $output): GuardPipeline
    {
        $pipeline = $this->manager->for($output, GuardDirection::Output)->onViolation($this->strategy);

        if ($this->outputConfigurator !== null) {
            ($this->outputConfigurator)($pipeline);
        }

        return $pipeline;
    }

    protected function resolveRetries(): int
    {
        return $this->retries ?? $this->manager->defaultRetries();
    }
}
