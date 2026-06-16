<?php

namespace MuykiLabs\Guardrails\Support;

use MuykiLabs\Guardrails\Enums\GuardDirection;

class GuardContext
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public mixed $value,
        public GuardDirection $direction = GuardDirection::Input,
        public ?string $policy = null,
        public array $meta = [],
    ) {}

    public function isInput(): bool
    {
        return $this->direction === GuardDirection::Input;
    }

    public function isOutput(): bool
    {
        return $this->direction === GuardDirection::Output;
    }

    /**
     * The value cast to a string for text-based guards.
     */
    public function text(): string
    {
        if (is_string($this->value)) {
            return $this->value;
        }

        if (is_scalar($this->value)) {
            return (string) $this->value;
        }

        return (string) json_encode($this->value);
    }
}
