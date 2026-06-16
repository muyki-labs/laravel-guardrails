<?php

namespace MuykiLabs\Guardrails\Pii;

use MuykiLabs\Guardrails\Enums\PiiType;

class PiiMatch
{
    public function __construct(
        public readonly PiiType $type,
        public readonly string $value,
        public readonly int $offset = 0,
    ) {}

    public function length(): int
    {
        return strlen($this->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'value' => $this->value,
            'offset' => $this->offset,
        ];
    }
}
