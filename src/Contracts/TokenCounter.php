<?php

namespace MuykiLabs\Guardrails\Contracts;

interface TokenCounter
{
    /**
     * Estimate the number of tokens in the given text.
     */
    public function count(string $text): int;
}
