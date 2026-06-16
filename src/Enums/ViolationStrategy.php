<?php

namespace MuykiLabs\Guardrails\Enums;

enum ViolationStrategy: string
{
    case Throw = 'throw';
    case Redact = 'redact';
    case Retry = 'retry';
    case Null = 'null';

    public static function fromName(string $strategy): self
    {
        return self::tryFrom(strtolower($strategy)) ?? self::Throw;
    }
}
