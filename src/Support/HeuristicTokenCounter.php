<?php

namespace MuykiLabs\Guardrails\Support;

use MuykiLabs\Guardrails\Contracts\TokenCounter;

class HeuristicTokenCounter implements TokenCounter
{
    public function __construct(
        protected int $charsPerToken = 4,
    ) {}

    public function count(string $text): int
    {
        $trimmed = trim($text);

        if ($trimmed === '') {
            return 0;
        }

        $perToken = max(1, $this->charsPerToken);

        return (int) ceil(mb_strlen($trimmed) / $perToken);
    }
}
