<?php

namespace MuykiLabs\Guardrails\Contracts;

use MuykiLabs\Guardrails\Injection\InjectionResult;

interface InjectionDetector
{
    /**
     * Assess whether the given text looks like a prompt-injection attempt.
     */
    public function detect(string $text): InjectionResult;
}
